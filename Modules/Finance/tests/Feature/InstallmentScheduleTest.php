<?php

namespace Modules\Finance\Tests\Feature;

use Modules\AccessControl\Models\User;
use Modules\AccessControl\Services\AdminAccess;
use Modules\Finance\Services\InstallmentSchedule;
use Modules\Sales\Services\PropertyBooking;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class InstallmentScheduleTest extends TestCase
{
    use RefreshDatabase;

    private function agreement(?array $scope = null): object
    {
        $actor = User::factory()->create();
        $this->actingAs($actor);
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
            $table->json('metadata')->nullable();
        });
        $project = DB::table('projects')->insertGetId(['code' => 'SCHEDULE', 'name' => 'Schedule Project', 'slug' => 'schedule']);
        $member = DB::table('member_profiles')->insertGetId(['member_code' => 'MB-SCHEDULE', 'full_name' => 'Schedule Member', 'status' => 'active']);
        $property = DB::table('properties')->insertGetId(['project_id' => $project, 'code' => 'PLOT-SCHEDULE', 'type' => 'land', 'area_sqft' => 1000]);
        $workflow = app(PropertyBooking::class);
        $id = $workflow->confirm(['project_id' => $project, 'member_id' => $member, 'property_id' => $property,
            'agreed_price' => '100.00', 'booking_date' => '2026-01-01'], $actor->id);
        $booking = DB::table('property_bookings')->where('id', $id)->first();
        $sale = $workflow->convertToSale($id, $project, [
            'sale_price' => '100.00', 'agreement_date' => '2026-01-01',
            'version' => $workflow->agreementVersion($booking, DB::table('properties')->where('id', $property)->first()),
        ], $actor->id);
        return DB::table('property_sales')->where('id', $sale)->first();
    }

    private function version(object $sale): string
    {
        return app(InstallmentSchedule::class)->version($sale, app(InstallmentSchedule::class)->rows($sale->id));
    }

    public function test_preview_rounding_month_end_save_and_duplicate_protection(): void
    {
        $sale = $this->agreement();
        $url = '/admin/installments/'.$sale->id;
        $this->get($url)->assertOk()->assertSee('Generate schedule');
        $rows = $this->postJson($url.'/preview', [
            'down_payment' => '0', 'count' => 3, 'first_due_date' => '2026-01-31', 'interval_months' => 1,
        ])->assertOk()->json('installments');
        $this->assertSame(['33.33', '33.33', '33.34'], array_column($rows, 'amount'));
        $this->assertSame(['2026-01-31', '2026-02-28', '2026-03-31'], array_column($rows, 'due_date'));
        $payload = ['version' => $this->version($sale), 'installments' => $rows];
        $wrong = $payload;
        $wrong['installments'][0]['amount'] = '30.00';
        $this->postJson($url, $wrong)->assertUnprocessable();
        $this->assertDatabaseCount('sale_installments', 0);
        $this->postJson($url, $payload)->assertOk();
        $this->assertDatabaseCount('sale_installments', 3);
        $this->postJson($url, $payload)->assertConflict();
        $ids = DB::table('sale_installments')->orderBy('installment_number')->pluck('id')->all();
        $payload['version'] = $this->version($sale);
        $payload['installments'][0]['due_date'] = '2026-02-01';
        $this->postJson($url, $payload)->assertOk();
        $this->assertSame($ids, DB::table('sale_installments')->orderBy('installment_number')->pluck('id')->all());
        $this->getJson('/admin/installments/data?draw=1&start=0&length=10')->assertOk()->assertJsonPath('data.0.installment_count', 3);
    }

    public function test_full_down_payment_and_payment_history_lock(): void
    {
        $sale = $this->agreement();
        $url = '/admin/installments/'.$sale->id;
        $rows = $this->postJson($url.'/preview', ['down_payment' => '100.00', 'down_payment_date' => '2026-01-01'])
            ->assertOk()->json('installments');
        $this->assertSame([['due_date' => '2026-01-01', 'amount' => '100.00']], $rows);
        $this->postJson($url, ['version' => $this->version($sale), 'installments' => $rows])->assertOk();
        DB::table('sale_installments')->where('sale_id', $sale->id)->update(['paid_amount' => '1.00']);
        $this->postJson($url, ['version' => $this->version($sale), 'installments' => $rows])->assertConflict();
        $this->get($url)->assertOk()->assertSee('This schedule is read-only.');
        $this->postJson($url.'/preview', ['down_payment' => '100.00', 'down_payment_date' => '2026-01-01'])->assertConflict();
    }

    public function test_project_scope_blocks_schedule_reads_and_writes(): void
    {
        $sale = $this->agreement([]);
        $this->get('/admin/installments/'.$sale->id)->assertNotFound();
        $this->postJson('/admin/installments/'.$sale->id, [])->assertNotFound();
        $this->getJson('/admin/installments/data?draw=1&start=0&length=10')->assertOk()->assertJsonPath('recordsTotal', 0);
    }
}
