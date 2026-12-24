<?php

namespace Modules\Construction\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Modules\AccessControl\Models\User;
use Tests\TestCase;

class ConstructionProgressTest extends TestCase
{
    use RefreshDatabase;

    private function project(string $code = 'BUILD'): int
    {
        return DB::table('projects')->insertGetId(['code'=>$code, 'name'=>$code.' Project', 'slug'=>strtolower($code)]);
    }

    private function staff(?int $project = null, array $permissions = ['construction.view','construction.manage','construction.publish']): User
    {
        $user = User::factory()->create();
        $role = DB::table('roles')->insertGetId(['code'=>'build-'.$user->id,'name'=>'Construction staff','scope'=>$project ? 'project' : 'global']);
        if($project===null) $permissions[]='access.manage';
        foreach (array_merge(['admin.access'], $permissions) as $permission) DB::table('role_permissions')->insert([
            'role_id'=>$role, 'permission_id'=>DB::table('permissions')->where('code',$permission)->value('id'),
        ]);
        DB::table($project ? 'user_project_roles' : 'user_global_roles')->insert(['user_id'=>$user->id,'role_id'=>$role,'role_scope'=>$project ? 'project' : 'global'] + ($project ? ['project_id'=>$project] : []));
        $this->actingAs($user);
        return $user;
    }

    private function milestone(int $project, array $overrides = []): array
    {
        return array_replace(['project_id'=>$project,'title'=>'Foundation works','stage'=>'foundation','starts_on'=>null,
            'target_on'=>now()->addDays(20)->toDateString(),'status'=>'in_progress','progress'=>35,'is_published'=>1],$overrides);
    }

    private function updateData(int $project, array $overrides = []): array
    {
        return array_replace(['project_id'=>$project,'title'=>'Site observation','body'=>'Concrete work progressed on site.',
            'observed_on'=>now('Asia/Dhaka')->toDateString(),'is_published'=>1],$overrides);
    }

    private function saveMilestone(int $project, array $changes = []): int
    {
        $this->post('/admin/construction/milestones',$this->milestone($project,$changes))->assertSessionHasNoErrors()->assertRedirect();
        return (int) DB::table('construction_milestones')->max('id');
    }

    private function member(int $project, string $status = 'confirmed'): array
    {
        $user=User::factory()->create(['member_portal_status'=>'active'])->refresh();
        $member=DB::table('member_profiles')->insertGetId(['member_code'=>'CM-'.$user->id,'full_name'=>'Construction Member','status'=>'active','user_id'=>$user->id]);
        $property=DB::table('properties')->insertGetId(['project_id'=>$project,'type'=>'land','code'=>'CM-P-'.$user->id,'area_sqft'=>1000]);
        $booking=DB::table('property_bookings')->insertGetId(['customer_profile_id'=>$member,'property_id'=>$property,'project_id'=>$project,
            'booking_number'=>'CM-B-'.$user->id,'agreed_price'=>1000,'status'=>$status,'booked_at'=>now()]);
        return [$user,$member,$booking,$property];
    }

    public function test_milestone_creation_progress_completion_version_guard_and_history(): void
    {
        $project=$this->project();$this->staff();
        $id=$this->saveMilestone($project);
        $this->get('/admin/construction/milestones/'.$id)->assertOk()->assertSee('35%')->assertSee('Published to members');
        $completed=$this->milestone($project,['progress'=>100,'status'=>'completed','completed_on'=>now('Asia/Dhaka')->toDateString(),'lock_version'=>1]);
        $this->patch('/admin/construction/milestones/'.$id,$completed)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('construction_milestones',['id'=>$id,'status'=>'completed','progress'=>100,'lock_version'=>2]);
        $this->patchJson('/admin/construction/milestones/'.$id,$completed)->assertConflict();
        $this->assertDatabaseCount('construction_activity',2);
        $this->getJson('/admin/construction/milestones/data?draw=1')->assertOk()->assertJsonPath('data.0.progress','100%');
    }

    public function test_milestone_state_and_date_validation_reject_inconsistent_records(): void
    {
        $p=$this->project();$this->staff();
        foreach ([['status'=>'completed','progress'=>20],['status'=>'in_progress','progress'=>100],['status'=>'planned','progress'=>2],
            ['progress'=>101],['status'=>'completed','progress'=>100],['completed_on'=>now()->toDateString()],
            ['starts_on'=>'2026-05-10','target_on'=>'2026-05-01'],['status'=>'completed','progress'=>100,'starts_on'=>'2026-05-10','target_on'=>'2026-05-20','completed_on'=>'2026-05-01']] as $changes) {
            $this->postJson('/admin/construction/milestones',$this->milestone($p,$changes))->assertUnprocessable();
        }
        $this->assertDatabaseCount('construction_milestones',0);
    }

