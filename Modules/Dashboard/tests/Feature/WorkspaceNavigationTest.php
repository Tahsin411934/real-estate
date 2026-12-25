<?php

namespace Modules\Dashboard\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\AccessControl\Models\User;
use Modules\Projects\Services\ProjectSubscription;
use Tests\TestCase;

class WorkspaceNavigationTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(): array
    {
        $this->travelTo(now()->setDate(2026,12,25));
        $root=User::factory()->create();$role=DB::table('roles')->insertGetId(['code'=>'nav_root','name'=>'Platform administrator','scope'=>'global']);
        foreach(DB::table('permissions')->pluck('id') as $id)DB::table('role_permissions')->insert(['role_id'=>$role,'permission_id'=>$id]);
        DB::table('user_global_roles')->insert(['user_id'=>$root->id,'role_id'=>$role,'role_scope'=>'global']);
        $plan=DB::table('subscription_plans')->insertGetId(['name'=>'Navigation plan','monthly_amount_minor'=>350000,'is_active'=>true]);
        $projects=[];$owners=[];
        foreach(['first','second'] as $name) {
            $projects[]=app(ProjectSubscription::class)->create(['name'=>ucfirst($name).' navigation project','code'=>strtoupper($name),'slug'=>$name,'first_name'=>'Project','last_name'=>'Admin','email'=>$name.'@nav.example.test','password'=>'NavigationPassword123','plan_id'=>$plan,'starts_on'=>'2026-12-01','first_due_on'=>'2026-12-01'],$root);
            $owners[]=User::where('email',$name.'@nav.example.test')->firstOrFail();
        }
        $this->actingAs($owners[0]);return [$root,$projects,$owners];
    }

    public function test_sidebar_renders_required_sequence_shortcuts_and_honest_planned_items(): void
    {
        $this->fixture();$html=$this->get(route('admin.dashboard'))->assertOk()->getContent();
        $start=strpos($html,'<aside id="admin-sidebar"');$sidebar=substr($html,$start,strpos($html,'</aside>',$start)-$start);
        $previous=-1;
        foreach(['data-sidebar-item="Project Dashboard"','data-sidebar-item="Finance"','data-sidebar-item="Reports"','data-sidebar-group="SHARES &amp; UNITS"','data-sidebar-group="FINANCE"','data-sidebar-group="INVENTORY MANAGEMENT"','data-sidebar-group="REQUISITION MANAGEMENT"','data-sidebar-group="DIRECTORY"','data-sidebar-group="REPORTS"','data-sidebar-group="OPERATIONS &amp; GOVERNANCE"'] as $marker) {
            $position=strpos($sidebar,$marker);$this->assertNotFalse($position,$marker);$this->assertGreaterThan($previous,$position);$previous=$position;
        }
        $this->assertStringContainsString('data-sidebar-item="Point &amp; Ranking"',$sidebar);
        $this->assertStringContainsString('aria-label="Coming soon"',$sidebar);
        $this->get(route('admin.workspace.section','finance'))->assertOk()->assertSee('Make Payments')->assertSee('maker/checker')->assertSee('Coming soon')->assertSee('Payments & Receipts');
        $this->get(route('admin.workspace.section','reports'))->assertOk()->assertSee('Statement of Affairs')->assertSee('Sundry Creditors')->assertSee('Coming soon');
    }

    public function test_project_photo_is_scoped_and_links_to_existing_gallery_editor(): void
    {
        [,$projects]=$this->fixture();
        $own=DB::table('project_images')->insertGetId(['project_id'=>$projects[0],'path'=>'projects/own.png','is_cover'=>true]);
        $other=DB::table('project_images')->insertGetId(['project_id'=>$projects[1],'path'=>'projects/other.png','is_cover'=>true]);
        $html=$this->get(route('admin.dashboard'))->assertOk()->getContent();
        $this->assertStringContainsString(route('admin.projects.image',[$projects[0],$own]),$html);
        $this->assertStringNotContainsString(route('admin.projects.image',[$projects[1],$other]),$html);
        $this->assertStringContainsString('Change project photo',$html);
        $this->get(route('admin.projects.index',['edit'=>1,'focus'=>'photo']))->assertOk()->assertSee('id="project-images"',false);
    }

    public function test_inventory_and_requisition_hubs_only_query_current_project(): void
    {
        [,$projects]=$this->fixture();
        foreach([[$projects[0],'OWN'],[$projects[1],'OTHER-1'],[$projects[1],'OTHER-2']] as [$project,$number])DB::table('material_requisitions')->insert(['project_id'=>$project,'requisition_number'=>$number,'status'=>'submitted']);
        $this->get(route('admin.workspace.section','requisitions'))->assertOk()->assertViewHas('requisitions',fn($counts)=>(int)$counts['submitted']===1)->assertDontSee('Second navigation project');
        $this->get(route('admin.workspace.section','inventory'))->assertOk()->assertViewHas('stock',fn($stock)=>$stock['items']===0)->assertSee('Material Catalog');
        $this->get(route('admin.workspace.section','buildings'))->assertOk()->assertSee('Units / Properties')->assertSee('Bookings');
        $this->get(route('admin.workspace.section','construction'))->assertOk()->assertSee('Site Updates');
    }

    public function test_restricted_staff_do_not_see_unauthorized_shortcuts_or_photo_edit_actions(): void
    {
        [,$projects]=$this->fixture();$user=User::factory()->create();
        $role=DB::table('roles')->insertGetId(['project_id'=>$projects[0],'code'=>'nav_viewer','name'=>'Viewer','scope'=>'project']);
        foreach(['admin.access','projects.view','materials.view'] as $code)DB::table('role_permissions')->insert(['role_id'=>$role,'permission_id'=>DB::table('permissions')->where('code',$code)->value('id')]);
        DB::table('user_project_roles')->insert(['user_id'=>$user->id,'project_id'=>$projects[0],'role_id'=>$role,'role_scope'=>'project']);
        $this->actingAs($user)->get(route('admin.dashboard'))->assertOk()->assertDontSee('data-sidebar-item="Finance"',false)->assertDontSee('Attach project photo')->assertDontSee('data-sidebar-item="Create Requisition"',false);
        $this->get(route('admin.workspace.section','finance'))->assertForbidden();
        $this->get(route('admin.workspace.section','inventory'))->assertOk();
    }
}
