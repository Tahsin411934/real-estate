<?php

namespace Modules\Construction\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Modules\AccessControl\Models\User;
use Modules\Construction\Database\Seeders\ConstructionSampleSeeder;
use Tests\TestCase;

class ConstructionReusableTest extends TestCase
{
    use RefreshDatabase;

    private function actor(?int $project = null, array $permissions = ['construction.view','construction.manage','construction.publish','projects.view']): User
    {
        $user = User::factory()->create()->refresh();
        $role = DB::table('roles')->insertGetId(['code'=>'reuse-'.$user->id,'name'=>'Construction operator','scope'=>$project ? 'project' : 'global']);
        if($project===null) $permissions[]='access.manage';
        foreach (array_merge(['admin.access'],$permissions) as $permission) DB::table('role_permissions')->insert(['role_id'=>$role,'permission_id'=>DB::table('permissions')->where('code',$permission)->value('id')]);
        DB::table($project ? 'user_project_roles' : 'user_global_roles')->insert(['role_id'=>$role,'user_id'=>$user->id,'role_scope'=>$project ? 'project' : 'global'] + ($project ? ['project_id'=>$project] : []));
        $this->actingAs($user);return $user;
    }

    private function project(string $code = 'REUSE'): int
    {
        return DB::table('projects')->insertGetId(['code'=>$code,'name'=>$code.' project','slug'=>strtolower($code),'status'=>'active','published_at'=>now()]);
    }

    private function milestone(int $project, array $overrides = []): array
    {
        return array_replace(['project_id'=>$project,'title'=>'Foundation progress','stage'=>'foundation','status'=>'in_progress','progress'=>25,
            'target_on'=>now('Asia/Dhaka')->addDays(30)->toDateString(),'is_published'=>0],$overrides);
    }

    public function test_shared_drawer_edit_contract_actions_and_ajax_summary_are_consistent(): void
    {
        $this->actor();$project=$this->project();
        $this->get('/admin/construction/milestones')->assertOk()->assertSee('id="construction-drawer"',false)->assertSee('data-construction-add=',false);
        $this->getJson('/admin/construction/milestones/create?project='.$project)->assertOk()->assertJsonPath('data.project_id',(string)$project)->assertJsonCount(1,'projects');
        $saved=$this->postJson('/admin/construction/milestones?project='.$project,$this->milestone($project))->assertOk()->assertJsonPath('stats.milestones',1)->json();
        $edit=$this->getJson('/admin/construction/milestones/'.$saved['id'].'/edit')->assertOk()->assertJsonPath('data.progress',25)->assertJsonPath('data.lock_version',1)->json();
        $action=$this->getJson('/admin/construction/milestones/data?draw=1')->assertOk()->json('data.0.actions');
        $this->assertStringContainsString('aria-controls="construction-drawer"',$action);$this->assertStringContainsString('data-action-edit=',$action);$this->assertStringContainsString('fa-eye',$action);
        $data=$this->milestone($project,['progress'=>100,'status'=>'completed','completed_on'=>now('Asia/Dhaka')->toDateString(),'lock_version'=>$edit['data']['lock_version']]);
        $this->patchJson('/admin/construction/milestones/'.$saved['id'].'?project='.$project,$data)->assertOk()->assertJsonPath('stats.completed',1);
        $this->patchJson('/admin/construction/milestones/'.$saved['id'],$data)->assertConflict();
        $this->get('/admin/construction/milestones/'.$saved['id'])->assertOk()->assertSee('id="construction-drawer"',false);
    }

    public function test_json_editor_metadata_is_project_scoped_and_published_records_still_require_permission(): void
    {
        $a=$this->project();$b=$this->project('OTHER');$this->actor();
        $id=$this->postJson('/admin/construction/milestones',$this->milestone($a,['is_published'=>1]))->json('id');
        $this->actor($a,['construction.view','construction.manage']);
        $this->getJson('/admin/construction/milestones/create')->assertOk()->assertJsonCount(1,'projects')->assertJsonPath('projects.0.id',$a)->assertJsonCount(0,'publish_project_ids');
        $this->getJson('/admin/construction/milestones/'.$id.'/edit')->assertForbidden();
        $this->getJson('/admin/construction/updates/create?project='.$b)->assertForbidden();
        $this->actor($a,['construction.view']);
        $this->get('/admin/construction/milestones')->assertOk()->assertDontSee('id="construction-drawer"',false);
        $this->getJson('/admin/construction/milestones/create')->assertForbidden();
    }