    public function test_admin_scope_read_only_and_publishing_permissions_apply_to_pages_and_mutations(): void
    {
        $a=$this->project();$b=$this->project('OTHER');$this->staff();$id=$this->saveMilestone($b);
        $this->staff($a,['construction.view','construction.manage']);
        $this->getJson('/admin/construction/milestones/data?draw=1')->assertOk()->assertJsonCount(0,'data');
        $this->get('/admin/construction/milestones/'.$id)->assertForbidden();
        $this->get('/admin/construction/milestones?project='.$b)->assertForbidden();
        $this->postJson('/admin/construction/milestones',$this->milestone($b))->assertForbidden();
        $this->postJson('/admin/construction/milestones',$this->milestone($a))->assertForbidden();
        $draft=$this->saveMilestone($a,['is_published'=>0]);
        $this->get('/admin/construction/milestones/'.$draft.'/edit')->assertOk();
        $this->staff($a,['construction.view']);
        $this->get('/admin/construction/milestones/create')->assertForbidden();
        $this->patchJson('/admin/construction/milestones/'.$draft,$this->milestone($a,['lock_version'=>1,'is_published'=>0]))->assertForbidden();
        $this->staff($b,['construction.view','construction.manage']);
        $this->get('/admin/construction/milestones/'.$id.'/edit')->assertForbidden();
        $this->patchJson('/admin/construction/milestones/'.$id,$this->milestone($b,['lock_version'=>1,'is_published'=>0]))->assertForbidden();
    }

    public function test_site_photos_remain_private_and_bad_edits_do_not_leave_orphan_uploads(): void
    {
        Storage::fake('local');$p=$this->project();$other=$this->project('OTHER');$this->staff();
        $milestone=$this->saveMilestone($p);
        $payload=$this->updateData($p,['milestone_id'=>$milestone,'images'=>[UploadedFile::fake()->image('site.jpg',400,300)]]);
        $this->post('/admin/construction/updates',$payload)->assertSessionHasNoErrors();
        $record=DB::table('construction_updates')->first();$image=DB::table('construction_images')->first();
        Storage::disk('local')->assertExists($image->path);
        $this->get('/admin/construction/images/'.$image->id)->assertOk()->assertHeader('X-Content-Type-Options','nosniff');
        $this->patch('/admin/construction/updates/'.$record->id,$this->updateData($p,['milestone_id'=>$milestone,'lock_version'=>1,
            'remove_images'=>[$image->id], 'images'=>[UploadedFile::fake()->image('replacement.png',400,300)]]))->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($image->path);
        $replacement=DB::table('construction_images')->first();
        $this->patchJson('/admin/construction/updates/'.$record->id,$this->updateData($p,['lock_version'=>1,
            'images'=>[UploadedFile::fake()->image('stale.jpg',400,300)]]))->assertConflict();
        $this->assertCount(1,Storage::disk('local')->allFiles('construction'));
        $foreign=$this->saveMilestone($other);
        $this->post('/admin/construction/updates',$this->updateData($p,['milestone_id'=>$foreign,
            'images'=>[UploadedFile::fake()->image('wrong-project.jpg',400,300)]]))->assertSessionHasErrors('milestone_id');
        $this->assertCount(1,Storage::disk('local')->allFiles('construction'));
        $this->assertDatabaseCount('construction_updates',1);
        $this->staff($other,['construction.view']);
        $this->get('/admin/construction/images/'.$replacement->id)->assertForbidden();
    }

    public function test_draft_milestone_link_upload_types_photo_limits_and_record_project_are_validated(): void
    {
        Storage::fake('local');$p=$this->project();$other=$this->project('OTHER');$this->staff();
        $draft=$this->saveMilestone($p,['is_published'=>0]);
        $this->postJson('/admin/construction/updates',$this->updateData($p,['milestone_id'=>$draft]))->assertUnprocessable();
        $this->postJson('/admin/construction/updates',$this->updateData($p,['images'=>[UploadedFile::fake()->create('bad.svg',1,'image/svg+xml')]]))->assertUnprocessable();
        $this->postJson('/admin/construction/updates',$this->updateData($p,['images'=>array_map(fn()=>UploadedFile::fake()->image('x.jpg',100,100),range(1,9))]))->assertUnprocessable();
        $this->postJson('/admin/construction/updates',$this->updateData($p,['observed_on'=>now('Asia/Dhaka')->addDay()->toDateString()]))->assertUnprocessable();
        $this->patchJson('/admin/construction/milestones/'.$draft,$this->milestone($other,['lock_version'=>1]))->assertUnprocessable();
        $this->assertDatabaseHas('construction_milestones',['id'=>$draft,'project_id'=>$p]);
        $this->assertDatabaseCount('construction_updates',0);
    }

