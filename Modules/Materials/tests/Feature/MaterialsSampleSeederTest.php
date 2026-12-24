<?php

namespace Modules\Materials\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\AccessControl\Models\User;
use Modules\Materials\Database\Seeders\MaterialsSampleSeeder;
use Modules\Materials\Services\MaterialInventory;
use Tests\TestCase;

class MaterialsSampleSeederTest extends TestCase
{
    use RefreshDatabase;

    private function administrator(): User
    {
        $user = User::factory()->create()->refresh();
        $role = DB::table('roles')->insertGetId(['code' => 'sample-admin', 'name' => 'Sample administrator', 'scope' => 'global']);
        foreach (['admin.access','access.manage','projects.view','materials.view','materials.catalog','materials.request','materials.approve','materials.receive','materials.issue'] as $permission) {
            DB::table('role_permissions')->insert(['role_id' => $role, 'permission_id' => DB::table('permissions')->where('code', $permission)->value('id')]);
        }
        DB::table('user_global_roles')->insert(['user_id' => $user->id, 'role_id' => $role, 'role_scope' => 'global']);
        return $user;
    }

    private function project(string $code): int
    {
        return DB::table('projects')->insertGetId(['code' => $code, 'name' => $code.' Project', 'slug' => strtolower($code), 'status' => 'active', 'published_at' => now()]);
    }

    public function test_sample_seed_covers_all_states_preserves_existing_data_and_is_repeatable(): void
    {
        $actor = $this->administrator(); $a = $this->project('ONE'); $b = $this->project('TWO');
        $existing = DB::table('materials')->insertGetId(['project_id'=>$a,'code' => 'REAL-CEM', 'name' => 'Existing cement', 'unit_code' => 'bag']);
        app(MaterialInventory::class)->receive(['project_id' => $a, 'material_id' => $existing, 'quantity' => '17.250', 'movement_number' => 'EXISTING-RCV'], $actor);
        $projectSnapshot = json_encode(DB::table('projects')->orderBy('id')->get());
        $seed = app(MaterialsSampleSeeder::class);
        $summary = $seed->seedFor($actor, [$a, $b]);
        $this->assertSame(['materials' => 16, 'receipts' => 16, 'requisitions' => 12, 'issues' => 8], $summary);
        foreach (['draft','submitted','approved','rejected','partially_issued','issued'] as $status) $this->assertSame(2, DB::table('material_requisitions')->where('status', $status)->count());
        $this->assertDatabaseCount('material_requisition_items', 24);
        $this->assertDatabaseCount('material_stock_movements', 25);
        $this->assertSame($projectSnapshot, json_encode(DB::table('projects')->orderBy('id')->get()));
        $this->assertEquals('17.250', DB::table('project_material_stocks')->where('project_id', $a)->where('material_id', $existing)->value('on_hand_qty'));
        foreach (DB::table('project_material_stocks')->get() as $stock) {
            $received = 0; $issued = 0;
            foreach (DB::table('material_stock_movements')->where('project_id', $stock->project_id)->where('material_id', $stock->material_id)->get() as $movement) {
                if ($movement->type === 'receipt') $received += MaterialInventory::units($movement->quantity);
                else $issued += MaterialInventory::units($movement->quantity);
            }
            $this->assertSame($received - $issued, MaterialInventory::units($stock->on_hand_qty));
        }
        $snapshot = [];
        foreach (['materials','project_material_stocks','material_requisitions','material_requisition_items','material_stock_movements'] as $table) $snapshot[$table] = json_encode(DB::table($table)->get());
        $this->assertSame(['materials' => 0, 'receipts' => 0, 'requisitions' => 0, 'issues' => 0], $seed->seedFor($actor, [$a, $b]));
        foreach ($snapshot as $table => $rows) $this->assertSame($rows, json_encode(DB::table($table)->get()));
    }

    public function test_default_seeder_uses_two_active_published_projects_and_leaves_unrelated_projects_empty(): void
    {
        $this->administrator(); $a = $this->project('ONE'); $b = $this->project('TWO'); $c = $this->project('THREE');
        $this->seed(MaterialsSampleSeeder::class);
        $this->assertSame([$a, $b], DB::table('project_material_stocks')->distinct()->orderBy('project_id')->pluck('project_id')->all());
        $this->assertDatabaseMissing('material_requisitions', ['project_id' => $c]);
    }

    public function test_changed_sample_catalog_is_not_overwritten_and_partial_inserts_roll_back(): void
    {
        $actor = $this->administrator(); $project = $this->project('ONE');
        DB::table('materials')->insert(['project_id'=>$project,'code' => 'SAMPLE-STEEL-60', 'name' => 'Reviewed steel entry', 'unit_code' => 'kg']);
        try {
            app(MaterialsSampleSeeder::class)->seedFor($actor, [$project]);
            $this->fail('Changed sample entries must require review.');
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $this->assertArrayHasKey('materials', $exception->errors());
        }
        $this->assertDatabaseCount('materials', 1);
        $this->assertDatabaseHas('materials', ['name' => 'Reviewed steel entry']);
        $this->assertDatabaseCount('material_stock_movements', 0);
    }
}
