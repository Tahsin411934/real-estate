<?php

namespace Modules\Sales\Tests\Feature;

use Modules\AccessControl\Models\User;
use Modules\AccessControl\Services\AdminAccess;
use Modules\Finance\Services\MemberStatement;
use Modules\Sales\Services\PropertyBooking;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AgreementTest extends TestCase
{
    use RefreshDatabase;

    private function booking(?array $scope = null): object
    {
        $user = User::factory()->create();
        $this->actingAs($user);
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
        $project = DB::table('projects')->insertGetId(['code' => 'AGREEMENT', 'name' => 'Agreement Project', 'slug' => 'agreement']);
        $member = DB::table('member_profiles')->insertGetId(['member_code' => 'MB-AGR', 'full_name' => 'Agreement Member', 'status' => 'active']);
        $property = DB::table('properties')->insertGetId(['project_id' => $project, 'code' => 'PLOT-AGR', 'type' => 'land', 'area_sqft' => 2000]);
        $id = app(PropertyBooking::class)->confirm([
            'project_id' => $project, 'member_id' => $member, 'property_id' => $property,
            'agreed_price' => '5000000.00', 'booking_date' => now('Asia/Dhaka')->toDateString(),
        ], $user->id);
        return DB::table('property_bookings')->where('id', $id)->first();
    }

    private function payload(object $booking): array
    {
        return [
            'sale_price' => '4900000.00', 'agreement_date' => now('Asia/Dhaka')->toDateString(),
            'version' => app(PropertyBooking::class)->agreementVersion($booking, DB::table('properties')->where('id', $booking->property_id)->first()),
        ];
    }

    public function test_agreement_creation_updates_stock_and_member_totals_once(): void
    {
        $booking = $this->booking();
        $url = '/admin/agreements/from-booking/'.$booking->id;
        $this->get('/admin/bookings/'.$booking->id)->assertOk()->assertSee('Create Agreement');
        $this->get($url)->assertOk()->assertSee('Review booking');
        $payload = $this->payload($booking);
        $id = $this->postJson($url, $payload)->assertCreated()->json('id');
        $this->assertDatabaseHas('property_sales', ['id' => $id, 'sale_price' => '4900000.00']);
        $this->assertDatabaseHas('properties', ['id' => $booking->property_id, 'status' => 'sold']);
        $this->assertDatabaseHas('property_bookings', ['id' => $booking->id, 'status' => 'sold']);
        $this->assertEquals(4900000, app(MemberStatement::class)->forMember($booking->customer_profile_id)['summary']->total);
        $this->get('/admin/agreements/'.$id)->assertOk()->assertSee('Agreement details');
        $this->get('/admin/agreements')->assertOk();
        $this->getJson('/admin/agreements/data?draw=1&start=0&length=10')->assertOk()->assertJsonPath('recordsTotal', 1);
        $this->postJson($url, $payload)->assertConflict();
        $this->postJson('/admin/bookings/'.$booking->id.'/cancel', ['reason' => 'Invalid sold cancellation'])->assertUnprocessable();
        $this->assertDatabaseCount('property_sales', 1);
        $this->assertDatabaseCount('property_status_histories', 2);
    }

    public function test_stale_form_and_invalid_dates_leave_the_booking_unchanged(): void
    {
        $booking = $this->booking();
        $url = '/admin/agreements/from-booking/'.$booking->id;
        $payload = $this->payload($booking);
        $this->postJson($url, array_replace($payload, ['agreement_date' => now('Asia/Dhaka')->addDay()->toDateString()]))->assertUnprocessable();
        DB::table('properties')->where('id', $booking->property_id)->update(['code' => 'CHANGED-CODE']);
        $this->postJson($url, $payload)->assertConflict();
        $this->assertDatabaseCount('property_sales', 0);
        $this->assertDatabaseHas('properties', ['id' => $booking->property_id, 'status' => 'booked']);
    }

    public function test_project_access_is_required_for_agreement_reads_and_writes(): void
    {
        $booking = $this->booking([]);
        $url = '/admin/agreements/from-booking/'.$booking->id;
        $this->get($url)->assertNotFound();
        $this->postJson($url, $this->payload($booking))->assertNotFound();
        $this->getJson('/admin/agreements/data?draw=1&start=0&length=10')->assertOk()->assertJsonPath('recordsTotal', 0);
    }
}