    public function test_ajax_filter_scope_is_validated_before_writing_and_summary_uses_selected_project(): void
    {
        $a=$this->project();$b=$this->project('OTHER');$this->actor();
        $this->postJson('/admin/construction/milestones?project='.$a,$this->milestone($b))->assertOk()->assertJsonPath('stats.milestones',0);
        $this->actor($b,['construction.view','construction.manage']);
        $this->postJson('/admin/construction/milestones?project='.$a,$this->milestone($b))->assertForbidden();
        $this->assertDatabaseCount('construction_milestones',1);
    }

    public function test_demo_seed_adds_labelled_photos_and_all_statuses_without_changing_existing_records_or_repeating(): void
    {
        Storage::fake('local');$actor=$this->actor();$a=$this->project();$b=$this->project('OTHER');
        $originals=[];
        foreach ([$a,$b] as $project) {
            $path=UploadedFile::fake()->image('illustration.jpg',400,300)->store('projects','local');$originals[]=$path;
            DB::table('project_images')->insert(['project_id'=>$project,'path'=>$path,'is_cover'=>true]);
        }
        $existing=$this->postJson('/admin/construction/milestones',$this->milestone($a,['title'=>'Existing milestone']))->json('id');
        $projects=json_encode(DB::table('projects')->orderBy('id')->get());
        $gallery=json_encode(DB::table('project_images')->orderBy('id')->get());
        $seed=app(ConstructionSampleSeeder::class);
        $this->assertSame(['milestones'=>12,'site_updates'=>6,'photos'=>8],$seed->seedFor($actor,[$a,$b]));
        $this->assertDatabaseCount('construction_milestones',13);$this->assertDatabaseCount('construction_updates',6);$this->assertDatabaseCount('construction_images',8);
        $this->assertDatabaseHas('construction_milestones',['id'=>$existing,'title'=>'Existing milestone','progress'=>25]);
        foreach (['planned','in_progress','on_hold','completed'] as $status) $this->assertTrue(DB::table('construction_milestones')->where('title','like','DEMO%')->where('status',$status)->exists());
        $this->assertSame(4,DB::table('construction_updates')->whereNotNull('published_at')->count());
        foreach (DB::table('construction_updates')->get() as $update) $this->assertStringContainsString('architectural illustrations',$update->body);
        foreach ($originals as $path) Storage::disk('local')->assertExists($path);
        $this->assertSame($projects,json_encode(DB::table('projects')->orderBy('id')->get()));$this->assertSame($gallery,json_encode(DB::table('project_images')->orderBy('id')->get()));
        $before=[];foreach (['construction_milestones','construction_updates','construction_images','construction_activity'] as $table) $before[$table]=json_encode(DB::table($table)->orderBy('id')->get());
        $this->assertSame(['milestones'=>0,'site_updates'=>0,'photos'=>0],$seed->seedFor($actor,[$a,$b]));
        foreach ($before as $table=>$snapshot) $this->assertSame($snapshot,json_encode(DB::table($table)->orderBy('id')->get()));
        $this->assertCount(10,Storage::disk('local')->allFiles());
        $user=User::factory()->create(['member_portal_status'=>'active'])->refresh();
        $member=DB::table('member_profiles')->insertGetId(['member_code'=>'DEMO-MEMBER','full_name'=>'Demo viewer','status'=>'active','user_id'=>$user->id]);
        $property=DB::table('properties')->insertGetId(['project_id'=>$a,'type'=>'land','code'=>'DEMO-PLOT','area_sqft'=>1]);
        DB::table('property_bookings')->insert(['booking_number'=>'DEMO-BOOK','project_id'=>$a,'property_id'=>$property,'customer_profile_id'=>$member,'agreed_price'=>1000,'status'=>'confirmed','booked_at'=>now()]);
        $this->actingAs($user)->get('/member/construction')->assertOk()->assertSee('DEMO — Foundation and substructure')->assertSee('DEMO — Structural work progress briefing')->assertDontSee('DEMO — Internal quality checklist')->assertDontSee('DEMO — Internal handover preparation');
    }
}
