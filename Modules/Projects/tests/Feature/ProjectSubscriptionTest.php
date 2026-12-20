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
}
