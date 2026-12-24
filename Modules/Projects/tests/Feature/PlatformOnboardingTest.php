<?php

namespace Modules\Projects\Tests\Feature;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Modules\AccessControl\Models\User;
use Modules\Projects\Services\ProjectSubscription;
use Modules\Projects\Services\SubscriptionAccess;
use Tests\TestCase;

class PlatformOnboardingTest extends TestCase
{
    use RefreshDatabase;

    private function setupPlatform(): array
    {
        $this->travelTo(CarbonImmutable::parse('2027-01-10 10:00:00','Asia/Dhaka'));
        $root=User::factory()->create();
        $role=DB::table('roles')->insertGetId(['code'=>'onboarding_root','name'=>'Platform administrator','scope'=>'global']);
        foreach(['admin.access','access.manage','projects.view'] as $code) DB::table('role_permissions')->insert(['role_id'=>$role,'permission_id'=>DB::table('permissions')->where('code',$code)->value('id')]);
        DB::table('user_global_roles')->insert(['user_id'=>$root->id,'role_id'=>$role,'role_scope'=>'global']);
        $plan=DB::table('subscription_plans')->insertGetId(['name'=>'Growth','monthly_amount_minor'=>350000,'is_active'=>true,'features'=>'["Member portal"]']);
        $payload=['name'=>'New project','location'=>'Khulshi, Chattogram','share_number'=>24,'code'=>'NEW','slug'=>'new-project','first_name'=>'Project','last_name'=>'Admin','email'=>'new-admin@example.test','password'=>'InitialPassword123','password_confirmation'=>'InitialPassword123','phone'=>'01711796046','plan_id'=>$plan,'free_demo_until'=>'2027-01-31','starts_on'=>'2027-02-01','monthly_amount'=>'2750.25'];
        $this->actingAs($root);
        return [$root,$plan,$payload];
    }

    private function createProject(array $payload): int
    {
        $this->post(route('platform.projects.store'),$payload)->assertSessionHasNoErrors()->assertRedirect();
        return (int)DB::table('projects')->where('code',$payload['code'])->value('id');
    }

    public function test_custom_rate_and_demo_access_transition_into_exact_idempotent_monthly_billing(): void
    {
        [$root,$plan,$payload]=$this->setupPlatform();
        $project=$this->createProject($payload);
        $this->assertDatabaseHas('projects',['id'=>$project,'address'=>'Khulshi, Chattogram','total_land_shares'=>24]);
        $this->assertDatabaseHas('subscription_plans',['id'=>$plan,'monthly_amount_minor'=>350000]);
        $this->assertDatabaseHas('project_subscriptions',['project_id'=>$project,'free_demo_until'=>'2027-01-31','monthly_amount_minor'=>275025,'first_due_on'=>'2027-02-01']);
        $billing=app(ProjectSubscription::class);$billing->accrue($project);
        $this->assertDatabaseCount('project_subscription_invoices',0);
        $this->assertSame([],app(SubscriptionAccess::class)->blockedProjectIds([$project]));
        $this->travelTo(CarbonImmutable::parse('2027-01-31 23:59:59','Asia/Dhaka'));
        $billing->accrue($project);
        $this->assertDatabaseCount('project_subscription_invoices',0);
        $this->assertSame([],app(SubscriptionAccess::class)->blockedProjectIds([$project]));
        $this->travelTo(CarbonImmutable::parse('2027-02-01 00:00:00','Asia/Dhaka'));
        $billing->accrue($project);$billing->accrue($project);
        $this->assertDatabaseCount('project_subscription_invoices',1);
        $this->assertDatabaseHas('project_subscription_invoices',['period_on'=>'2027-02-01','due_on'=>'2027-02-01','amount_minor'=>275025]);
        $this->assertSame([],app(SubscriptionAccess::class)->blockedProjectIds([$project]));
        $invoice=DB::table('project_subscription_invoices')->first();
        $this->post(route('platform.projects.paid',[$project,$invoice->id]),['payment_reference'=>'BANK-NEW'])->assertRedirect();
        $this->getJson(route('platform.projects.data'))->assertOk()->assertJsonPath('data.0.due_minor','BDT 0.00');
        $this->assertDatabaseHas('project_subscription_invoices',['id'=>$invoice->id,'payment_reference'=>'BANK-NEW']);
    }

