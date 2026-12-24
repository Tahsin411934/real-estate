<?php

namespace Modules\Projects\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Modules\AccessControl\Models\User;
use Modules\AccessControl\Services\AdminAccess;
use Modules\Projects\Services\ProjectSubscription;
use Tests\TestCase;

class ProjectSubscriptionTest extends TestCase
{
    use RefreshDatabase;

    private function operator(): User
    {
        $user = User::factory()->create();
        $role = DB::table('roles')->insertGetId(['code'=>'platform_operator','name'=>'Platform operator','scope'=>'global']);
        foreach (['admin.access','access.manage','projects.view','projects.manage'] as $code) {
            $permission = DB::table('permissions')->where('code',$code)->value('id');
            DB::table('role_permissions')->insert(['role_id'=>$role,'permission_id'=>$permission]);
        }
        DB::table('user_global_roles')->insert(['user_id'=>$user->id,'role_id'=>$role,'role_scope'=>'global']);
        return $user;
    }

    private function payload(): array
    {
        $plan=DB::table('subscription_plans')->value('id') ?? DB::table('subscription_plans')->insertGetId(['name'=>'Standard','monthly_amount_minor'=>150025,'is_active'=>true]);
        return ['name'=>'Tenant One','location'=>'Khulshi, Chattogram','share_number'=>24,'phone'=>'01711796046','code'=>'TENANT-ONE','slug'=>'tenant-one','first_name'=>'Project','last_name'=>'Owner','email'=>'owner@example.com','password'=>'InitialPassword123','password_confirmation'=>'InitialPassword123','plan_id'=>$plan,'starts_on'=>'2026-12-20','first_due_on'=>'2026-12-25'];
    }

    public function test_platform_project_edit_updates_contacts_without_changing_billing_or_password(): void
    {
        $operator=$this->operator();$service=app(ProjectSubscription::class);
        $this->travelTo(now()->setDate(2026,12,28));
        $project=$service->create($this->payload(),$operator);$service->accrue($project);
        $original=DB::table('project_subscriptions')->where('project_id',$project)->first();
        $invoice=DB::table('project_subscription_invoices')->first();
        $admin=User::where('email','owner@example.com')->firstOrFail();
        $password=$admin->password;
        $response=$this->actingAs($operator)->getJson(route('platform.projects.data'))->assertOk();
        $this->assertStringContainsString(route('platform.projects.edit',$project),$response->json('data.0.actions'));
        $this->get(route('platform.projects.show',$project))->assertOk()->assertSee('Edit project');
        $this->get(route('platform.projects.edit',$project))->assertOk()->assertSee('Save changes')->assertSee('owner@example.com');
        $data=['name'=>'Updated project','location'=>'Khulshi, Chattogram','share_number'=>24,'code'=>'UPDATED','district'=>'Chattogram','first_name'=>'Updated','last_name'=>'Admin','email'=>'NEW@example.com','phone'=>'01711796046'];
        $this->put(route('platform.projects.update',$project),$data)->assertRedirect(route('platform.projects.show',$project));
        $this->assertDatabaseHas('projects',['id'=>$project,'name'=>'Updated project','code'=>'UPDATED','district'=>'Chattogram','slug'=>'tenant-one']);
        $this->assertDatabaseHas('users',['id'=>$admin->id,'name'=>'Updated Admin','email'=>'new@example.com','password'=>$password]);
        $this->assertDatabaseHas('project_subscriptions',['id'=>$original->id,'plan_id'=>$original->plan_id,'monthly_amount_minor'=>$original->monthly_amount_minor,'starts_on'=>$original->starts_on,'phone'=>'01711796046']);
        $this->assertDatabaseHas('project_subscription_invoices',['id'=>$invoice->id,'amount_minor'=>$invoice->amount_minor]);
        $this->assertDatabaseHas('access_activity_logs',['action'=>'tenant.updated','actor_user_id'=>$operator->id,'subject_id'=>$project]);
        $this->put(route('platform.projects.update',$project),$data+['plan_id'=>$original->plan_id])->assertSessionHasErrors('plan_id');
        $other=User::factory()->create();$data['email']=$other->email;
        $this->put(route('platform.projects.update',$project),$data)->assertSessionHasErrors('email');
        $this->assertDatabaseHas('users',['id'=>$admin->id,'email'=>'new@example.com']);
        $this->actingAs($admin)->get(route('platform.projects.edit',$project))->assertForbidden();
        $this->put(route('platform.projects.update',$project),$data)->assertForbidden();
        $this->assertDatabaseHas('projects',['id'=>$project,'name'=>'Updated project']);
    }

