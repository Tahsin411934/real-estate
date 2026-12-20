<?php

namespace Modules\Ownership\Tests\Feature;

use Modules\AccessControl\Models\User;
use Modules\AccessControl\Services\AdminAccess;
use Modules\Finance\Services\MemberStatement;
use Modules\Sales\Services\PropertyBooking;
use Modules\Ownership\Services\PropertyOwnership;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PropertyOwnershipTest extends TestCase
{
    use RefreshDatabase;

    private function setupOwnership(?array $scope = null, bool $manage = true): object
    {
        $actor = User::factory()->create();
        $this->actingAs($actor);
        Gate::before(fn () => true);
        $access = $this->mock(AdminAccess::class);
        $access->shouldReceive('projectIds')->andReturnUsing(fn ($user, $permission) => $permission === 'ownership.manage' && !$manage ? [] : $scope);
        $access->shouldReceive('hasGlobal')->andReturn(false);
        $access->shouldReceive('visibleProjects')->andReturnUsing(fn () => DB::table('projects'));
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('actor_user_id'); $table->unsignedBigInteger('project_id');
            $table->string('action'); $table->string('subject_type'); $table->unsignedBigInteger('subject_id'); $table->json('metadata')->nullable();
        });
        $project = DB::table('projects')->insertGetId(['code' => 'OWN', 'name' => 'Ownership Project', 'slug' => 'own', 'total_land_shares' => '2.5000']);
        return $this->sale($project, $actor->id);
    }

    private function sale(int $project, int $actor, string $type = 'flat'): object
    {
        $suffix = bin2hex(random_bytes(4));
        $member = DB::table('member_profiles')->insertGetId(['member_code' => 'OWN-'.$suffix, 'full_name' => 'Member '.$suffix, 'status' => 'active']);
        $floor = null;
        if ($type === 'flat') {
            $building = DB::table('buildings')->insertGetId(['project_id' => $project, 'code' => $suffix, 'name' => 'Building '.$suffix]);
            $floor = DB::table('building_floors')->insertGetId(['project_id' => $project, 'building_id' => $building, 'level' => 1, 'label' => 'First']);
        }
        $property = DB::table('properties')->insertGetId(['project_id' => $project, 'type' => $type, 'building_floor_id' => $floor,
            'code' => 'OWN-'.$suffix, 'area_sqft' => 1000, 'land_share_quantity' => '1.2500']);
        $workflow = app(PropertyBooking::class);
        $bookingId = $workflow->confirm(['project_id' => $project, 'member_id' => $member, 'property_id' => $property,
            'agreed_price' => '100.00', 'booking_date' => '2026-01-01'], $actor);
        $booking = DB::table('property_bookings')->where('id', $bookingId)->first();
        $id = $workflow->convertToSale($bookingId, $project, ['sale_price' => '100.00', 'agreement_date' => '2026-01-01',
            'version' => $workflow->agreementVersion($booking, DB::table('properties')->where('id', $property)->first())], $actor);
        return DB::table('property_sales')->where('id', $id)->first();
    }

    private function allocation(object $sale, string $quantity = '1.2500'): array
    {
        return ['version' => app(PropertyOwnership::class)->version(null), 'quantity' => $quantity, 'allocated_on' => '2026-01-02'];
    }

    public function test_share_allocation_uses_agreement_member_capacity_and_optimistic_version(): void
    {
        $sale = $this->setupOwnership();
        $url = '/admin/ownership/shares/'.$sale->id;
        $edit = $this->getJson($url.'/edit')->assertOk();
        $this->assertEquals(1.25, $edit->json('sale.land_share_quantity'));
        $data = $this->allocation($sale);
        $this->postJson($url, $data)->assertOk();
        $this->postJson($url, $data)->assertConflict();
        $this->assertDatabaseCount('land_share_allocations', 1);
        $record = DB::table('land_share_allocations')->first();
        $data['version'] = app(PropertyOwnership::class)->version($record);
        $this->postJson($url, $data + ['deed_number' => 'D-100', 'registered_on' => '2026-01-03',
            'registration_office' => 'Dhaka'])->assertOk();
        $this->assertDatabaseHas('land_share_allocations', ['sale_id' => $sale->id, 'deed_number' => 'D-100']);
        $this->assertCount(1, app(MemberStatement::class)->forMember($sale->customer_profile_id)['shares']);
        $this->assertCount(0, app(MemberStatement::class)->forMember(99999)['shares']);
        $this->get('/admin/ownership/shares?project='.$sale->project_id)->assertOk()->assertSee('Remaining shares');
        $this->getJson('/admin/ownership/shares/data?draw=1')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_capacity_registration_validation_and_exact_fractional_shares(): void
    {
        $sale = $this->setupOwnership();
        $url = '/admin/ownership/shares/'.$sale->id;
        $this->postJson($url, $this->allocation($sale, '2.5001'))->assertUnprocessable();
        $this->postJson($url, $this->allocation($sale) + ['deed_number' => 'Missing dates'])->assertUnprocessable();
        $data = $this->allocation($sale);
        $data['allocated_on'] = '2025-12-31';
        $this->postJson($url, $data)->assertUnprocessable();
        $this->assertDatabaseCount('land_share_allocations', 0);
        $this->postJson($url, $this->allocation($sale, '2.0001'))->assertOk();
        $second = $this->sale($sale->project_id, auth()->id());
        $this->postJson('/admin/ownership/shares/'.$second->id, $this->allocation($second, '0.5000'))->assertUnprocessable();
        $this->postJson('/admin/ownership/shares/'.$second->id, $this->allocation($second, '0.4999'))->assertOk();
        $this->assertEquals('2.5', app(PropertyOwnership::class)->projectAllocated($sale->project_id));
        $capacity = '/admin/ownership/shares/capacity/'.$sale->project_id;
        $version = hash('sha256', (string) DB::table('projects')->where('id', $sale->project_id)->value('total_land_shares'));
        $this->postJson($capacity, ['total_land_shares' => '2', 'version' => $version])->assertUnprocessable();
        $this->postJson($capacity, ['total_land_shares' => '3', 'version' => $version])->assertOk();
        $this->postJson($capacity, ['total_land_shares' => '4', 'version' => $version])->assertConflict();
    }

    public function test_flat_allotment_is_unique_and_rejects_land(): void
    {
        $sale = $this->setupOwnership();
        $url = '/admin/ownership/allotments/'.$sale->id;
        $automatic = DB::table('unit_allotments')->where('sale_id', $sale->id)->first();
        $this->assertNotNull($automatic);
        $this->assertEquals('2026-01-01', $automatic->allotted_on);
        $this->assertEquals($automatic->id, app(\Modules\Ownership\Services\UnitAllotment::class)->ensure($sale, 'flat'));
        $data = ['version' => app(PropertyOwnership::class)->version($automatic), 'allotted_on' => '2026-01-01', 'notes' => 'Allocated to agreement member'];
        $this->postJson($url, $data)->assertOk();
        $this->postJson($url, $data)->assertConflict();
        $record = DB::table('unit_allotments')->first();
        $data['version'] = app(PropertyOwnership::class)->version($record);
        $data['notes'] = 'Updated notes';
        $this->postJson($url, $data)->assertOk();
        $this->assertDatabaseHas('unit_allotments', ['id' => $record->id, 'allotment_number' => $record->allotment_number, 'notes' => 'Updated notes']);
        $this->assertCount(1, app(MemberStatement::class)->forMember($sale->customer_profile_id)['allotments']);
        $land = $this->sale($sale->project_id, auth()->id(), 'land');
        $this->postJson('/admin/ownership/allotments/'.$land->id, ['version' => app(PropertyOwnership::class)->version(null),
            'allotted_on' => '2026-01-02'])->assertUnprocessable();
        $this->assertDatabaseCount('unit_allotments', 1);
        $this->get('/admin/ownership/allotments')->assertOk()->assertSee('data-admin-table',false)->assertSee('data-export-buttons',false)->assertSee('data-initial-table="ownership-table"',false)->assertSee('id="ownership-drawer"',false);
        $actions=$this->getJson('/admin/ownership/allotments/data')->assertOk()->json('data.0.actions');
        $this->assertStringContainsString('data-action-edit=',$actions);
        $this->assertStringContainsString('aria-controls="ownership-drawer"',$actions);
        $this->assertStringNotContainsString('data-ownership-edit=',$actions);
        $data['version'] = app(PropertyOwnership::class)->version(DB::table('unit_allotments')->where('sale_id', $sale->id)->first());
        $data['allotted_on'] = '2026-01-03';
        $this->postJson($url, $data)->assertUnprocessable();
    }

    public function test_backfill_repairs_missing_allotments_and_preserves_existing_records(): void
    {
        $sale = $this->setupOwnership();
        DB::table('unit_allotments')->where('sale_id', $sale->id)->delete();
        $second = $this->sale($sale->project_id, auth()->id());
        $existing = DB::table('unit_allotments')->where('sale_id', $second->id)->first();
        DB::table('unit_allotments')->where('id', $existing->id)->update(['notes' => 'Preserve manual history']);
        $migration = require module_path('Ownership', 'database/migrations/2026_12_14_240000_backfill_agreement_allotments.php');
        $migration->up();
        $migration->up();
        $this->assertDatabaseCount('unit_allotments', 2);
        $this->assertDatabaseHas('unit_allotments', ['sale_id' => $sale->id, 'allotted_on' => '2026-01-01']);
        $this->assertDatabaseHas('unit_allotments', ['id' => $existing->id, 'allotment_number' => $existing->allotment_number,
            'allotted_on' => $existing->allotted_on, 'notes' => 'Preserve manual history']);
    }

    public function test_allotment_failure_rolls_back_agreement_and_stock_together(): void
    {
        $sale = $this->setupOwnership();
        $booking = DB::table('property_bookings')->where('id', $sale->booking_id)->first();
        DB::table('unit_allotments')->where('sale_id', $sale->id)->delete();
        DB::table('property_sales')->where('id', $sale->id)->delete();
        DB::table('properties')->where('id', $sale->property_id)->update(['status' => 'booked']);
        DB::table('property_bookings')->where('id', $booking->id)->update(['status' => 'confirmed']);
        $booking = DB::table('property_bookings')->where('id', $booking->id)->first();
        $property = DB::table('properties')->where('id', $sale->property_id)->first();
        DB::statement("CREATE TRIGGER reject_test_allotment BEFORE INSERT ON unit_allotments BEGIN SELECT RAISE(ABORT, 'Test allotment failure'); END");
        try {
            app(PropertyBooking::class)->convertToSale($booking->id, $sale->project_id, [
                'version' => app(PropertyBooking::class)->agreementVersion($booking, $property),
                'sale_price' => '100.00', 'agreement_date' => '2026-01-01',
            ], auth()->id());
            $this->fail('Expected the allotment insertion to fail.');
        } catch (\Illuminate\Database\QueryException $exception) {
            $this->assertStringContainsString('Test allotment failure', $exception->getMessage());
        } finally {
            DB::statement('DROP TRIGGER reject_test_allotment');
        }
        $this->assertDatabaseCount('property_sales', 0);
        $this->assertDatabaseCount('unit_allotments', 0);
        $this->assertDatabaseHas('properties', ['id' => $property->id, 'status' => 'booked']);
        $this->assertDatabaseHas('property_bookings', ['id' => $booking->id, 'status' => 'confirmed']);
    }

    public function test_project_scope_protects_reads_and_writes(): void
    {
        $sale = $this->setupOwnership([]);
        $this->getJson('/admin/ownership/shares/'.$sale->id.'/edit')->assertNotFound();
        $this->postJson('/admin/ownership/shares/'.$sale->id, $this->allocation($sale))->assertNotFound();
        $this->getJson('/admin/ownership/shares/data?draw=1')->assertOk()->assertJsonCount(0, 'data');
        $this->postJson('/admin/ownership/shares/capacity/'.$sale->project_id, [])->assertNotFound();
    }

    public function test_view_only_permission_cannot_allocate_or_change_capacity(): void
    {
        $sale = $this->setupOwnership(null, false);
        $this->get('/admin/ownership/shares')->assertOk();
        $this->getJson('/admin/ownership/shares/'.$sale->id.'/edit')->assertForbidden();
        $this->postJson('/admin/ownership/shares/'.$sale->id, $this->allocation($sale))->assertForbidden();
        $this->postJson('/admin/ownership/shares/capacity/'.$sale->project_id, [])->assertForbidden();
    }

    public function test_allocated_flat_share_configuration_is_locked_during_building_edit(): void
    {
        $sale = $this->setupOwnership();
        $this->postJson('/admin/ownership/shares/'.$sale->id, $this->allocation($sale))->assertOk();
        $property = DB::table('properties')->where('id', $sale->property_id)->first();
        $floor = DB::table('building_floors')->where('id', $property->building_floor_id)->first();
        $page = $this->get('/admin/inventory/buildings/'.$floor->building_id.'/edit-page')->assertOk();
        preg_match('/data-building-initial>(.*?)<\/script>/s', $page->getContent(), $matches);
        $initial = json_decode($matches[1], true, flags: JSON_THROW_ON_ERROR);
        $this->assertTrue($initial['floors'][0]['units'][0]['land_share_locked']);
        unset($initial['floors'][0]['units'][0]['land_share_locked']);
        $payload = ['project_id' => $sale->project_id, 'code' => $initial['building']['code'], 'name' => $initial['building']['name'],
            'version' => $initial['version'], 'floors' => $initial['floors']];
        $payload['floors'][0]['units'][0]['land_share_quantity'] = '2.0000';
        $url = '/admin/inventory/buildings/'.$floor->building_id.'/save-building';
        $this->patchJson($url, $payload)->assertUnprocessable();
        $payload['floors'][0]['units'][0]['land_share_quantity'] = '1.2500';
        $payload['name'] = 'Allowed building metadata change';
        $this->patchJson($url, $payload)->assertOk();
        $this->assertDatabaseHas('properties', ['id' => $property->id, 'land_share_quantity' => '1.2500']);
    }
}
