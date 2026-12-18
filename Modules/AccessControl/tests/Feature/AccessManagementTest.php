<?php

namespace Modules\AccessControl\Tests\Feature;

use Modules\AccessControl\Models\User;
use Modules\AccessControl\Services\AdminAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccessManagementTest extends TestCase
{
    use RefreshDatabase;

    private function role(string $code, string $scope, array $permissions): int
    {
        $id = DB::table('roles')->insertGetId(['code'=>$code, 'name'=>ucwords(str_replace('_',' ',$code)), 'scope'=>$scope]);
        foreach ($permissions as $permission) DB::table('role_permissions')->insert(['role_id'=>$id,'permission_id'=>DB::table('permissions')->where('code',$permission)->value('id')]);
        return $id;
    }

    private function manager(): array
    {
        $user = User::factory()->create();
        $role = $this->role('administrator', 'global', ['admin.access','access.manage']);
        DB::table('user_global_roles')->insert(['user_id'=>$user->id,'role_id'=>$role,'role_scope'=>'global']);
        $this->actingAs($user);
        return [$user, $role];
    }

    public function test_management_pages_and_data_require_global_access_permission(): void
    {
        foreach (['users','roles','projects','activity'] as $page) {
            $this->get(route('admin.access.'.$page))->assertRedirect(route('login'));
        }
        $user=User::factory()->create();
        $role=$this->role('viewer','global',['admin.access','projects.view']);
        DB::table('user_global_roles')->insert(['user_id'=>$user->id,'role_id'=>$role,'role_scope'=>'global']);
        $this->actingAs($user)->get(route('admin.access.users'))->assertForbidden();
        $this->getJson(route('admin.access.users.data'))->assertForbidden();
        $this->post(route('admin.access.roles.store'), ['name'=>'Bad','code'=>'bad','scope'=>'global'])->assertForbidden();
    }

    public function test_manager_creates_user_and_resets_password_without_exposing_hashes(): void
    {
        [$admin,$role]=$this->manager();
        $this->post(route('admin.access.users.store'), ['name'=>'Office User','email'=>'office@example.test','password'=>'StrongOffice123','password_confirmation'=>'StrongOffice123','account_active'=>1,'roles'=>[$role]])->assertSessionHasNoErrors();
        $user=User::where('email','office@example.test')->firstOrFail();
        $this->assertTrue(Hash::check('StrongOffice123',$user->password));
        $this->assertDatabaseHas('user_global_roles',['user_id'=>$user->id,'role_id'=>$role]);
        $this->put(route('admin.access.users.update',$user), ['name'=>$user->name,'email'=>$user->email,'password'=>'NewOfficePass123','password_confirmation'=>'NewOfficePass123','account_active'=>1,'roles'=>[$role]])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('NewOfficePass123',$user->fresh()->password));
        $this->getJson(route('admin.access.users.data'))->assertOk()->assertDontSee($user->fresh()->password);
        $this->assertDatabaseCount('access_activity_logs',2);
    }

    public function test_self_disable_and_last_administrator_removal_roll_back(): void
    {
        [$admin,$role]=$this->manager();
        $payload=['name'=>$admin->name,'email'=>$admin->email,'account_active'=>0,'roles'=>[$role]];
        $this->put(route('admin.access.users.update',$admin),$payload)->assertSessionHasErrors('account_active');
        $payload['account_active']=1;$payload['roles']=[];
        $this->put(route('admin.access.users.update',$admin),$payload)->assertSessionHasErrors('access');
        $this->assertDatabaseHas('user_global_roles',['user_id'=>$admin->id,'role_id'=>$role]);
        $this->assertDatabaseCount('access_activity_logs',0);
    }

    public function test_last_manager_role_cannot_lose_critical_permissions(): void
    {
        [$admin,$role]=$this->manager();
        $this->put(route('admin.access.roles.update',$role), ['name'=>'Administrator','permissions'=>[]])->assertSessionHasErrors('access');
        $this->assertDatabaseCount('role_permissions',2);
    }

    public function test_project_permissions_are_scoped_and_can_be_revoked(): void
    {
        [$admin]=$this->manager();
        $user=User::factory()->create();
        $role=$this->role('project_reader','project',['admin.access','projects.view','inventory.view']);
        $project=DB::table('projects')->insertGetId(['code'=>'ACCESS-A','name'=>'Allowed Project','slug'=>'access-a','status'=>'active']);
        DB::table('projects')->insert(['code'=>'ACCESS-B','name'=>'Other Project','slug'=>'access-b','status'=>'active']);
        $payload=['user_id'=>$user->id,'project_id'=>$project,'role_id'=>$role];
        $this->post(route('admin.access.projects.grant'),$payload)->assertSessionHasNoErrors();
        $this->assertSame([$project],app(AdminAccess::class)->projectIds($user,'projects.view'));
        $this->assertSame(1,app(AdminAccess::class)->visibleProjects($user)->count());
        $this->delete(route('admin.access.projects.revoke'),$payload)->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('user_project_roles',$payload);
    }

    public function test_project_roles_cannot_grant_global_management_permissions(): void
    {
        $this->manager();
        $permission=DB::table('permissions')->where('code','access.manage')->value('id');
        $this->post(route('admin.access.roles.store'), ['name'=>'Escalation','code'=>'escalation','scope'=>'project','permissions'=>[$permission]])->assertSessionHasErrors('permissions');
        $this->assertDatabaseMissing('roles',['code'=>'escalation']);
    }

    public function test_global_roles_cannot_be_assigned_to_project_scope(): void
    {
        [$admin,$role]=$this->manager();
        $project=DB::table('projects')->insertGetId(['code'=>'ACCESS-A','name'=>'Allowed Project','slug'=>'access-a','status'=>'active']);
        $this->post(route('admin.access.projects.grant'),['user_id'=>$admin->id,'project_id'=>$project,'role_id'=>$role])->assertSessionHasErrors('role_id');
    }

    public function test_disabled_user_cannot_log_in_or_keep_an_existing_session(): void
    {
        $user=User::factory()->create(['account_active'=>false]);
        $this->post(route('login'),['email'=>$user->email,'password'=>'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_role_forms_and_tables_render_for_manager(): void
    {
        [$admin,$role]=$this->manager();
        foreach (['users','roles','projects','activity','users.create','roles.create'] as $page) $this->get(route('admin.access.'.$page))->assertOk();
        $this->get(route('admin.access.users.edit',$admin))->assertOk();
        $this->get(route('admin.access.roles.edit',$role))->assertOk();
        $this->getJson(route('admin.access.roles.data'))->assertOk()->assertJsonPath('recordsTotal',1);
    }
}