    public function test_onboarding_creates_project_account_and_project_only_access_atomically(): void
    {
        $operator = $this->operator();
        $this->actingAs($operator)->post(route('platform.projects.store'),$this->payload())->assertRedirect();
        $admin = User::where('email','owner@example.com')->firstOrFail();
        $this->assertTrue(Hash::check('InitialPassword123',$admin->password));
        $project = DB::table('projects')->where('code','TENANT-ONE')->value('id');
        $this->assertDatabaseHas('project_subscriptions',['project_id'=>$project,'admin_user_id'=>$admin->id,'monthly_amount_minor'=>150025]);
        $this->assertDatabaseHas('user_project_roles',['user_id'=>$admin->id,'project_id'=>$project]);
        $this->assertDatabaseMissing('user_global_roles',['user_id'=>$admin->id]);
        $access = app(AdminAccess::class);
        $this->assertSame([$project],$access->projectIds($admin,'inventory.manage'));
        $other = DB::table('projects')->insertGetId(['name'=>'Other tenant','code'=>'OTHER','slug'=>'other']);
        $this->actingAs($admin)->get(route('platform.projects.index'))->assertForbidden();
        $this->postJson('/admin/inventory/buildings',['project_id'=>$other,'name'=>'Intrusion','code'=>'BAD'])->assertForbidden();
        $this->actingAs($operator)->post(route('platform.projects.store'),$this->payload())->assertSessionHasErrors();
        $this->assertDatabaseCount('project_subscriptions',1);
        $this->actingAs($operator)->get(route('platform.projects.index'))->assertOk()->assertSee('subscription-projects-table')->assertSee(route('platform.projects.create'));
        $this->get(route('platform.projects.create'))->assertOk()->assertSee('tenant-project-form')->assertDontSee('tenant-project-drawer');
        $this->getJson(route('platform.projects.data'))->assertOk()->assertJsonPath('recordsTotal',2);
    }

    public function test_monthly_charges_are_idempotent_and_paid_history_is_preserved(): void
    {
        $operator=$this->operator(); $service=app(ProjectSubscription::class);
        $this->travelTo(now()->setDate(2027,3,5));
        $data=$this->payload();$data['starts_on']='2027-01-31';$data['first_due_on']='2027-01-31';
        $project=$service->create($data,$operator);$service->accrue($project);$service->accrue($project);
        $this->assertDatabaseCount('project_subscription_invoices',2);
        $this->assertDatabaseHas('project_subscription_invoices',['period_on'=>'2027-02-28','due_on'=>'2027-02-28']);
        $invoice=DB::table('project_subscription_invoices')->first();
        $this->actingAs($operator)->getJson(route('platform.projects.invoices.data',$project))->assertOk()->assertJsonPath('recordsTotal',2)->assertSee('Record subscription payment');
        $this->get(route('platform.projects.payment',[$project,$invoice->id]))->assertOk()->assertSee('subscription-payment-reference');
        $this->actingAs($operator)->post(route('platform.projects.paid',[$project,$invoice->id]),['payment_reference'=>'BANK-001'])->assertRedirect();
        $this->post(route('platform.projects.paid',[$project,$invoice->id]),['payment_reference'=>'DUPLICATE'])->assertRedirect();
        $this->assertDatabaseHas('project_subscription_invoices',['id'=>$invoice->id,'payment_reference'=>'BANK-001','paid_by'=>$operator->id]);
        $this->assertSame(1,DB::table('access_activity_logs')->where('action','subscription.paid')->count());
        $other=DB::table('projects')->insertGetId(['name'=>'Other','code'=>'OTHER','slug'=>'other']);
        $this->post(route('platform.projects.paid',[$other,$invoice->id]),['payment_reference'=>'WRONG'])->assertNotFound();
    }