    public function test_mobile_location_shares_dates_and_paid_rate_are_validated_atomically(): void
    {
        [,, $payload]=$this->setupPlatform();
        foreach(['phone'=>'','location'=>'','share_number'=>0,'free_demo_until'=>'2027-02-01','monthly_amount'=>'0'] as $key=>$invalid) {
            $this->postJson(route('platform.projects.store'),array_replace($payload,[$key=>$invalid]))->assertUnprocessable()->assertJsonValidationErrors($key==='free_demo_until' ? 'free_demo_until' : $key);
        }
        $this->assertDatabaseCount('projects',0);
        $this->assertDatabaseCount('project_subscriptions',0);
        $this->assertDatabaseCount('users',1);
    }

    public function test_project_details_precede_dates_and_subscription_and_password_has_shared_toggle(): void
    {
        $this->setupPlatform();
        $html=$this->get(route('platform.projects.create'))->assertOk()->getContent();
        $this->assertTrue(strpos($html,'id="tenant-name"')<strpos($html,'id="tenant-location"'));
        $this->assertTrue(strpos($html,'id="tenant-location"')<strpos($html,'id="tenant-code"'));
        $this->assertTrue(strpos($html,'id="tenant-phone"')<strpos($html,'id="tenant-free_demo_until"'));
        $this->assertTrue(strpos($html,'id="tenant-free_demo_until"')<strpos($html,'data-plan-cards'));
        $this->assertStringContainsString('data-password-toggle="tenant-password"',$html);
        $this->assertStringContainsString('Edit amount',$html);
        $this->assertStringNotContainsString('name="first_due_on"',$html);
    }

    public function test_same_plan_rate_change_preserves_previous_invoices_and_uses_new_rate_next_cycle(): void
    {
        [$root,$plan,$payload]=$this->setupPlatform();
        $payload['free_demo_until']=null;$payload['starts_on']='2027-01-01';
        $project=$this->createProject($payload);$billing=app(ProjectSubscription::class);$billing->accrue($project);
        $s=DB::table('project_subscriptions')->where('project_id',$project)->first();
        $this->get(route('platform.projects.change',$project))->assertOk()->assertSee('Edit amount');
        $this->post(route('platform.projects.change.store',$project),['version'=>$s->version,'plan_id'=>$plan,'monthly_amount'=>'2999.99','timing'=>'next_cycle','reason'=>'Agreed renewal rate'])->assertSessionHasNoErrors()->assertRedirect();
        $this->travelTo(CarbonImmutable::parse('2027-02-01','Asia/Dhaka'));$billing->accrue($project);$billing->accrue($project);
        $this->assertDatabaseHas('project_subscription_invoices',['period_on'=>'2027-01-01','amount_minor'=>275025]);
        $this->assertDatabaseHas('project_subscription_invoices',['period_on'=>'2027-02-01','amount_minor'=>299999]);
        $this->assertDatabaseCount('project_subscription_invoices',2);
        $this->assertDatabaseHas('subscription_plans',['id'=>$plan,'monthly_amount_minor'=>350000]);
    }

    public function test_password_reset_is_platform_only_and_revokes_sessions_without_exposing_passwords(): void
    {
        [$root,,$payload]=$this->setupPlatform();$project=$this->createProject($payload);
        $admin=User::where('email',$payload['email'])->firstOrFail();
        DB::table('sessions')->insert(['id'=>'old-admin-session','user_id'=>$admin->id,'payload'=>'test','last_activity'=>now()->timestamp]);
        DB::table('password_reset_tokens')->insert(['email'=>$admin->email,'token'=>'old-reset-token','created_at'=>now()]);
        $page=$this->get(route('platform.projects.password',$project))->assertOk()->assertDontSee($payload['password'])->assertSee('data-password-toggle',false);
        $data=['version'=>$page->viewData('version'),'password'=>'ChangedPassword456','password_confirmation'=>'ChangedPassword456'];
        $this->actingAs($admin)->post(route('platform.projects.password.reset',$project),$data)->assertForbidden();
        $this->actingAs($root)->post(route('platform.projects.password.reset',$project),$data)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertTrue(Hash::check($data['password'],$admin->fresh()->password));
        $this->assertDatabaseMissing('sessions',['id'=>'old-admin-session']);
        $this->assertDatabaseMissing('password_reset_tokens',['email'=>$admin->email]);
        $log=DB::table('access_activity_logs')->where('action','tenant.admin_password_reset')->first();
        $this->assertNotNull($log);$this->assertStringNotContainsString($data['password'],$log->details);
        $this->post(route('platform.projects.password.reset',$project),$data)->assertSessionHasErrors('version');
        $this->get(route('platform.projects.show',$project))->assertOk()->assertDontSee($data['password']);
    }

