<?php

namespace Modules\DemoData\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Modules\AccessControl\Models\User;
use Modules\AccessControl\Services\AdminAccess;
use Modules\DemoData\Services\SuperAdminOnlyReset;
use Modules\Projects\Services\ProjectSubscription;
use Tests\TestCase;

class SuperAdminOnlyResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_deletes_projects_plans_users_and_all_business_rows_without_disabling_foreign_keys(): void
    {
        $actor=User::factory()->create();$plan=DB::table('subscription_plans')->insertGetId(['name'=>'Old plan','monthly_amount_minor'=>350000,'is_active'=>true]);
        $project=app(ProjectSubscription::class)->create(['name'=>'Old project','code'=>'OLD','slug'=>'old','first_name'=>'Old','last_name'=>'Admin','email'=>'old-owner@example.test','password'=>'OldTestPassword123','plan_id'=>$plan,'starts_on'=>'2026-01-01','first_due_on'=>'2026-01-01'],$actor);
        app(ProjectSubscription::class)->accrue($project);
        DB::table('contact_messages')->insert(['project_id'=>$project,'name'=>'Old inquiry','phone'=>'01700000000','created_at'=>now(),'updated_at'=>now()]);
        DB::table('project_cash_entries')->insert(['project_id'=>$project,'request_key'=>(string)\Illuminate\Support\Str::uuid(),'type'=>'expense','category'=>'steel','amount_minor'=>50000,'party'=>'Vendor','description'=>'Old expense','reference'=>'OLD-01','entry_on'=>'2026-01-01','recorded_by_user_id'=>$actor->id,'created_at'=>now(),'updated_at'=>now()]);
        $permissions=DB::table('permissions')->count();$migrations=DB::table('migrations')->count();
        $user=app(SuperAdminOnlyReset::class)->run('fresh-admin@example.test','ResetTestPassword123');
        $this->assertDatabaseCount('users',1);$this->assertDatabaseCount('roles',1);$this->assertDatabaseCount('user_global_roles',1);
        foreach(['projects','project_subscriptions','subscription_plans','project_cash_entries','contact_messages','user_project_roles','access_activity_logs','sessions','password_reset_tokens'] as $table)$this->assertDatabaseCount($table,0);
        $this->assertDatabaseCount('permissions',$permissions);$this->assertDatabaseCount('migrations',$migrations);
        $this->assertTrue(Hash::check('ResetTestPassword123',$user->password));
        $this->assertTrue(app(AdminAccess::class)->hasGlobal($user,'access.manage'));
        $this->withoutVite()->actingAs($user)->get(route('platform.dashboard'))->assertOk()->assertViewHas('projectCount',0);
        $enabled=DB::getDriverName()==='sqlite' ? DB::selectOne('PRAGMA foreign_keys')->foreign_keys : DB::selectOne('SELECT @@FOREIGN_KEY_CHECKS AS enabled')->enabled;
        $this->assertSame(1,(int)$enabled);
    }

    public function test_invalid_credentials_and_missing_execute_flag_do_not_delete_data(): void
    {
        User::factory()->create();
        $this->artisan('buildself:reset-superadmin',['--email'=>'fresh-admin@example.test'])->assertExitCode(1);
        $this->assertDatabaseCount('users',1);
        try {app(SuperAdminOnlyReset::class)->run('invalid-address','short');$this->fail('Invalid credentials must be rejected');}
        catch(\Illuminate\Validation\ValidationException){$this->assertDatabaseCount('users',1);}
    }

    public function test_default_seed_does_not_recreate_demo_users_or_business_data(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $this->assertDatabaseCount('users',0);$this->assertDatabaseCount('projects',0);
        User::factory()->create();
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $this->assertDatabaseCount('users',1);
    }

    public function test_missing_access_definitions_stop_reset_before_any_user_is_deleted(): void
    {
        $user=User::factory()->create();DB::table('permissions')->where('code','access.manage')->delete();
        try {app(SuperAdminOnlyReset::class)->run('fresh-admin@example.test','ResetTestPassword123');$this->fail('Missing administrator access must stop the reset');}
        catch(\RuntimeException){$this->assertDatabaseHas('users',['id'=>$user->id]);$this->assertDatabaseCount('users',1);}
    }
}