    public function test_due_subscription_does_not_disable_project_admin(): void
    {
        $operator=$this->operator();$service=app(ProjectSubscription::class);$project=$service->create($this->payload(),$operator);
        $this->travelTo(now()->setDate(2027,3,5));$service->accrue($project);
        $admin=User::where('email','owner@example.com')->firstOrFail();
        $this->actingAs($admin)->get('/admin/projects')->assertOk();
        $this->get(route('platform.projects.show',$project))->assertForbidden();
        $this->actingAs($operator)->get(route('platform.projects.show',$project))->assertOk()->assertSee('Send SMS for due payment')->assertSee('SMS provider is not configured');
    }

    public function test_tenant_admin_cannot_read_or_change_another_projects_member(): void
    {
        $operator=$this->operator();$service=app(ProjectSubscription::class);
        $project=$service->create($this->payload(),$operator);
        $otherData=$this->payload();$otherData['code']='SECOND';$otherData['slug']='second';$otherData['email']='second@example.com';
        $other=$service->create($otherData,$operator);
        $secret=DB::table('member_profiles')->insertGetId(['project_id'=>$other,'member_code'=>'SECRET','full_name'=>'Private Other Member','phone'=>'01700000001','status'=>'active']);
        $own=DB::table('member_profiles')->insertGetId(['project_id'=>$project,'member_code'=>'OWN','full_name'=>'Own Member','phone'=>'01700000002','status'=>'active']);
        $admin=User::where('email','owner@example.com')->firstOrFail();
        $this->actingAs($admin)->getJson('/admin/members/data')->assertOk()->assertJsonPath('recordsTotal',1)->assertDontSee('Private Other Member');
        $this->get('/admin/members/'.$secret)->assertNotFound();
        $this->getJson('/admin/members/'.$secret.'/edit')->assertNotFound();
        $this->post('/admin/members/'.$secret.'/credentials',['password'=>'ChangedPassword123','password_confirmation'=>'ChangedPassword123'])->assertNotFound();
        $this->getJson('/admin/bookings/options?project_id='.$project)->assertOk()->assertDontSee('Private Other Member')->assertSee('Own Member');
    }

    public function test_super_admin_manages_dynamic_plans_and_existing_rates_stay_unchanged(): void
    {
        $operator=$this->operator();$this->actingAs($operator);
        $this->get(route('platform.plans.index'))->assertOk()->assertSee('subscription-plans-table');
        $this->post(route('platform.plans.store'),['name'=>'Monthly Standard','monthly_amount'=>'2500.50','is_active'=>1])->assertRedirect(route('platform.plans.index'));
        $plan=DB::table('subscription_plans')->first();
        $this->getJson(route('platform.plans.data'))->assertOk()->assertJsonPath('data.0.monthly_amount_minor','BDT 2,500.50');
        $this->get(route('platform.projects.create'))->assertOk()->assertSee('Monthly Standard')->assertSee('BDT 2,500.50');
        $service=app(ProjectSubscription::class);$this->travelTo(now()->setDate(2027,1,10));
        $project=$service->create($this->payload(),$operator);$service->accrue($project);
        $this->put(route('platform.plans.update',$plan->id),['name'=>'Updated Standard','monthly_amount'=>'3000.00','is_active'=>1,'version'=>1])->assertRedirect();
        $this->assertDatabaseHas('project_subscriptions',['project_id'=>$project,'plan_id'=>$plan->id,'plan_name'=>'Monthly Standard','monthly_amount_minor'=>250050]);
        $this->assertDatabaseHas('project_subscription_invoices',['amount_minor'=>250050]);
        $this->put(route('platform.plans.update',$plan->id),['name'=>'Stale edit','monthly_amount'=>'1.00','is_active'=>1,'version'=>1])->assertSessionHasErrors('version');
        $this->assertDatabaseHas('subscription_plans',['id'=>$plan->id,'name'=>'Updated Standard','monthly_amount_minor'=>300000]);
    }