    public function test_member_sees_only_published_work_for_confirmed_bookings_and_photos_require_current_entitlement(): void
    {
        Storage::fake('local');$p=$this->project();$other=$this->project('OTHER');$this->staff();
        $this->saveMilestone($p,['title'=>'Member foundation']);$this->saveMilestone($p,['title'=>'Secret draft milestone','is_published'=>0]);
        $this->saveMilestone($other,['title'=>'Other project secret']);
        $this->post('/admin/construction/updates',$this->updateData($p,['title'=>'Published site report','images'=>[UploadedFile::fake()->image('site.webp',400,300)]]))->assertSessionHasNoErrors();
        $published=(int)DB::table('construction_updates')->max('id');$photo=DB::table('construction_images')->first();
        $this->post('/admin/construction/updates',$this->updateData($p,['title'=>'Draft report secret','is_published'=>0,'images'=>[UploadedFile::fake()->image('draft.jpg',400,300)]]))->assertSessionHasNoErrors();
        $draft=(int)DB::table('construction_updates')->max('id');$draftPhoto=(int)DB::table('construction_images')->max('id');
        $this->post('/admin/construction/updates',$this->updateData($other,['title'=>'Other project photo secret','images'=>[UploadedFile::fake()->image('other.jpg',400,300)]]))->assertSessionHasNoErrors();
        $otherUpdate=(int)DB::table('construction_updates')->max('id');$otherPhoto=(int)DB::table('construction_images')->max('id');
        [$user,$member,$booking]=$this->member($p);$this->actingAs($user);
        $this->get('/member/construction')->assertOk()->assertSee('Member foundation')->assertSee('Published site report')->assertDontSee('Secret draft milestone')->assertDontSee('Other project secret')->assertDontSee('Draft report secret');
        $this->get('/member/construction/updates/'.$published)->assertOk();
        $this->get('/member/construction/updates/'.$draft)->assertNotFound();
        $this->get('/member/construction/images/'.$draftPhoto)->assertNotFound();
        $this->get('/member/construction/images/'.$otherPhoto)->assertNotFound();
        $this->get('/member/construction/updates/'.$otherUpdate)->assertNotFound();
        $photoResponse=$this->get('/member/construction/images/'.$photo->id)->assertOk();$etag=$photoResponse->headers->get('ETag');
        $this->get('/member/construction?project='.$other)->assertForbidden();
        $this->get('/admin/construction/updates')->assertForbidden();
        DB::table('property_bookings')->where('id',$booking)->update(['status'=>'cancelled']);
        $this->get('/member/construction')->assertOk()->assertSee('Your project journey starts here')->assertDontSee('Published site report');
        $this->withHeaders(['If-None-Match'=>$etag])->get('/member/construction/images/'.$photo->id)->assertNotFound();
    }

    public function test_agreement_entitles_member_but_suspended_inactive_unlinked_and_guest_accounts_are_blocked(): void
    {
        $p=$this->project();$this->staff();$this->saveMilestone($p);
        [$user,$member,$booking,$property]=$this->member($p,'sold');
        DB::table('property_sales')->insert(['booking_id'=>$booking,'customer_profile_id'=>$member,'property_id'=>$property,'project_id'=>$p,'sale_number'=>'CON-SALE','sale_price'=>1000]);
        $this->actingAs($user)->get('/member/construction')->assertOk()->assertSee('Foundation works');
        $user->forceFill(['member_portal_status'=>'suspended'])->save();$this->actingAs($user->fresh())->get('/member/construction')->assertForbidden();
        $user->forceFill(['member_portal_status'=>'active'])->save();DB::table('member_profiles')->where('id',$member)->update(['status'=>'inactive']);
        $this->actingAs($user->fresh())->get('/member/construction')->assertForbidden();
        $this->actingAs(User::factory()->create(['member_portal_status'=>'active']))->get('/member/construction')->assertForbidden();
        $this->post('/logout');$this->get('/member/construction')->assertRedirect(route('login'));
        $this->get('/admin/construction/milestones')->assertRedirect(route('login'));
    }

    public function test_unpublishing_a_milestone_does_not_disclose_its_title_through_a_site_update(): void
    {
        $p=$this->project();$this->staff();$id=$this->saveMilestone($p,['title'=>'Sensitive stage title']);
        $this->post('/admin/construction/updates',$this->updateData($p,['milestone_id'=>$id]))->assertSessionHasNoErrors();
        $update=(int)DB::table('construction_updates')->max('id');
        $this->patch('/admin/construction/milestones/'.$id,$this->milestone($p,['title'=>'Sensitive stage title','is_published'=>0,'lock_version'=>1]))->assertSessionHasNoErrors();
        [$user]=$this->member($p);$this->actingAs($user);
        $this->get('/member/construction/updates/'.$update)->assertOk()->assertDontSee('Sensitive stage title');
    }

    public function test_module_pages_use_shared_tables_and_untrusted_text_is_escaped(): void
    {
        $p=$this->project();$this->staff();$id=$this->saveMilestone($p,['title'=>'<script>alert(1)</script>']);
        foreach (['milestones','updates'] as $kind) {
            $this->get('/admin/construction/'.$kind)->assertOk()->assertSee('data-admin-table',false);
            $this->get('/admin/construction/'.$kind.'/create')->assertOk()->assertSee('data-construction-editor',false);
            $this->getJson('/admin/construction/'.$kind.'/data?draw=1')->assertOk()->assertDontSee('<script>',false);
        }
        $this->get('/admin/construction/milestones/'.$id)->assertOk()->assertSee('&lt;script&gt;',false)->assertDontSee('<script>alert(1)</script>',false);
    }
}