    public function test_free_demo_ends_inclusively_and_requires_upgrade_without_automatic_charges(): void
    {
        [$root,,$payload]=$this->setupPlatform();
        $payload['plan_id']=DB::table('subscription_plans')->insertGetId(['name'=>'Free demo','monthly_amount_minor'=>0,'duration_months'=>1,'is_active'=>true]);
        $payload['monthly_amount']='0';$project=$this->createProject($payload);
        $billing=app(ProjectSubscription::class);
        $this->travelTo(CarbonImmutable::parse('2027-01-31 23:59:59','Asia/Dhaka'));$billing->accrue($project);
        $this->assertSame([],app(SubscriptionAccess::class)->blockedProjectIds([$project]));
        $this->travelTo(CarbonImmutable::parse('2027-02-01','Asia/Dhaka'));$billing->accrue($project);
        $this->assertSame([$project],app(SubscriptionAccess::class)->blockedProjectIds([$project]));
        $this->assertDatabaseCount('project_subscription_invoices',0);
    }

    public function test_due_sms_requires_configuration_and_uses_saved_mobile_with_failure_and_repeat_protection(): void
    {
        [,, $payload]=$this->setupPlatform();$payload['free_demo_until']=null;$payload['starts_on']='2027-01-01';
        $project=$this->createProject($payload);Http::fake();
        $this->postJson(route('platform.projects.reminder',$project))->assertUnprocessable()->assertJsonValidationErrors('sms');Http::assertNothingSent();
        config(['projects.subscription_sms'=>['endpoint'=>'https://sms.example.test/messages','token'=>'test-token','sender'=>'BuildSelf']]);
        Http::fake(['sms.example.test/*'=>Http::response(['accepted'=>true],202)]);
        $this->post(route('platform.projects.reminder',$project))->assertSessionHasNoErrors()->assertRedirect();
        Http::assertSent(fn($request)=>$request['recipient']===$payload['phone'] && str_contains($request['message'],'2,750.25'));
        $this->assertDatabaseHas('access_activity_logs',['action'=>'subscription.reminder_accepted','subject_id'=>$project]);
        $this->postJson(route('platform.projects.reminder',$project))->assertUnprocessable()->assertJsonValidationErrors('sms');
        Http::assertSentCount(1);
    }

    public function test_failed_sms_is_not_reported_or_audited_as_sent_and_tenant_cannot_send_it(): void
    {
        [$root,,$payload]=$this->setupPlatform();$payload['free_demo_until']=null;$payload['starts_on']='2027-01-01';
        $project=$this->createProject($payload);
        config(['projects.subscription_sms'=>['endpoint'=>'https://sms.example.test/messages','token'=>'test-token','sender'=>'BuildSelf']]);
        Http::fake(['sms.example.test/*'=>Http::response(['error'=>'Gateway unavailable'],503)]);
        $this->actingAs(User::where('email',$payload['email'])->firstOrFail())->postJson(route('platform.projects.reminder',$project))->assertForbidden();
        Http::assertNothingSent();
        $this->actingAs($root)->postJson(route('platform.projects.reminder',$project))->assertUnprocessable()->assertJsonValidationErrors('sms');
        $this->assertDatabaseMissing('access_activity_logs',['action'=>'subscription.reminder_accepted']);
    }

    public function test_demo_dates_cannot_leave_an_access_gap_and_fractional_shares_are_preserved(): void
    {
        [,, $payload]=$this->setupPlatform();
        $this->postJson(route('platform.projects.store'),array_replace($payload,['starts_on'=>'2027-02-03']))->assertUnprocessable()->assertJsonValidationErrors('starts_on');
        $this->assertDatabaseCount('projects',0);
        $project=$this->createProject(array_replace($payload,['share_number'=>'24.1250']));
        $this->assertDatabaseHas('projects',['id'=>$project,'total_land_shares'=>'24.1250']);
        $this->get(route('platform.projects.edit',$project))->assertOk()->assertSee('24.125');
        $this->getJson(route('platform.projects.data'))->assertOk()->assertJsonPath('data.0.total_land_shares','24.125');
    }
}
