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
        return ['name'=>'Tenant One','code'=>'TENANT-ONE','slug'=>'tenant-one','first_name'=>'Project','last_name'=>'Owner','email'=>'owner@example.com','password'=>'InitialPassword123','password_confirmation'=>'InitialPassword123','monthly_amount'=>'1500.25','starts_on'=>'2026-12-20','first_due_on'=>'2026-12-25'];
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
}
