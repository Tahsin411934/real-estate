<?php

namespace Modules\Projects\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\AccessControl\Models\User;
use Modules\AccessControl\Services\AccessManagement;
use Tests\TestCase;

class ProjectWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(): array
    {
        $operator=User::factory()->create();
        $role=DB::table('roles')->insertGetId(['code'=>'workspace_root','name'=>'Workspace Root','scope'=>'global']);
        foreach(DB::table('permissions')->pluck('id') as $permission) DB::table('role_permissions')->insert(['role_id'=>$role,'permission_id'=>$permission]);
        DB::table('user_global_roles')->insert(['user_id'=>$operator->id,'role_id'=>$role,'role_scope'=>'global']);
        $projects=[];$buildings=[];
        foreach(['ONE','TWO'] as $code){
            $project=DB::table('projects')->insertGetId(['name'=>'Project '.$code,'code'=>$code,'slug'=>strtolower($code),'status'=>'active']);
            $projects[$code]=$project;
            $buildings[$code]=DB::table('buildings')->insertGetId(['project_id'=>$project,'code'=>'BUILD-'.$code,'name'=>'Building '.$code]);
            DB::table('member_profiles')->insert(['project_id'=>$project,'member_code'=>'MEM-'.$code,'full_name'=>'Private member '.$code,'phone'=>'0170000000'.count($projects),'status'=>'active']);
            $property=DB::table('properties')->insertGetId(['project_id'=>$project,'code'=>'PLOT-'.$code,'type'=>'land','area_sqft'=>1000]);
            DB::table('property_status_histories')->insert(['property_id'=>$property,'to_status'=>'available','changed_by_user_id'=>$operator->id,'reason'=>'History '.$code]);
        }
        $this->actingAs($operator);
        return [$operator,$projects,$buildings];
    }

    public function test_root_selects_project_workspace_without_impersonation_and_queries_are_scoped(): void
    {
        [$operator,$projects,$buildings]=$this->fixture();
        $this->get(route('platform.dashboard'))->assertOk()->assertSee('platform-project-selector')->assertSee('data-sidebar-default-collapsed',false)->assertSee('aria-controls="platform-super-admin-menu" aria-expanded="false"',false);
        $this->post(route('platform.workspace.select'),['project_id'=>$projects['ONE']])->assertRedirect(route('admin.dashboard'))->assertSessionHas('platform.workspace_project_id',$projects['ONE']);
        $this->assertAuthenticatedAs($operator);
        $this->get(route('admin.dashboard'))->assertOk()->assertViewIs('dashboard::project')->assertViewHas('project',fn($project)=>(int)$project->id===$projects['ONE'])->assertSee('Exit workspace')->assertDontSee('Private member TWO');
        $this->getJson('/admin/projects/data')->assertOk()->assertJsonPath('recordsTotal',1)->assertJsonPath('data.0.id',$projects['ONE']);
        $this->getJson('/admin/inventory/buildings/data')->assertOk()->assertJsonPath('recordsTotal',1)->assertSee('Building ONE')->assertDontSee('Building TWO');
        $this->getJson('/admin/inventory/history/data')->assertOk()->assertJsonPath('recordsTotal',1)->assertSee('History ONE')->assertDontSee('History TWO');
        $this->getJson('/admin/members/data')->assertOk()->assertJsonPath('recordsTotal',1)->assertSee('Private member ONE')->assertDontSee('Private member TWO');
        $this->getJson('/admin/inventory/buildings/'.$buildings['TWO'].'/edit')->assertNotFound();
        $this->postJson('/admin/inventory/buildings',['project_id'=>$projects['TWO'],'code'=>'NO','name'=>'Forbidden'])->assertForbidden();
        $this->get('/admin/access/users')->assertForbidden();
        $this->getJson(route('platform.projects.data'))->assertOk()->assertJsonPath('recordsTotal',2);

        $this->post(route('platform.workspace.select'),['project_id'=>$projects['TWO']])->assertRedirect();
        $this->getJson('/admin/members/data')->assertOk()->assertJsonPath('recordsTotal',1)->assertSee('Private member TWO')->assertDontSee('Private member ONE');
        $this->delete(route('platform.workspace.clear'))->assertRedirect(route('platform.dashboard'))->assertSessionMissing('platform.workspace_project_id');
        $this->get(route('admin.dashboard'))->assertRedirect(route('platform.dashboard'));
        $this->assertAuthenticatedAs($operator);
    }

    public function test_project_admin_cannot_select_root_workspaces_or_forge_a_different_project(): void
    {
        [$operator,$projects]=$this->fixture();
        $tenant=User::factory()->create();
        $role=DB::table('roles')->insertGetId(['code'=>'workspace_tenant','name'=>'Project Admin','scope'=>'project']);
        foreach(DB::table('permissions')->whereIn('code',AccessManagement::PROJECT_PERMISSIONS)->pluck('id') as $permission) DB::table('role_permissions')->insert(['role_id'=>$role,'permission_id'=>$permission]);
        DB::table('user_project_roles')->insert(['user_id'=>$tenant->id,'project_id'=>$projects['TWO'],'role_id'=>$role,'role_scope'=>'project']);
        $this->actingAs($tenant)->withSession(['platform'=>['workspace_project_id'=>$projects['ONE']]]);
        $this->getJson('/admin/projects/data')->assertOk()->assertJsonPath('recordsTotal',1)->assertJsonPath('data.0.id',$projects['TWO']);
        $this->post(route('platform.workspace.select'),['project_id'=>$projects['ONE']])->assertForbidden();
        $this->delete(route('platform.workspace.clear'))->assertForbidden();
        $this->get('/admin/dashboard')->assertOk()->assertDontSee('platform-project-selector')->assertDontSee('platform-super-admin-menu');
    }

    public function test_invalid_workspace_selection_does_not_replace_current_selection(): void
    {
        [$operator,$projects]=$this->fixture();
        $this->post(route('platform.workspace.select'),['project_id'=>$projects['ONE']])->assertRedirect();
        $this->postJson(route('platform.workspace.select'),['project_id'=>999999])->assertUnprocessable()->assertSessionHas('platform.workspace_project_id',$projects['ONE']);
        $this->getJson('/admin/projects/data')->assertOk()->assertJsonPath('recordsTotal',1)->assertJsonPath('data.0.id',$projects['ONE']);
    }
}
