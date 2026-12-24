<?php

namespace Modules\Projects\Tests\Feature;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\AccessControl\Models\User;
use Modules\Projects\Services\ProjectSubscription;
use Tests\TestCase;

class SubscriptionReportTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(): array
    {
        $this->travelTo(CarbonImmutable::parse('2026-02-20 12:00:00', 'UTC'));
        $operator = User::factory()->create();
        $role = DB::table('roles')->insertGetId(['code'=>'report_operator','name'=>'Report operator','scope'=>'global']);
        foreach (['admin.access','access.manage'] as $permission) DB::table('role_permissions')->insert(['role_id'=>$role,'permission_id'=>DB::table('permissions')->where('code',$permission)->value('id')]);
        DB::table('user_global_roles')->insert(['user_id'=>$operator->id,'role_id'=>$role,'role_scope'=>'global']);
        $projects = [];
        foreach (['ALPHA'=>false,'BETA'=>true] as $code=>$free) {
            $plan = DB::table('subscription_plans')->insertGetId(['name'=>'Plan '.$code,'monthly_amount_minor'=>$free ? 0 : 10000,'duration_months'=>$free ? 1 : null,'is_active'=>true]);
            $projects[$code] = app(ProjectSubscription::class)->create(['name'=>'Project '.$code,'code'=>$code,'slug'=>strtolower($code),'first_name'=>$code,'last_name'=>'Admin','email'=>strtolower($code).'@example.test','password'=>'ReportTestPassword123','plan_id'=>$plan,'starts_on'=>$free ? '2026-01-15' : '2026-01-01','first_due_on'=>'2026-01-05'],$operator);
        }
        $subscription = DB::table('project_subscriptions')->where('project_id',$projects['ALPHA'])->value('id');
        DB::table('project_subscription_invoices')->insert([
            ['subscription_id'=>$subscription,'period_on'=>'2026-01-01','due_on'=>'2026-01-05','amount_minor'=>10000,'paid_at'=>'2026-01-31 18:30:00','paid_by'=>$operator->id,'payment_reference'=>'BOUNDARY-PAYMENT'],
            ['subscription_id'=>$subscription,'period_on'=>'2026-02-01','due_on'=>'2026-02-05','amount_minor'=>10000,'paid_at'=>null,'paid_by'=>null,'payment_reference'=>null],
        ]);
        $this->actingAs($operator);
        return [$operator,$projects];
    }

    public function test_billing_totals_and_cash_dates_are_separate_and_use_dhaka_boundaries(): void
    {
        [$operator,$projects] = $this->fixture();
        $january = ['from'=>'2026-01-01','to'=>'2026-01-31','status'=>'all'];
        $response = $this->get(route('platform.subscription-report',$january))->assertOk()->assertSee('subscription-report-projects')->assertDontSee('id="subscription-report-payments"',false)->assertDontSee('id="subscription-report-invoices"',false);
        $totals = $response->viewData('totals');
        $this->assertSame(10000,(int)$totals->charged_minor);
        $this->assertSame(10000,(int)$totals->collected_minor);
        $this->assertSame(0,(int)$totals->outstanding_minor);
        $this->assertSame(0,(int)$totals->cash_minor);
        $this->assertSame(2,(int)$totals->project_count);
        $this->getJson(route('platform.subscription-report.data',['kind'=>'payments']+$january))->assertOk()->assertJsonPath('recordsTotal',0);

        $february = ['from'=>'2026-02-01','to'=>'2026-02-28','status'=>'all'];
        $totals = $this->get(route('platform.subscription-report',$february))->assertOk()->viewData('totals');
        $this->assertSame(10000,(int)$totals->outstanding_minor);
        $this->assertSame(10000,(int)$totals->overdue_minor);
        $this->assertSame(10000,(int)$totals->cash_minor);
        $this->getJson(route('platform.subscription-report.data',['kind'=>'payments']+$february))->assertOk()->assertJsonPath('recordsTotal',1)->assertJsonPath('data.0.paid_at','2026-02-01 00:30:00');
        $this->getJson(route('platform.subscription-report.data',['kind'=>'invoices']+$february))->assertOk()->assertJsonPath('recordsTotal',1)->assertSee('Due');
    }

    public function test_filters_do_not_duplicate_charges_and_keep_agreed_plan_history(): void
    {
        [$operator,$projects] = $this->fixture();
        $filters = ['from'=>'2026-01-01','to'=>'2026-02-28','project_id'=>$projects['ALPHA'],'status'=>'active'];
        $plan = DB::table('project_subscriptions')->where('project_id',$projects['ALPHA'])->value('plan_id');
        DB::table('subscription_plans')->where('id',$plan)->update(['name'=>'Renamed plan','monthly_amount_minor'=>90000,'is_active'=>false]);
        $this->getJson(route('platform.subscription-report.data',['kind'=>'projects']+$filters))->assertOk()->assertJsonPath('recordsTotal',1)->assertJsonPath('data.0.plan_name','Plan ALPHA')->assertJsonPath('data.0.charged_minor','BDT 200.00')->assertJsonPath('data.0.outstanding_minor','BDT 100.00');
        $freeFilters = ['from'=>'2026-01-01','to'=>'2026-02-28','project_id'=>$projects['BETA'],'status'=>'expired'];
        $this->getJson(route('platform.subscription-report.data',['kind'=>'projects']+$freeFilters))->assertOk()->assertJsonPath('recordsTotal',1)->assertJsonPath('data.0.charged_minor','BDT 0.00');
        $this->getJson(route('platform.subscription-report.data',['kind'=>'invoices']+$freeFilters))->assertOk()->assertJsonPath('recordsTotal',0);
        $this->getJson(route('platform.subscription-report.data',['kind'=>'projects','from'=>'2026-03-01','to'=>'2026-01-01']))->assertUnprocessable();
        $this->getJson(route('platform.subscription-report.data',['kind'=>'projects','project_id'=>999999]))->assertUnprocessable();
    }

    public function test_csv_exports_every_filtered_row_and_escapes_spreadsheet_formulas(): void
    {
        [$operator,$projects] = $this->fixture();
        DB::table('projects')->where('id',$projects['ALPHA'])->update(['name'=>'=SUM(1,2)']);
        $filters = ['from'=>'2026-01-01','to'=>'2026-01-31','length'=>1];
        $response = $this->get(route('platform.subscription-report.export',['kind'=>'projects']+$filters))->assertOk()->assertDownload('buildself-subscription-projects-2026-01-01-2026-01-31.csv');
        $csv = $response->streamedContent();
        $this->assertStringContainsString("'=SUM(1,2)",$csv);
        $this->assertStringContainsString('Project BETA',$csv);
        $this->assertStringContainsString('100.00',$csv);
        $this->get(route('platform.subscription-report.export',['kind'=>'payments','from'=>'2026-02-01','to'=>'2026-02-28']))->assertOk()->assertDownload();
    }

    public function test_project_admin_cannot_access_reports_data_or_exports(): void
    {
        $this->get(route('platform.subscription-report'))->assertRedirect(route('login'));
        $this->fixture();
        $this->actingAs(User::where('email','alpha@example.test')->firstOrFail());
        $this->get(route('platform.subscription-report'))->assertForbidden();
        foreach (['projects','invoices','payments'] as $kind) {
            $this->getJson(route('platform.subscription-report.data',$kind))->assertForbidden();
            $this->get(route('platform.subscription-report.export',$kind))->assertForbidden();
        }
    }
}
