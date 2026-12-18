<?php

namespace Modules\Projects\Tests\Feature;

use Modules\AccessControl\Models\User;
use Modules\AccessControl\Services\AdminAccess;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PropertyInventoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_flat_rate_overrides_client_total_and_recalculates_on_area_edit(): void
    {
        $this->authorizeInventory();
        $project = $this->project('RATE');
        $building = DB::table('buildings')->insertGetId(['project_id'=>$project,'code'=>'RATE-A','name'=>'Rate Building']);
        $floor = DB::table('building_floors')->insertGetId(['project_id'=>$project,'building_id'=>$building,'level'=>1,'label'=>'First floor']);
        $fields = ['project_id'=>$project,'building_floor_id'=>$floor,'code'=>'RATE-101','type'=>'flat','area_sqft'=>'1450','price_per_sqft'=>'6500','asking_price'=>'1'];
        $id = $this->postJson('/admin/inventory/properties',$fields)->assertOk()->json('id');
        $this->assertDatabaseHas('properties',['id'=>$id,'asking_price'=>'9425000.00','price_per_sqft'=>'6500.00']);
        $record = $this->getJson('/admin/inventory/properties/'.$id.'/edit')->assertOk()->json();
        unset($fields['price_per_sqft']);
        $fields['area_sqft'] = '1500'; $fields['version'] = $record['version'];
        $this->patchJson('/admin/inventory/properties/'.$id,$fields)->assertOk();
        $this->assertDatabaseHas('properties',['id'=>$id,'asking_price'=>'9750000.00']);
    }

    private function authorizeInventory(?array $ids = null): void
    {
        $this->actingAs(User::factory()->create());
        Gate::before(fn () => true);
        $access = $this->mock(AdminAccess::class);
        $access->shouldReceive('projectIds')->andReturn($ids);
        $access->shouldReceive('hasGlobal')->andReturn(false);
        $access->shouldReceive('visibleProjects')->andReturnUsing(fn () => $ids === null
            ? DB::table('projects') : DB::table('projects')->whereIn('id', $ids));
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('actor_user_id');
            $table->unsignedBigInteger('project_id');
            $table->string('action');
            $table->string('subject_type');
            $table->unsignedBigInteger('subject_id');
        });
    }

    private function project(string $code): int
    {
        return DB::table('projects')->insertGetId(['name' => $code, 'code' => $code, 'slug' => strtolower($code)]);
    }

    public function test_building_floor_flat_and_land_are_saved_with_parent_integrity(): void
    {
        $this->authorizeInventory();
        $project = $this->project('ONE');
        $other = $this->project('TWO');
        $base = '/admin/inventory';
        foreach (['buildings', 'floors', 'properties', 'availability', 'history'] as $kind) {
            $this->get($base.'/'.$kind)->assertOk();
        }
        $building = $this->postJson($base.'/buildings', ['project_id' => $project, 'code' => 'A', 'name' => 'Building A'])
            ->assertOk()->json('id');
        $actions = $this->getJson($base.'/buildings/data?draw=1&start=0&length=10')->assertOk()->json('data.0.actions');
        $this->assertStringContainsString(route('admin.inventory.building-edit', ['buildings', $building]), $actions);
        $this->assertStringNotContainsString('data-action-edit', $actions);
        $floor = $this->postJson($base.'/floors', ['project_id' => $project, 'building_id' => $building, 'level' => 1, 'label' => 'First floor'])
            ->assertOk()->json('id');
        $fields = ['project_id' => $project, 'code' => 'A-101', 'type' => 'flat', 'building_floor_id' => $floor, 'area_sqft' => 1200];
        $property = $this->postJson($base.'/properties', $fields)->assertOk()->json('id');
        $actions = $this->getJson($base.'/properties/data?draw=1&start=0&length=10')->assertOk()->json('data.0.actions');
        $this->assertStringContainsString('data-action-edit', $actions);
        $this->assertStringContainsString('Edit property A-101', $actions);
        $this->assertDatabaseHas('property_status_histories', ['property_id' => $property, 'to_status' => 'available']);
        $this->postJson($base.'/properties', array_replace($fields, ['project_id' => $other]))->assertUnprocessable();
        $this->postJson($base.'/properties', array_replace($fields, ['code' => 'NO-FLOOR', 'building_floor_id' => null]))->assertUnprocessable();
        $this->postJson($base.'/properties', ['project_id' => $project, 'code' => 'PLOT-1', 'type' => 'land', 'area_sqft' => 3000])
            ->assertOk();
        $this->assertDatabaseHas('properties', ['code' => 'PLOT-1', 'building_floor_id' => null]);

        $edit = $this->getJson($base.'/buildings/'.$building.'/edit')->assertOk()->json();
        $update = ['project_id' => $project, 'code' => 'A', 'name' => 'Renamed', 'version' => $edit['version']];
        $this->patchJson($base.'/buildings/'.$building, $update)->assertOk();
        $this->patchJson($base.'/buildings/'.$building, $update)->assertConflict();
        $this->getJson($base.'/floors/data?draw=1&start=0&length=10')->assertOk()->assertJsonPath('data.0.unit_count', 1);
        $this->getJson($base.'/availability/data?draw=1&start=0&length=10')->assertOk()->assertJsonPath('recordsTotal', 2);
        $this->getJson($base.'/history/data?draw=1&start=0&length=10')->assertOk()->assertJsonPath('recordsTotal', 2);
    }

    public function test_project_scopes_restrict_read_and_write_access(): void
    {
        $allowed = $this->project('ALLOWED');
        $other = $this->project('OTHER');
        $this->authorizeInventory([$allowed]);
        $id = DB::table('buildings')->insertGetId(['project_id' => $other, 'code' => 'B', 'name' => 'Other building']);
        $this->getJson('/admin/inventory/buildings/data?draw=1&start=0&length=10')->assertOk()->assertJsonPath('recordsTotal', 0);
        $this->getJson('/admin/inventory/buildings/'.$id.'/edit')->assertNotFound();
        $this->postJson('/admin/inventory/buildings', ['project_id' => $other, 'code' => 'C', 'name' => 'Forbidden'])->assertForbidden();
    }

    public function test_create_page_saves_a_building_with_floors_and_flats(): void
    {
        $this->authorizeInventory();
        $project = $this->project('BULK');
        $this->get('/admin/inventory/buildings/create')->assertOk()->assertSee('Generate preview');
        $payload = $this->buildingPayload($project);
        $payload['floors'][0]['units'][0]['land_share_quantity'] = '1.2500';
        $this->postJson('/admin/inventory/buildings/create', $payload)->assertCreated();
        $this->assertDatabaseCount('buildings', 1);
        $this->assertDatabaseCount('building_floors', 2);
        $this->assertDatabaseCount('properties', 2);
        $this->assertDatabaseCount('property_status_histories', 2);
        $this->assertDatabaseHas('properties', ['code' => 'A-1-A', 'type' => 'flat', 'bedrooms' => 3, 'area_sqft' => 1500]);
        $this->assertDatabaseHas('properties', ['code' => 'A-1-A', 'land_share_quantity' => '1.2500']);
        $this->postJson('/admin/inventory/buildings/create', $payload)->assertUnprocessable();
        $this->assertDatabaseCount('buildings', 1);
    }

    public function test_a_conflicting_unit_rolls_back_the_entire_building(): void
    {
        $this->authorizeInventory();
        $project = $this->project('CONFLICT');
        DB::table('properties')->insert(['project_id' => $project, 'code' => 'A-2-A', 'type' => 'land', 'area_sqft' => 500]);
        $this->postJson('/admin/inventory/buildings/create', $this->buildingPayload($project))->assertUnprocessable();
        $this->assertDatabaseCount('buildings', 0);
        $this->assertDatabaseCount('building_floors', 0);
        $this->assertDatabaseCount('properties', 1);
        $this->assertDatabaseCount('property_status_histories', 0);
    }

    public function test_building_edit_preserves_ids_and_adds_new_inventory_atomically(): void
    {
        $this->authorizeInventory();
        $project = $this->project('EDIT-BULK');
        $building = $this->postJson('/admin/inventory/buildings/create', $this->buildingPayload($project))->assertCreated()->json('id');
        $page = $this->get('/admin/inventory/buildings/'.$building.'/edit-page')->assertOk();
        preg_match('/data-building-initial>(.*?)<\/script>/s', $page->getContent(), $matches);
        $initial = json_decode($matches[1], true, flags: JSON_THROW_ON_ERROR);
        foreach ($initial['floors'] as &$floor) {
            foreach ($floor['units'] as &$initialUnit) unset($initialUnit['land_share_locked']);
            unset($initialUnit);
        }
        unset($floor);
        $unit = $initial['floors'][0]['units'][0]['id'];
        $payload = [
            'project_id' => $project, 'code' => 'A', 'name' => 'Updated Building',
            'version' => $initial['version'], 'floors' => $initial['floors'],
        ];
        $url = '/admin/inventory/buildings/'.$building.'/save-building';
        $this->patchJson($url, array_replace($payload, ['floors' => []]))->assertUnprocessable();
        $this->assertDatabaseCount('properties', 2);
        $payload['floors'][0]['units'][0]['area_sqft'] = 1700;
        $payload['floors'][0]['units'][0]['land_share_quantity'] = '0.7500';
        $payload['floors'][0]['units'][] = ['code' => 'A-1-B', 'area_sqft' => 1200, 'bedrooms' => 2];
        $payload['floors'][] = ['level' => 3, 'label' => 'Third floor', 'units' => [['code' => 'A-3-A', 'area_sqft' => 1600]]];
        $this->patchJson($url, $payload)->assertOk();
        $this->assertDatabaseHas('properties', ['id' => $unit, 'area_sqft' => 1700, 'status' => 'available']);
        $this->assertDatabaseHas('properties', ['id' => $unit, 'land_share_quantity' => '0.7500']);
        $this->assertDatabaseCount('buildings', 1);
        $this->assertDatabaseCount('building_floors', 3);
        $this->assertDatabaseCount('properties', 4);
        $this->assertDatabaseCount('property_status_histories', 4);
        $this->patchJson($url, $payload)->assertConflict();
    }

    private function buildingPayload(int $project): array
    {
        return [
            'project_id' => $project, 'code' => 'A', 'name' => 'Building A',
            'floors' => array_map(fn ($level) => [
                'level' => $level, 'label' => 'Floor '.$level,
                'units' => [['code' => 'A-'.$level.'-A', 'area_sqft' => 1500, 'bedrooms' => 3, 'bathrooms' => 2, 'asking_price' => null]],
            ], [1, 2]),
        ];
    }
}