    public function test_inactive_or_forged_plan_pricing_is_rejected_and_tenant_cannot_manage_plans(): void
    {
        $operator=$this->operator();$data=$this->payload();$plan=$data['plan_id'];
        $this->actingAs($operator)->post(route('platform.projects.store'),$data+['monthly_amount'=>'0'])->assertSessionHasErrors('monthly_amount');
        $this->assertDatabaseCount('projects',0);
        DB::table('subscription_plans')->where('id',$plan)->update(['is_active'=>false]);
        $this->post(route('platform.projects.store'),$data)->assertSessionHasErrors('plan_id');
        $this->assertDatabaseCount('projects',0);
        DB::table('subscription_plans')->where('id',$plan)->update(['is_active'=>true]);
        app(ProjectSubscription::class)->create($data,$operator);
        $admin=User::where('email',$data['email'])->firstOrFail();$this->actingAs($admin);
        foreach(['index','data','create'] as $route)$this->get(route('platform.plans.'.$route))->assertForbidden();
        $this->get(route('platform.plans.edit',$plan))->assertForbidden();
        $this->post(route('platform.plans.store'),['name'=>'Forbidden','monthly_amount'=>'1','is_active'=>1])->assertForbidden();
        $this->put(route('platform.plans.update',$plan),['name'=>'Forbidden','monthly_amount'=>'1','is_active'=>1,'version'=>1])->assertForbidden();
        $this->get('/admin/dashboard')->assertOk()->assertDontSee('Subscription plans');
    }

    public function test_plan_features_are_editable_in_drawer_and_preserved_for_existing_subscriptions(): void
    {
        $operator=$this->operator();$this->actingAs($operator);
        $this->postJson(route('platform.plans.store'),['name'=>'Professional','monthly_amount'=>'2500','is_active'=>1,'features'=>['  Member portal  ','Construction updates','']])->assertOk();
        $plan=DB::table('subscription_plans')->first();
        $this->assertSame(['Member portal','Construction updates'],json_decode($plan->features,true));
        $this->get(route('platform.plans.index'))->assertOk()->assertSee('subscription-plan-drawer')->assertSee('Add feature');
        $this->getJson(route('platform.plans.edit',$plan->id))->assertOk()->assertJsonPath('data.features.0','Member portal');
        $this->getJson(route('platform.plans.data'))->assertOk()->assertSee('Construction updates')->assertSee('subscription-plan-drawer');
        $this->get(route('platform.projects.create'))->assertOk()->assertSee('data-plan-cards',false)->assertSee('data-plan-option',false)->assertSee('Member portal');
        $project=app(ProjectSubscription::class)->create($this->payload(),$operator);
        $this->putJson(route('platform.plans.update',$plan->id),['name'=>'Professional','monthly_amount'=>'2500','is_active'=>1,'version'=>1,'features'=>['Updated feature']])->assertOk();
        $saved=DB::table('project_subscriptions')->where('project_id',$project)->first();
        $this->assertSame(['Member portal','Construction updates'],json_decode($saved->plan_features,true));
        $this->get(route('platform.projects.show',$project))->assertOk()->assertSee('Member portal')->assertDontSee('Updated feature');
        $this->postJson(route('platform.plans.store'),['name'=>'Duplicates','monthly_amount'=>'1','is_active'=>1,'features'=>['One',' one ']])->assertUnprocessable()->assertJsonValidationErrors('features.0');
        $this->postJson(route('platform.plans.store'),['name'=>'Too long','monthly_amount'=>'1','is_active'=>1,'features'=>[str_repeat('x',201)]])->assertUnprocessable()->assertJsonValidationErrors('features.0');
    }

    public function test_requested_subscription_examples_are_idempotent_and_render_selectable_cards(): void
    {
        $operator=$this->operator();$seeder=app(\Modules\Projects\Database\Seeders\SubscriptionExamplesSeeder::class);
        $passwords=['heights.demo@example.test'=>'UniqueHeightsPassword123','gardenview.demo@example.test'=>'UniqueGardenPassword123'];
        $first=$seeder->run($operator,$passwords);$second=$seeder->run($operator,$passwords);
        $this->assertTrue($first[0]['created']);$this->assertFalse($second[0]['created']);
        $this->assertDatabaseCount('subscription_plans',3);$this->assertDatabaseCount('projects',2);$this->assertDatabaseCount('project_subscriptions',2);$this->assertDatabaseCount('users',3);
        $this->assertDatabaseHas('project_subscriptions',['plan_name'=>'BuildSelf Growth','monthly_amount_minor'=>350000]);
        $this->actingAs($operator)->get(route('platform.projects.create'))->assertOk()->assertSee('type="radio"',false)->assertSee('BuildSelf Professional')->assertSee('Construction updates')->assertSee('data-plan-selection-name',false)->assertDontSee('<select id="tenant-plan"',false);
    }

