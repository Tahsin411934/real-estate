<?php

namespace Modules\Dashboard\Tests\Feature;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\AccessControl\Models\User;
use Modules\Dashboard\Http\Controllers\Admin\ProjectOverviewController;
use Modules\Dashboard\Services\ProjectOverview;
use Modules\Finance\Services\ProjectCashLedger;
use Modules\Projects\Services\ProjectSubscription;
use Tests\TestCase;

class ProjectOverviewTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(): array
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-25 10:00:00','Asia/Dhaka'));
        $root=User::factory()->create();
        $role=DB::table('roles')->insertGetId(['code'=>'overview_root','name'=>'Root','scope'=>'global']);
        foreach(DB::table('permissions')->pluck('id') as $id)DB::table('role_permissions')->insert(['role_id'=>$role,'permission_id'=>$id]);
        DB::table('user_global_roles')->insert(['user_id'=>$root->id,'role_id'=>$role,'role_scope'=>'global']);
        $plan=DB::table('subscription_plans')->insertGetId(['name'=>'Overview plan','monthly_amount_minor'=>350000,'is_active'=>true]);
        $projects=[];$owners=[];
        foreach(['oasis','garden'] as $code) {
            $projects[]=app(ProjectSubscription::class)->create(['name'=>ucfirst($code).' project','code'=>strtoupper($code),'slug'=>$code,'first_name'=>'Project','last_name'=>'Admin','email'=>$code.'@example.test','password'=>'OverviewPassword123','plan_id'=>$plan,'starts_on'=>'2026-12-01','first_due_on'=>'2026-12-01'],$root);
            $owners[]=User::where('email',$code.'@example.test')->firstOrFail();
        }
        $this->actingAs($owners[0]);
        return [$root,$projects,$owners];
    }

    private function entry(string $type='expense',string $amount='150.25'): array
    {
        return ['request_key'=>(string)Str::uuid(),'type'=>$type,'category'=>$type==='expense' ? 'steel' : 'capital','entry_on'=>'2026-12-20','amount'=>$amount,'party'=>'BSRM vendor','description'=>'Project steel delivery','reference'=>'VCH-'.Str::random(12)];
    }

    public function test_assigned_admin_login_ignores_intended_screen_and_opens_own_dashboard(): void
    {
        [, $projects,$owners]=$this->fixture();$this->app['auth']->forgetGuards();
        $this->withSession(['url.intended'=>'/admin/projects'])->post('/login',['email'=>$owners[0]->email,'password'=>'OverviewPassword123'])->assertRedirect(route('admin.dashboard'));
        $this->get(route('admin.dashboard'))->assertOk()->assertViewIs('dashboard::project')->assertViewHas('project',fn($p)=>(int)$p->id===$projects[0])->assertSee('Oasis project')->assertSee('Active project')->assertSee('Project Administrator')->assertDontSee('Garden project')->assertSee('project-transactions-table');
    }

    public function test_real_kpis_budget_and_monthly_charts_are_project_scoped(): void
    {
        [$root,$p,$owners]=$this->fixture();$ledger=app(ProjectCashLedger::class);
        $ledger->post($p[0],$this->entry('income','17500000.00'),$owners[0]->id);
        $ledger->post($p[0],$this->entry('expense','9440000.00'),$owners[0]->id);
        $ledger->post($p[1],$this->entry('income','99999999.00'),$owners[1]->id);
        DB::table('projects')->where('id',$p[0])->update(['budget_minor'=>2000000000,'site_store_location'=>'Khulshi Site Yard']);
        $response=$this->get(route('admin.dashboard'))->assertOk()->assertSee('47.2%')->assertSee('Khulshi Site Yard')->assertSee('1,75,00,000')->assertSee('80,60,000')->assertDontSee('9,99,99,999');
        $this->assertSame(1750000000,$response->viewData('finance')['income']);
        $this->assertCount(6,$response->viewData('finance')['months']);
        $this->assertSame(944000000,$response->viewData('finance')['months'][5]['expense']);
        $this->getJson(route('admin.dashboard.transactions'))->assertOk()->assertJsonPath('recordsTotal',2);
        $this->getJson(route('admin.dashboard.transactions',['category'=>'steel']))->assertOk()->assertJsonPath('recordsTotal',1);
        $this->getJson(route('admin.dashboard.transactions',['search'=>['value'=>'Project steel delivery']]))->assertOk()->assertJsonPath('recordsFiltered',2);
        $this->getJson(route('admin.dashboard.transactions',['project_id'=>$p[1]]))->assertForbidden();
    }

    public function test_cash_posting_is_idempotent_validated_and_cannot_change_projects(): void
    {
        [,$p]=$this->fixture();$data=$this->entry();
        $id=$this->postJson(route('admin.dashboard.transactions.store'),$data)->assertOk()->json('id');
        $this->postJson(route('admin.dashboard.transactions.store'),$data)->assertOk()->assertJsonPath('id',$id);
        $this->postJson(route('admin.dashboard.transactions.store'),array_replace($data,['amount'=>'9.99']))->assertConflict();
        $this->postJson(route('admin.dashboard.transactions.store'),$this->entry()+['project_id'=>$p[1]])->assertForbidden();
        $this->postJson(route('admin.dashboard.transactions.store'),array_replace($this->entry(),['entry_on'=>'2027-01-01']))->assertUnprocessable();
        $this->postJson(route('admin.dashboard.transactions.store'),array_replace($this->entry(),['category'=>'member_payments']))->assertUnprocessable();
        $this->assertDatabaseCount('project_cash_entries',1);
        $this->assertSame(1,DB::table('access_activity_logs')->where('action','project.cash_posted')->count());
    }

    public function test_permissions_hide_financial_values_and_block_writes(): void
    {
        [,$p]=$this->fixture();$staff=User::factory()->create();
        $role=DB::table('roles')->insertGetId(['code'=>'overview_viewer','name'=>'Viewer','scope'=>'project','project_id'=>$p[0]]);
        foreach(['admin.access','projects.view'] as $code)DB::table('role_permissions')->insert(['role_id'=>$role,'permission_id'=>DB::table('permissions')->where('code',$code)->value('id')]);
        DB::table('user_project_roles')->insert(['user_id'=>$staff->id,'project_id'=>$p[0],'role_id'=>$role,'role_scope'=>'project']);
        $this->actingAs($staff)->get(route('admin.dashboard'))->assertOk()->assertViewHas('finance',null)->assertViewHas('stock',null)->assertDontSee('project-transactions-table')->assertDontSee('project-transaction-drawer');
        $this->getJson(route('admin.dashboard.transactions'))->assertForbidden();
        $this->postJson(route('admin.dashboard.transactions.store'),$this->entry())->assertForbidden();
        $this->putJson(route('admin.dashboard.settings'),['budget'=>'1000'])->assertForbidden();
    }

    public function test_budget_and_store_settings_use_project_scope_and_reject_stale_writes(): void
    {
        [,$p]=$this->fixture();$project=DB::table('projects')->where('id',$p[0])->first();
        $data=['version'=>ProjectOverviewController::version($project),'budget'=>'200000.50','site_store_location'=>'Khulshi Site Yard'];
        $this->putJson(route('admin.dashboard.settings'),$data)->assertOk();
        $this->assertDatabaseHas('projects',['id'=>$p[0],'budget_minor'=>20000050,'site_store_location'=>'Khulshi Site Yard']);
        $this->assertDatabaseHas('projects',['id'=>$p[1],'budget_minor'=>null]);
        $this->putJson(route('admin.dashboard.settings'),$data)->assertConflict();
    }

    public function test_stock_summary_handles_reorder_threshold_and_missing_rates_without_guessing(): void
    {
        [,$p]=$this->fixture();
        $a=DB::table('materials')->insertGetId(['project_id'=>$p[0],'code'=>'CEMENT','name'=>'Cement','unit_code'=>'bag','valuation_rate_minor'=>55050,'reorder_level'=>'10.000']);
        $b=DB::table('materials')->insertGetId(['project_id'=>$p[0],'code'=>'STEEL','name'=>'Steel','unit_code'=>'kg']);
        DB::table('project_material_stocks')->insert([['project_id'=>$p[0],'material_id'=>$a,'on_hand_qty'=>'10.000'],['project_id'=>$p[0],'material_id'=>$b,'on_hand_qty'=>'2.000']]);
        $stock=app(ProjectOverview::class)->stock($p[0]);
        $this->assertSame(550500,$stock['value']);$this->assertSame(1,$stock['alerts']);$this->assertSame(1,$stock['unpriced']);
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Not fully priced')->assertSee('1 Items');
        $this->assertSame(0,app(ProjectOverview::class)->stock($p[1])['items']);
    }

    public function test_member_payment_is_counted_once_and_reversal_is_excluded(): void
    {
        [,$projects,$owners]=$this->fixture();$project=$projects[0];
        $member=DB::table('member_profiles')->insertGetId(['project_id'=>$project,'member_code'=>'OV-M1','full_name'=>'Member receipt party','status'=>'active']);
        $property=DB::table('properties')->insertGetId(['project_id'=>$project,'code'=>'OV-F1','type'=>'flat','area_sqft'=>1000]);
        $booking=DB::table('property_bookings')->insertGetId(['project_id'=>$project,'property_id'=>$property,'customer_profile_id'=>$member,'booking_number'=>'OV-B1','agreed_price'=>1000,'booked_at'=>'2026-01-01 00:00:00','status'=>'converted']);
        $sale=DB::table('property_sales')->insertGetId(['project_id'=>$project,'property_id'=>$property,'customer_profile_id'=>$member,'booking_id'=>$booking,'sale_number'=>'OV-S1','sale_price'=>1000]);
        $payment=DB::table('sale_payments')->insertGetId(['sale_id'=>$sale,'payment_number'=>'OV-P1','amount'=>'100.50','method'=>'cash','received_on'=>'2026-12-20']);
        $ledger=app(ProjectCashLedger::class);
        $this->assertSame(10050,(int)$ledger->rows($project)->sum('amount_minor'));
        $this->getJson(route('admin.dashboard.transactions'))->assertOk()->assertJsonPath('recordsTotal',1)->assertSee('Member receipt party');
        DB::table('sale_payment_reversals')->insert(['payment_id'=>$payment,'reason'=>'Test reversal','reversed_by_user_id'=>$owners[0]->id]);
        $this->assertSame(0,$ledger->rows($project)->count());
    }
}
