<?php

namespace Modules\AccessControl\Tests\Feature;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Modules\AccessControl\Models\User;
use Modules\AccessControl\Services\ProjectTeam;
use Modules\Projects\Services\ProjectSubscription;
use Tests\TestCase;

class ProjectTeamTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(): array
    {
        $this->travelTo(CarbonImmutable::parse('2027-01-10 12:00:00','Asia/Dhaka'));
        $root=User::factory()->create();
        $role=DB::table('roles')->insertGetId(['code'=>'team_root','name'=>'Platform Root','scope'=>'global']);
        foreach(DB::table('permissions')->pluck('id') as $permission)DB::table('role_permissions')->insert(['role_id'=>$role,'permission_id'=>$permission]);
        DB::table('user_global_roles')->insert(['user_id'=>$root->id,'role_id'=>$role,'role_scope'=>'global']);
        $plan=DB::table('subscription_plans')->insertGetId(['name'=>'Team testing','monthly_amount_minor'=>100000,'is_active'=>true]);
        $projects=[];$owners=[];
        foreach(['one','two'] as $code) {
            $projects[] = app(ProjectSubscription::class)->create(['name'=>'Project '.$code,'code'=>strtoupper($code),'slug'=>$code,'first_name'=>'Project','last_name'=>$code,'email'=>$code.'@example.test','password'=>'OwnerPassword123','plan_id'=>$plan,'starts_on'=>'2027-01-01','first_due_on'=>'2027-01-05'],$root);
            $owners[]=User::where('email',$code.'@example.test')->firstOrFail();
        }
        $this->actingAs($owners[0]);
        return [$root,...$owners,...$projects];
    }

    private function permission(string $code): int {return (int)DB::table('permissions')->where('code',$code)->value('id');}
    private function role(string $name,array $codes=[]): int
    {
        return (int)$this->postJson(route('admin.team.store','roles'),['name'=>$name,'permissions'=>array_map($this->permission(...),$codes)])->assertOk()->json('id');
    }
    private function staff(string $email,int $role): int
    {
        return (int)$this->postJson(route('admin.team.store','users'),['name'=>'Site staff','email'=>$email,'password'=>'StaffPassword123','password_confirmation'=>'StaffPassword123','account_active'=>1,'roles'=>[$role]])->assertOk()->json('id');
    }

    public function test_owner_can_create_staff_roles_and_permissions_remain_project_scoped(): void
    {
        [$root,$owner,$other,$a,$b]=$this->fixture();
        $this->get(route('admin.team.index','roles'))->assertOk()->assertSee('data-admin-table',false)->assertSee('id="team-drawer"',false)->assertDontSee('access.manage');
        $role=$this->role('Store Officer',['materials.request']);
        $this->assertDatabaseHas('roles',['id'=>$role,'project_id'=>$a,'scope'=>'project','is_protected'=>false]);
        $this->assertDatabaseHas('role_permissions',['role_id'=>$role,'permission_id'=>$this->permission('materials.view')]);
        $staff=$this->staff('store@example.test',$role);
        $this->assertDatabaseHas('user_project_roles',['user_id'=>$staff,'project_id'=>$a,'role_id'=>$role]);
        $this->assertDatabaseMissing('user_global_roles',['user_id'=>$staff]);
        $this->assertTrue(Hash::check('StaffPassword123',User::findOrFail($staff)->password));
        $this->getJson(route('admin.team.data','users'))->assertOk()->assertJsonPath('recordsTotal',2)->assertDontSee('two@example.test')->assertDontSee('StaffPassword123');
        $this->getJson(route('admin.team.edit',['users',$staff]))->assertOk()->assertJsonMissingPath('data.password');
        $this->actingAs(User::findOrFail($staff))->get('/admin/projects')->assertOk()->assertSee('Project one')->assertDontSee('Project two');
        $this->get('/admin/team/users')->assertForbidden();$this->get('/admin/payments')->assertForbidden();
        $this->get('/platform/dashboard')->assertForbidden();$this->get('/admin/access/roles')->assertForbidden();
    }

    public function test_cross_project_user_and_role_ids_are_rejected(): void
    {
        [$root,$owner,$other,$a,$b]=$this->fixture();
        $this->actingAs($other);$role=$this->role('Private B role',['payments.view']);$staff=$this->staff('private-b@example.test',$role);
        $this->actingAs($owner);
        $this->getJson(route('admin.team.edit',['roles',$role]))->assertNotFound();
        $this->patchJson(route('admin.team.update',['roles',$role]),['name'=>'Forged'])->assertNotFound();
        $this->getJson(route('admin.team.edit',['users',$staff]))->assertNotFound();
        $this->patchJson(route('admin.team.update',['users',$staff]),['name'=>'Forged'])->assertNotFound();
        $this->postJson(route('admin.team.store','users'),['name'=>'Forged','email'=>'forged@example.test','password'=>'StaffPassword123','password_confirmation'=>'StaffPassword123','account_active'=>1,'roles'=>[$role]])->assertUnprocessable()->assertJsonValidationErrors('roles');
        $this->postJson(route('admin.team.store','roles'),['project_id'=>$b,'name'=>'Forged','permissions'=>[]])->assertForbidden();
        $this->assertDatabaseHas('roles',['id'=>$role,'name'=>'Private B role','project_id'=>$b]);
        $this->assertDatabaseMissing('users',['email'=>'forged@example.test']);
    }

    public function test_platform_permissions_and_owner_roles_cannot_be_assigned_to_staff(): void
    {
        [$root,$owner,$other,$a]=$this->fixture();
        $this->postJson(route('admin.team.store','roles'),['name'=>'Escalation','permissions'=>[$this->permission('access.manage')]])->assertUnprocessable()->assertJsonValidationErrors('permissions');
        $this->postJson(route('admin.team.store','roles'),['name'=>'Escalation','scope'=>'global','permissions'=>[]])->assertUnprocessable()->assertJsonValidationErrors('scope');
        $protected=DB::table('roles')->where('project_id',$a)->where('is_protected',true)->first();
        $this->getJson(route('admin.team.edit',['roles',$protected->id]))->assertForbidden();
        $this->patchJson(route('admin.team.update',['roles',$protected->id]),['name'=>'Changed','permissions'=>[],'version'=>app(ProjectTeam::class)->roleVersion($protected)])->assertForbidden();
        $this->postJson(route('admin.team.store','users'),['name'=>'Extra owner','email'=>'extra@example.test','password'=>'StaffPassword123','password_confirmation'=>'StaffPassword123','account_active'=>1,'roles'=>[$protected->id]])->assertUnprocessable()->assertJsonValidationErrors('roles');
        $this->getJson(route('admin.team.edit',['users',$owner->id]))->assertForbidden();
        $this->getJson(route('admin.team.edit',['users',$root->id]))->assertNotFound();
    }

    public function test_user_edits_require_fresh_versions_and_can_revoke_staff_access(): void
    {
        [$root,$owner,$other,$a]=$this->fixture();$role=$this->role('Store role',['materials.view']);$staff=$this->staff('store@example.test',$role);
        $edit=$this->getJson(route('admin.team.edit',['users',$staff]))->assertOk()->json();
        $data=['name'=>'Reviewed staff','email'=>'reviewed@example.test','account_active'=>1,'roles'=>[$role],'version'=>$edit['version'],'password'=>'UpdatedPassword123','password_confirmation'=>'UpdatedPassword123'];
        $this->patchJson(route('admin.team.update',['users',$staff]),$data)->assertOk();
        $this->patchJson(route('admin.team.update',['users',$staff]),$data)->assertConflict();
        $this->assertTrue(Hash::check('UpdatedPassword123',User::findOrFail($staff)->password));
        $data['version']=$this->getJson(route('admin.team.edit',['users',$staff]))->json('version');$data['account_active']=0;unset($data['password'],$data['password_confirmation']);
        $this->patchJson(route('admin.team.update',['users',$staff]),$data)->assertOk();
        $this->assertDatabaseHas('users',['id'=>$staff,'account_active'=>false]);
        $this->assertDatabaseHas('access_activity_logs',['action'=>'project.user_updated','actor_user_id'=>$owner->id,'subject_id'=>$staff]);
        $this->actingAs(User::findOrFail($staff))->get('/admin/projects')->assertRedirect(route('login'));
    }

    public function test_delegated_manager_cannot_grant_or_reset_higher_privilege_accounts(): void
    {
        [$root,$owner,$other,$a]=$this->fixture();
        $finance=$this->role('Finance Officer',['payments.manage']);$financeUser=$this->staff('finance@example.test',$finance);
        $manager=$this->role('Limited team manager',['team.manage']);$managerUser=$this->staff('manager@example.test',$manager);
        $this->actingAs(User::findOrFail($managerUser));
        $this->get('/admin/team/users')->assertOk();
        $this->postJson(route('admin.team.store','roles'),['name'=>'More powers','permissions'=>[$this->permission('payments.manage')]])->assertUnprocessable()->assertJsonValidationErrors('permissions');
        $this->getJson(route('admin.team.edit',['roles',$finance]))->assertForbidden();
        $this->getJson(route('admin.team.edit',['users',$financeUser]))->assertForbidden();
        $this->postJson(route('admin.team.store','users'),['name'=>'Hidden Finance','email'=>'hidden@example.test','password'=>'StaffPassword123','password_confirmation'=>'StaffPassword123','account_active'=>1,'roles'=>[$finance]])->assertUnprocessable()->assertJsonValidationErrors('roles');
        $this->get('/platform/subscription-report')->assertForbidden();
    }
}
