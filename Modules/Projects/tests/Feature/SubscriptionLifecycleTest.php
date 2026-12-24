<?php

namespace Modules\Projects\Tests\Feature;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Modules\AccessControl\Models\User;
use Modules\AccessControl\Services\AdminAccess;
use Modules\Projects\Services\ProjectSubscription;
use Modules\Projects\Services\SubscriptionReport;
use Tests\TestCase;

class SubscriptionLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private function setupProject(bool $free=true): array
    {
        Schema::create('activity_logs',function (Blueprint $t) {
            $t->id();$t->unsignedBigInteger('actor_user_id');$t->unsignedBigInteger('project_id')->nullable();$t->string('action');$t->string('subject_type');$t->unsignedBigInteger('subject_id');
        });
        $this->travelTo(CarbonImmutable::parse('2027-02-10 10:00:00','Asia/Dhaka'));
        $root=User::factory()->create();
        $role=DB::table('roles')->insertGetId(['code'=>'lifecycle_root','name'=>'Platform administrator','scope'=>'global']);
        foreach(['admin.access','access.manage','projects.view','projects.manage','inventory.view','inventory.manage'] as $code) DB::table('role_permissions')->insert(['role_id'=>$role,'permission_id'=>DB::table('permissions')->where('code',$code)->value('id')]);
        DB::table('user_global_roles')->insert(['user_id'=>$root->id,'role_id'=>$role,'role_scope'=>'global']);
        $trial=DB::table('subscription_plans')->insertGetId(['name'=>'One month free','monthly_amount_minor'=>0,'duration_months'=>1,'features'=>json_encode(['Trial workspace']),'is_active'=>true]);
        $growth=DB::table('subscription_plans')->insertGetId(['name'=>'Growth','monthly_amount_minor'=>350000,'features'=>json_encode(['Member portal','Site inventory']),'is_active'=>true]);
        $pro=DB::table('subscription_plans')->insertGetId(['name'=>'Professional','monthly_amount_minor'=>500000,'features'=>json_encode(['All Growth features','Construction tracking']),'is_active'=>true]);
        $project=app(ProjectSubscription::class)->create(['name'=>'Lifecycle project','code'=>'LIFE','slug'=>'lifecycle','first_name'=>'Project','last_name'=>'Owner','email'=>'lifecycle@example.test','password'=>'LifecyclePassword123','plan_id'=>$free ? $trial : $growth,'starts_on'=>'2027-01-31','first_due_on'=>'2027-01-31'],$root);
        $this->actingAs($root);
        return [$root,$project,$growth,$pro,$trial];
    }

    private function subscription(int $project): object
    {
        return DB::table('project_subscriptions')->where('project_id',$project)->first();
    }

    private function change(int $project,int $plan,string $timing='next_cycle'): array
    {
        return ['version'=>$this->subscription($project)->version,'plan_id'=>$plan,'timing'=>$timing,'reason'=>'Requested by the project owner'];
    }

    public function test_free_trial_can_upgrade_now_with_one_full_monthly_invoice_and_audit(): void
    {
        [$root,$project,$growth]=$this->setupProject();
        $this->get(route('platform.projects.change',$project))->assertOk()->assertSee('Growth')->assertSee('Site inventory')->assertSee('2027-02-28')->assertSee('Start paid plan today');
        $data=$this->change($project,$growth,'now');
        $this->post(route('platform.projects.change.store',$project),$data)->assertRedirect(route('platform.projects.show',$project));
        $this->assertDatabaseHas('project_subscriptions',['project_id'=>$project,'plan_id'=>$growth,'monthly_amount_minor'=>350000,'starts_on'=>'2027-01-31','billing_starts_on'=>'2027-02-10','ends_on'=>null]);
        $this->assertDatabaseHas('project_subscription_invoices',['period_on'=>'2027-02-10','due_on'=>'2027-02-10','amount_minor'=>350000,'plan_name'=>'Growth']);
        app(ProjectSubscription::class)->accrue($project);
        $this->assertDatabaseCount('project_subscription_invoices',1);
        $this->assertDatabaseHas('access_activity_logs',['action'=>'subscription.plan_changed','actor_user_id'=>$root->id,'subject_id'=>$project]);
        $this->post(route('platform.projects.change.store',$project),$data)->assertSessionHasErrors('version');
        $this->getJson(route('platform.projects.history',$project))->assertOk()->assertJsonPath('recordsTotal',2)->assertSee('Growth');
    }

    public function test_trial_upgrade_preserves_free_days_and_activates_at_calendar_month_end(): void
    {
        [$root,$project,$growth]=$this->setupProject();
        $this->post(route('platform.projects.change.store',$project),$this->change($project,$growth))->assertRedirect();
        $this->assertDatabaseCount('project_subscription_invoices',0);
        $this->assertSame(0,(int)$this->subscription($project)->monthly_amount_minor);
        $admin=User::where('email','lifecycle@example.test')->firstOrFail();
        $this->actingAs($admin)->get('/admin/projects')->assertOk();
        $this->travelTo(CarbonImmutable::parse('2027-02-28 00:01','Asia/Dhaka'));
        // Access uses the agreed terms even before any platform page refreshes snapshots.
        $this->get('/admin/projects')->assertOk();
        $this->actingAs($root)->get(route('platform.projects.show',$project))->assertOk();
        $this->assertDatabaseHas('project_subscriptions',['project_id'=>$project,'plan_id'=>$growth,'billing_starts_on'=>'2027-02-28','ends_on'=>null]);
        $this->assertDatabaseHas('project_subscription_invoices',['period_on'=>'2027-02-28','amount_minor'=>350000]);
        $this->travelTo(CarbonImmutable::parse('2027-03-29','Asia/Dhaka'));
        app(ProjectSubscription::class)->accrue($project);
        $this->assertDatabaseHas('project_subscription_invoices',['period_on'=>'2027-03-28','amount_minor'=>350000]);
        $this->actingAs($admin)->get('/admin/projects')->assertOk(); // Recurring unpaid invoices do not disable access.
    }

    public function test_paid_plan_change_preserves_old_invoices_and_historical_plan_labels(): void
    {
        [$root,$project,$growth,$pro]=$this->setupProject(false);
        $service=app(ProjectSubscription::class);$service->accrue($project);
        $invoice=DB::table('project_subscription_invoices')->first();
        $this->post(route('platform.projects.paid',[$project,$invoice->id]),['payment_reference'=>'PAID-ORIGINAL'])->assertRedirect();
        $data=$this->change($project,$pro);
        $this->post(route('platform.projects.change.store',$project),$data)->assertRedirect();
        $this->assertDatabaseCount('project_subscription_invoices',1);
        $this->travelTo(CarbonImmutable::parse('2027-04-01','Asia/Dhaka'));
        $service->accrue($project);$service->accrue($project);
        $this->assertDatabaseCount('project_subscription_invoices',3);
        $this->assertDatabaseHas('project_subscription_invoices',['id'=>$invoice->id,'plan_name'=>'Growth','amount_minor'=>350000,'payment_reference'=>'PAID-ORIGINAL']);
        $this->assertDatabaseHas('project_subscription_invoices',['period_on'=>'2027-02-28','plan_name'=>'Professional','amount_minor'=>500000]);
        $this->assertDatabaseHas('project_subscription_invoices',['period_on'=>'2027-03-28','amount_minor'=>500000]);
        $report=app(SubscriptionReport::class);$filters=['from'=>'2027-01-01','to'=>'2027-04-01','status'=>'all','project_id'=>$project,'plan_id'=>$growth];
        $this->assertSame('Growth',$report->invoices($filters)->first()->plan_name);
        $this->assertSame(1,$report->invoices($filters)->count());
        $this->assertSame('Growth',$report->payments($filters)->first()->plan_name);
        $this->assertSame(350000,(int)$report->totals($filters)->charged_minor);
        unset($filters['plan_id']);$totals=$report->totals($filters);
        $this->assertSame(1350000,(int)$totals->charged_minor);
        $this->assertSame(350000,(int)$totals->collected_minor);
    }

    public function test_pending_plan_can_be_cancelled_and_replaced_without_creating_invoices(): void
    {
        [$root,$project,$growth,$pro]=$this->setupProject();
        $this->post(route('platform.projects.change.store',$project),$this->change($project,$growth))->assertRedirect();
        $this->post(route('platform.projects.change.store',$project),$this->change($project,$pro))->assertSessionHasErrors('plan_id');
        $this->get(route('platform.projects.change',$project))->assertOk()->assertSee('Cancel pending change');
        $this->delete(route('platform.projects.change.cancel',$project),['version'=>$this->subscription($project)->version])->assertRedirect();
        $this->post(route('platform.projects.change.store',$project),$this->change($project,$pro))->assertRedirect();
        $this->assertDatabaseCount('project_subscription_invoices',0);
        $this->assertSame(1,DB::table('project_subscription_terms')->whereNotNull('cancelled_at')->count());
        $this->travelTo(CarbonImmutable::parse('2027-03-01','Asia/Dhaka'));
        app(ProjectSubscription::class)->accrue($project);
        $this->assertDatabaseCount('project_subscription_invoices',1);
        $this->assertDatabaseHas('project_subscription_invoices',['plan_name'=>'Professional','amount_minor'=>500000]);
    }

    public function test_inactive_free_same_plan_and_forged_immediate_paid_changes_are_rejected(): void
    {
        [$root,$project,$growth,$pro,$trial]=$this->setupProject(false);
        $this->post(route('platform.projects.change.store',$project),$this->change($project,$trial))->assertSessionHasErrors('plan_id');
        $this->post(route('platform.projects.change.store',$project),$this->change($project,$growth))->assertSessionHasErrors('plan_id');
        $this->post(route('platform.projects.change.store',$project),$this->change($project,$pro,'now'))->assertSessionHasErrors('timing');
        DB::table('subscription_plans')->where('id',$pro)->update(['is_active'=>false]);
        $this->post(route('platform.projects.change.store',$project),$this->change($project,$pro))->assertSessionHasErrors('plan_id');
        $this->post(route('platform.projects.change.store',$project),$this->change($project,$pro)+['monthly_amount'=>'1.001'])->assertSessionHasErrors('monthly_amount');
        $this->assertDatabaseCount('project_subscription_terms',1);
    }

    public function test_expired_trial_blocks_existing_admin_session_until_paid_plan_is_activated(): void
    {
        [$root,$project,$growth]=$this->setupProject();
        $admin=User::where('email','lifecycle@example.test')->firstOrFail();
        $this->actingAs($admin)->get('/admin/projects')->assertOk();
        $this->travelTo(CarbonImmutable::parse('2027-02-28 00:01','Asia/Dhaka'));
        $this->get('/admin/projects')->assertForbidden();
        $this->getJson('/admin/inventory/buildings/data')->assertForbidden();
        $this->actingAs($root)->get(route('platform.projects.change',$project))->assertOk();
        $this->post(route('platform.projects.change.store',$project),$this->change($project,$growth,'now'))->assertRedirect();
        $this->actingAs($admin)->get('/admin/projects')->assertOk();
    }

    public function test_suspension_blocks_staff_and_members_but_root_can_restore_access(): void
    {
        [$root,$project]=$this->setupProject(false);
        $admin=User::where('email','lifecycle@example.test')->firstOrFail();
        $member=User::factory()->create();
        DB::table('member_profiles')->insert(['project_id'=>$project,'user_id'=>$member->id,'member_code'=>'LIFE-MEMBER','full_name'=>'Member One','phone'=>'01700000111','status'=>'active']);
        $version=$this->subscription($project)->version;
        $this->post(route('platform.projects.access',$project),['version'=>$version,'access'=>'suspended','reason'=>'Requested suspension'])->assertRedirect();
        $this->actingAs($admin)->get('/admin/projects')->assertForbidden();
        $this->postJson('/admin/inventory/buildings',['project_id'=>$project,'name'=>'Blocked building','code'=>'BLOCKED'])->assertForbidden();
        $this->actingAs($member)->get('/dashboard')->assertForbidden();
        $this->get('/member/receipts/1')->assertForbidden();
        $this->actingAs($root)->get(route('platform.projects.show',$project))->assertOk()->assertSee('Restore access');
        $this->post(route('platform.projects.access',$project),['version'=>$this->subscription($project)->version,'access'=>'active','reason'=>'Restored by platform'])->assertRedirect();
        $this->actingAs($admin)->get('/admin/projects')->assertOk();
    }

    public function test_project_admin_cannot_change_plans_access_or_read_platform_history(): void
    {
        [$root,$project,$growth]=$this->setupProject();
        $data=$this->change($project,$growth);
        $this->actingAs(User::where('email','lifecycle@example.test')->firstOrFail());
        $this->get(route('platform.projects.change',$project))->assertForbidden();
        $this->getJson(route('platform.projects.history',$project))->assertForbidden();
        $this->post(route('platform.projects.change.store',$project),$data)->assertForbidden();
        $this->delete(route('platform.projects.change.cancel',$project),['version'=>1])->assertForbidden();
        $this->post(route('platform.projects.access',$project),['version'=>1,'access'=>'suspended','reason'=>'Unauthorized'])->assertForbidden();
        $this->assertDatabaseCount('project_subscription_terms',1);
        $this->assertFalse((bool)$this->subscription($project)->is_suspended);
    }

    public function test_project_admin_sees_own_profile_and_cannot_create_more_projects(): void
    {
        [$root,$project]=$this->setupProject(false);
        $other=DB::table('projects')->insertGetId(['name'=>'Private second project','code'=>'PRIVATE','slug'=>'private-second','description'=>'Confidential project description']);
        DB::table('buildings')->insert(['project_id'=>$project,'code'=>'OWN','name'=>'Own building']);
        DB::table('buildings')->insert(['project_id'=>$other,'code'=>'SECRET','name'=>'Private building']);
        $admin=User::where('email','lifecycle@example.test')->firstOrFail();
        $this->actingAs($admin)->get('/admin/projects')->assertOk()->assertViewIs('projects::admin.profile')->assertViewHas('project',fn ($p)=>(int)$p->id===$project)->assertViewHas('counts',fn ($counts)=>$counts['Buildings']===1)->assertSee('My Project')->assertSee('Edit my project')->assertDontSee('Private second project')->assertDontSee('Project register')->assertDontSee('Add Project');
        $this->get('/admin/projects')->assertOk()->assertSee('<fieldset disabled',false)->assertSee('data-profile-fields',false)->assertDontSee('id="project-drawer"',false);
        $this->getJson('/admin/projects/data')->assertOk()->assertJsonPath('recordsTotal',1)->assertJsonPath('data.0.id',$project);
        $this->postJson('/admin/projects',['name'=>'New unauthorized project','code'=>'NEW','slug'=>'new-project','status'=>'draft'])->assertForbidden();
        $this->getJson('/admin/projects/'.$other.'/edit-data')->assertForbidden();
        $editor=$this->getJson(route('admin.projects.edit',$project))->assertOk()->json();
        $this->patchJson(route('admin.projects.update',$project),['name'=>'My updated project','code'=>'LIFE','slug'=>'lifecycle','status'=>'draft','description'=>'A transparent community development.','version'=>$editor['version']])->assertOk();
        $this->get('/admin/projects')->assertOk()->assertSee('My updated project')->assertSee('A transparent community development.');
        $viewer=User::factory()->create();
        $role=DB::table('roles')->insertGetId(['code'=>'profile_reader','name'=>'Profile reader','scope'=>'project']);
        foreach(['admin.access','projects.view'] as $permission)DB::table('role_permissions')->insert(['role_id'=>$role,'permission_id'=>DB::table('permissions')->where('code',$permission)->value('id')]);
        DB::table('user_project_roles')->insert(['user_id'=>$viewer->id,'project_id'=>$project,'role_id'=>$role,'role_scope'=>'project']);
        $this->actingAs($viewer)->get('/admin/projects')->assertOk()->assertSee('<fieldset disabled',false)->assertDontSee('data-profile-edit',false);
        $this->getJson(route('admin.projects.edit',$project))->assertForbidden();
        $this->patchJson(route('admin.projects.update',$project),['name'=>'Unauthorized edit'])->assertForbidden();
    }

    public function test_single_project_forms_and_filters_use_fixed_context(): void
    {
        [$root,$project]=$this->setupProject(false);
        $this->actingAs(User::where('email','lifecycle@example.test')->firstOrFail());
        $this->get('/admin/inventory/buildings/create')->assertOk()->assertSee('data-fixed-project="'.$project.'"',false);
        $this->get('/admin/inventory/floors')->assertOk()->assertSee('data-fixed-project="'.$project.'"',false);
        $this->get('/admin/bookings/create')->assertOk()->assertSee('data-fixed-project="'.$project.'"',false);
        $this->get('/admin/materials/requisitions')->assertOk()->assertDontSee('material-project-filter')->assertSee('data-fixed-project="'.$project.'"',false);
        $this->get('/admin/construction/milestones')->assertOk()->assertDontSee('All permitted projects')->assertSee('data-fixed-project="'.$project.'"',false);
        $this->get('/admin/ownership/shares')->assertOk()->assertDontSee('ownership-project')->assertDontSee('Select a project to configure');
    }

    public function test_single_project_writes_derive_project_and_reject_forged_ids(): void
    {
        [$root,$project]=$this->setupProject(false);
        $other=DB::table('projects')->insertGetId(['name'=>'Other tenant','code'=>'OTHER','slug'=>'other-tenant']);
        $otherBuilding=DB::table('buildings')->insertGetId(['project_id'=>$other,'code'=>'SECRET','name'=>'Other building']);
        $material=DB::table('materials')->insertGetId(['project_id'=>$project,'code'=>'CEMENT','name'=>'Cement','unit_code'=>'bag','is_active'=>true]);
        $this->actingAs(User::where('email','lifecycle@example.test')->firstOrFail());
        $building=$this->postJson('/admin/inventory/buildings',['code'=>'OWN','name'=>'Own building'])->assertOk()->json('id');
        $floor=$this->postJson('/admin/inventory/floors',['building_id'=>$building,'level'=>1,'label'=>'First floor'])->assertOk()->json('id');
        $this->assertDatabaseHas('building_floors',['id'=>$floor,'project_id'=>$project]);
        $editor=$this->getJson('/admin/inventory/floors/'.$floor.'/edit')->assertOk()->json();
        $this->patchJson('/admin/inventory/floors/'.$floor,['building_id'=>$building,'level'=>1,'label'=>'Updated floor','version'=>$editor['version']])->assertOk();
        $this->postJson('/admin/members',['full_name'=>'Own project member','phone'=>'01700000444','status'=>'active'])->assertSuccessful();
        $this->assertDatabaseHas('member_profiles',['full_name'=>'Own project member','project_id'=>$project]);
        $this->postJson('/admin/materials/requisitions',['requisition_number'=>'REQ-AUTO','items'=>[['material_id'=>$material,'quantity'=>'10.000']]])->assertSuccessful();
        $this->assertDatabaseHas('material_requisitions',['requisition_number'=>'REQ-AUTO','project_id'=>$project]);
        $this->postJson('/admin/construction/milestones',['title'=>'Foundation planning','stage'=>'foundation','status'=>'planned','progress'=>0,'is_published'=>0,'target_on'=>'2027-03-01'])->assertSuccessful();
        $this->assertDatabaseHas('construction_milestones',['title'=>'Foundation planning','project_id'=>$project]);
        $this->getJson('/admin/materials/requisitions/data?project='.$other)->assertForbidden();
        $this->postJson('/admin/inventory/buildings',['project_id'=>$other,'code'=>'FORGED','name'=>'Forged'])->assertForbidden();
        $this->postJson('/admin/inventory/floors',['building_id'=>$otherBuilding,'level'=>2,'label'=>'Forbidden'])->assertUnprocessable();
        $this->assertDatabaseMissing('buildings',['code'=>'FORGED']);
        $this->assertDatabaseMissing('building_floors',['building_id'=>$otherBuilding,'level'=>2]);
    }
}
