<?php

namespace Modules\Sales\Tests\Feature;

use Modules\AccessControl\Models\User;
use Modules\AccessControl\Services\AdminAccess;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PropertyBookingTest extends TestCase
{
    use RefreshDatabase;

    private function office(?array $scope = null): array
    {
        $this->actingAs(User::factory()->create());
        Gate::before(fn () => true);
        $access = $this->mock(AdminAccess::class);
        $access->shouldReceive('projectIds')->andReturn($scope);
        $access->shouldReceive('hasGlobal')->andReturn(false);
        $access->shouldReceive('visibleProjects')->andReturnUsing(fn () => DB::table('projects'));
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('actor_user_id');
            $table->unsignedBigInteger('project_id');
            $table->string('action');
            $table->string('subject_type');
            $table->unsignedBigInteger('subject_id');
        });
        $project = DB::table('projects')->insertGetId(['name' => 'Booking project', 'code' => 'BOOK', 'slug' => 'book']);
        $member = DB::table('member_profiles')->insertGetId(['member_code' => 'MB-BOOK', 'full_name' => 'Booking Member', 'status' => 'active']);
        $property = DB::table('properties')->insertGetId(['project_id' => $project, 'type' => 'land', 'code' => 'PLOT-01', 'area_sqft' => 2000, 'asking_price' => 2500000]);
        return ['project_id' => $project, 'member_id' => $member, 'property_id' => $property,
            'agreed_price' => '2400000.00', 'booking_date' => now('Asia/Dhaka')->toDateString()];
    }

    public function test_confirm_cancel_history_and_rebooking_are_consistent(): void
    {
        $data = $this->office();
        $this->get('/admin/bookings')->assertOk();
        $this->get('/admin/bookings/create')->assertOk()->assertSee('Property plan')->assertDontSee('booking-create-drawer');
        $this->getJson('/admin/bookings/options?project_id='.$data['project_id'])->assertOk()->assertJsonCount(1, 'properties');
        $booking = $this->postJson('/admin/bookings', $data)->assertCreated()->json('id');
        $summary = app(\Modules\Finance\Services\MemberStatement::class)->forMember($data['member_id'])['summary'];
        $this->assertEquals('2400000.00', $summary->total);
        $this->assertEquals('2400000.00', $summary->balance);
        $this->assertDatabaseHas('properties', ['id' => $data['property_id'], 'status' => 'booked']);
        $this->postJson('/admin/bookings', $data)->assertUnprocessable();
        $this->assertDatabaseCount('property_bookings', 1);
        $this->get('/admin/bookings/'.$booking)->assertOk()->assertSee('Booking history')->assertSee('Booking Member');
        $this->getJson('/admin/bookings/data?draw=1&start=0&length=10')->assertOk()->assertJsonPath('data.0.member_name', 'Booking Member');
        $this->postJson('/admin/bookings/'.$booking.'/cancel', ['reason' => ''])->assertUnprocessable();
        $this->assertDatabaseHas('properties', ['id' => $data['property_id'], 'status' => 'booked']);
        $this->postJson('/admin/bookings/'.$booking.'/cancel', ['reason' => 'Member changed plans'])->assertOk();
        $this->assertEquals(0, app(\Modules\Finance\Services\MemberStatement::class)->forMember($data['member_id'])['summary']->total);
        $this->assertDatabaseHas('properties', ['id' => $data['property_id'], 'status' => 'available']);
        $this->assertDatabaseHas('property_bookings', ['id' => $booking, 'status' => 'cancelled', 'cancellation_reason' => 'Member changed plans']);
        $this->get('/admin/bookings/cancellations')->assertOk();
        $new = $this->postJson('/admin/bookings', $data)->assertCreated()->json('id');
        $this->postJson('/admin/bookings/'.$booking.'/cancel', ['reason' => 'Repeat request'])->assertOk();
        $this->assertDatabaseHas('properties', ['id' => $data['property_id'], 'status' => 'booked']);
        $this->assertDatabaseHas('property_bookings', ['id' => $new, 'status' => 'confirmed']);
        $this->assertDatabaseCount('property_status_histories', 3);
        $this->assertDatabaseCount('activity_logs', 3);
    }

    public function test_scope_inactive_members_and_cross_project_properties_are_rejected(): void
    {
        $data = $this->office([]);
        $this->getJson('/admin/bookings/options?project_id='.$data['project_id'])->assertForbidden();
        $this->postJson('/admin/bookings', $data)->assertForbidden();
        $this->getJson('/admin/bookings/data?draw=1&start=0&length=10')->assertOk()->assertJsonPath('recordsTotal', 0);
        $this->assertDatabaseCount('property_bookings', 0);
    }

    public function test_invalid_member_and_project_do_not_change_stock(): void
    {
        $data = $this->office();
        DB::table('member_profiles')->where('id', $data['member_id'])->update(['status' => 'inactive']);
        $this->postJson('/admin/bookings', $data)->assertUnprocessable()->assertJsonValidationErrors('member_id');
        DB::table('member_profiles')->where('id', $data['member_id'])->update(['status' => 'active']);
        $other = DB::table('projects')->insertGetId(['name' => 'Other', 'code' => 'OTHER', 'slug' => 'other']);
        $this->postJson('/admin/bookings', array_replace($data, ['project_id' => $other]))->assertUnprocessable();
        $this->assertDatabaseHas('properties', ['id' => $data['property_id'], 'status' => 'available']);
        $this->assertDatabaseCount('property_bookings', 0);
    }

    public function test_building_plan_shows_all_stock_and_booking_members_with_project_isolation(): void
    {
        $data = $this->office();
        $building = DB::table('buildings')->insertGetId(['project_id' => $data['project_id'], 'code' => 'A', 'name' => 'Building A']);
        $floor = DB::table('building_floors')->insertGetId(['project_id' => $data['project_id'], 'building_id' => $building, 'level' => 1, 'label' => 'First floor']);
        foreach (['A-101', 'A-102'] as $code) {
            $id = DB::table('properties')->insertGetId([
                'project_id' => $data['project_id'], 'building_floor_id' => $floor,
                'type' => 'flat', 'code' => $code, 'area_sqft' => 1500, 'bedrooms' => 3,
            ]);
            if ($code === 'A-101') $booked = $id;
        }
        $this->postJson('/admin/bookings', array_replace($data, ['property_id' => $booked]))->assertCreated();
        $response = $this->getJson('/admin/bookings/layout?project_id='.$data['project_id'].'&building_id='.$building)->assertOk();
        $response->assertJsonCount(1, 'floors')->assertJsonCount(2, 'properties')
            ->assertJsonPath('properties.0.status', 'booked')
            ->assertJsonPath('properties.0.member_name', 'Booking Member')
            ->assertJsonPath('properties.1.status', 'available');
        $this->getJson('/admin/bookings/layout?project_id='.$data['project_id'])->assertOk()->assertJsonCount(1, 'properties');
        $other = DB::table('projects')->insertGetId(['name' => 'Other', 'code' => 'MAP-OTHER', 'slug' => 'map-other']);
        $this->getJson('/admin/bookings/layout?project_id='.$other.'&building_id='.$building)->assertNotFound();
    }

    public function test_conversion_uses_sale_price_without_counting_the_booking_twice(): void
    {
        $data = $this->office();
        $booking = $this->postJson('/admin/bookings', $data)->assertCreated()->json('id');
        DB::table('property_sales')->insert([
            'booking_id' => $booking, 'project_id' => $data['project_id'], 'property_id' => $data['property_id'],
            'customer_profile_id' => $data['member_id'], 'sale_price' => '2300000.00', 'sale_number' => 'TEST-SALE',
        ]);
        $summary = app(\Modules\Finance\Services\MemberStatement::class)->forMember($data['member_id'])['summary'];
        $this->assertEquals('2300000.00', $summary->total);
        $this->assertEquals('2300000.00', $summary->balance);
        $this->assertEquals(0, $summary->paid);
    }
}