    public function test_one_month_free_plan_has_calendar_expiry_and_never_generates_charges(): void
    {
        $operator=$this->operator();$this->actingAs($operator);
        $this->postJson(route('platform.plans.store'),['name'=>'Free month','monthly_amount'=>'0','one_month_free'=>1,'is_active'=>1,'features'=>['Explore the workspace']])->assertOk();
        $data=$this->payload();$data['starts_on']='2027-02-28';$data['free_demo_until']='2027-02-27';unset($data['first_due_on']);
        $this->post(route('platform.projects.store'),$data)->assertRedirect();
        $project=DB::table('projects')->where('code',$data['code'])->value('id');
        $this->assertDatabaseHas('project_subscriptions',['project_id'=>$project,'monthly_amount_minor'=>0,'ends_on'=>'2027-02-28']);
        $this->travelTo(now()->setDate(2027,3,3));app(ProjectSubscription::class)->accrue($project);
        $this->assertDatabaseCount('project_subscription_invoices',0);
        $this->get(route('platform.projects.show',$project))->assertOk()->assertSee('Expired on')->assertSee('No automatic charges');
        $this->postJson(route('platform.plans.store'),['name'=>'Invalid free plan','monthly_amount'=>'100','one_month_free'=>1,'is_active'=>1])->assertUnprocessable()->assertJsonValidationErrors('monthly_amount');
    }

    public function test_platform_dashboard_tracks_due_collections_and_upcoming_free_expiry(): void
    {
        $operator=$this->operator();$service=app(ProjectSubscription::class);$project=$service->create($this->payload(),$operator);
        $free=DB::table('subscription_plans')->insertGetId(['name'=>'Trial','monthly_amount_minor'=>0,'duration_months'=>1,'is_active'=>true]);
        $data=$this->payload();$data['code']='TRIAL';$data['slug']='trial';$data['email']='trial@example.com';$data['plan_id']=$free;$data['starts_on']='2026-12-01';
        $service->create($data,$operator);
        $this->travelTo(now()->setDate(2026,12,28));
        $this->actingAs($operator)->get(route('platform.dashboard'))->assertOk()->assertViewHas('projectCount',2)->assertViewHas('dueMinor',150025)->assertViewHas('upcomingCount',1)->assertDontSee('Project-wise subscription income and detailed collection reports.');
        $this->get(route('platform.subscription-report'))->assertOk()->assertSee('Project-wise billing summary')->assertSee('Cash received');
        $this->getJson(route('platform.dashboard.data','dues'))->assertOk()->assertJsonPath('recordsTotal',1);
        $this->getJson(route('platform.dashboard.data','renewals'))->assertOk()->assertJsonPath('data.0.event','Free plan expires');
        $invoice=DB::table('project_subscription_invoices')->first();
        $this->post(route('platform.projects.paid',[$project,$invoice->id]),['payment_reference'=>'DASHBOARD-TEST'])->assertRedirect();
        $this->get(route('platform.dashboard'))->assertOk()->assertViewHas('dueMinor',0)->assertViewHas('collectedMinor',150025);
        $this->getJson(route('platform.dashboard.data','payments'))->assertOk()->assertJsonPath('recordsTotal',1)->assertSee('DASHBOARD-TEST');
        $admin=User::where('email','owner@example.com')->firstOrFail();$this->actingAs($admin);
        $this->get(route('platform.dashboard'))->assertForbidden();$this->getJson(route('platform.dashboard.data','dues'))->assertForbidden();
        $this->get(route('platform.subscription-report'))->assertForbidden();
    }
}
