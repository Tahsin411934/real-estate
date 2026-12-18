<?php

namespace Modules\Finance\Tests\Feature;

use Modules\AccessControl\Models\User;
use Modules\AccessControl\Services\AdminAccess;
use Modules\Finance\Services\InstallmentSchedule;
use Modules\Finance\Services\MemberLedger;
use Modules\Finance\Services\PaymentLedger;
use Modules\Sales\Services\PropertyBooking;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class MemberLedgerTest extends TestCase
{
    use RefreshDatabase;

    private function ledger(?array $scope = null, bool $export = true): object
    {
        $actor = User::factory()->create();
        $this->actingAs($actor);
        Gate::before(fn () => true);
        $access = $this->mock(AdminAccess::class);
        $access->shouldReceive('projectIds')->andReturnUsing(fn ($user, $permission) => $permission === 'ledger.export' && !$export ? [] : $scope);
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
        $project = DB::table('projects')->insertGetId(['code' => 'LEDGER', 'name' => 'Ledger Project', 'slug' => 'ledger']);
        $member = DB::table('member_profiles')->insertGetId(['member_code' => 'MB-LEDGER', 'full_name' => '=Ledger Member', 'status' => 'active']);
        $property = DB::table('properties')->insertGetId(['project_id' => $project, 'type' => 'land', 'code' => 'PLOT-LEDGER', 'area_sqft' => 1000]);
        $workflow = app(PropertyBooking::class);
        $bookingId = $workflow->confirm(['project_id' => $project, 'member_id' => $member, 'property_id' => $property,
            'agreed_price' => '100.00', 'booking_date' => '2026-01-01'], $actor->id);
        $booking = DB::table('property_bookings')->where('id', $bookingId)->first();
        $id = $workflow->convertToSale($bookingId, $project, [
            'sale_price' => '100.00', 'agreement_date' => '2026-01-01',
            'version' => $workflow->agreementVersion($booking, DB::table('properties')->where('id', $property)->first()),
        ], $actor->id);
        $sale = DB::table('property_sales')->where('id', $id)->first();
        $schedule = app(InstallmentSchedule::class);
        $schedule->save($id, ['version' => $schedule->version($sale, collect()), 'installments' => [
            ['amount' => '100.00', 'due_date' => '2026-01-02'],
        ]], $actor->id);
        $payments = app(PaymentLedger::class);
        $payment = $payments->post($id, ['request_key' => (string) Str::uuid(), 'amount' => '40.00', 'method' => 'cash', 'received_on' => '2026-01-02'], $actor->id);
        $payments->reverse($payment, 'Correction', $actor->id);
        DB::table('sale_payment_reversals')->where('payment_id', $payment)->update(['reversed_at' => '2026-01-03 06:00:00']);
        $payments->post($id, ['request_key' => (string) Str::uuid(), 'amount' => '20.00', 'method' => 'cash', 'received_on' => '2026-01-04'], $actor->id);
        return $sale;
    }

    public function test_running_opening_and_closing_balances_include_reversals_and_survive_pagination(): void
    {
        $sale = $this->ledger();
        $member = $sale->customer_profile_id;
        $service = app(MemberLedger::class);
        $rows = $service->rows($member, null, [])->get();
        $this->assertEquals([100, 60, 100, 80], $rows->pluck('running_balance')->all());
        $filters = ['member' => $member, 'from' => '2026-01-03', 'to' => '2026-01-04'];
        $summary = $service->summary($member, null, $filters);
        $this->assertEquals(60, $summary->opening);
        $this->assertEquals(80, $summary->closing);
        $this->assertEquals(20, $summary->payments);
        $this->assertEquals(40, $summary->reversals);
        $this->get('/admin/member-ledger?'.http_build_query($filters))->assertOk()->assertSee('Opening balance');
        $data = $this->getJson('/admin/member-ledger/data?'.http_build_query($filters + ['draw' => 1, 'start' => 1, 'length' => 1]))->assertOk();
        $data->assertJsonPath('recordsTotal', 2);
        $this->assertEquals(80, $data->json('data.0.running_balance'));
        $this->getJson('/admin/member-ledger/agreements?member='.$member)->assertOk()->assertJsonCount(1, 'agreements');
    }

    public function test_full_export_and_print_use_the_same_balances_and_escape_spreadsheet_formulas(): void
    {
        $sale = $this->ledger();
        $filters = ['member' => $sale->customer_profile_id, 'project' => $sale->project_id, 'from' => '2026-01-03', 'to' => '2026-01-04'];
        $query = http_build_query($filters);
        $response = $this->get('/admin/member-ledger/export?'.$query)->assertOk();
        $csv = $response->streamedContent();
        $this->assertStringContainsString("'=Ledger Member", $csv);
        $this->assertStringContainsString('Closing balance', $csv);
        $this->assertStringContainsString('reversal', $csv);
        $this->get('/admin/member-ledger/print?'.$query)->assertOk()->assertSee('Print Ledger')->assertSee('80.00');
        $this->get('/admin/member-ledger?member='.$sale->customer_profile_id.'&from=2026-02-01&to=2026-01-01')->assertSessionHasErrors('to');
    }

    public function test_project_scope_prevents_member_lookups_and_ledger_exports(): void
    {
        $sale = $this->ledger([]);
        $this->get('/admin/member-ledger?member='.$sale->customer_profile_id)->assertNotFound();
        $this->getJson('/admin/member-ledger/members?search=Ledger')->assertOk()->assertJsonCount(0, 'results');
        $this->get('/admin/member-ledger/export?member='.$sale->customer_profile_id)->assertNotFound();
    }

    public function test_export_requires_permission_in_addition_to_view(): void
    {
        $sale = $this->ledger(null, false);
        $this->get('/admin/member-ledger?member='.$sale->customer_profile_id)->assertOk()->assertDontSee('Export Full CSV');
        $this->get('/admin/member-ledger/export?member='.$sale->customer_profile_id)->assertForbidden();
    }
}
