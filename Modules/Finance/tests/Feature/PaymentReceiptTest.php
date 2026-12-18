<?php

namespace Modules\Finance\Tests\Feature;

use Modules\AccessControl\Models\User;
use Modules\AccessControl\Services\AdminAccess;
use Modules\Finance\Services\InstallmentSchedule;
use Modules\Finance\Services\MemberStatement;
use Modules\Sales\Services\PropertyBooking;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class PaymentReceiptTest extends TestCase
{
    use RefreshDatabase;

    private function agreement(?array $scope = null): object
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);
        Gate::before(fn ($user) => $user->id === $admin->id ? true : null);
        $access = $this->mock(AdminAccess::class);
        $access->shouldReceive('projectIds')->andReturn($scope);
        $access->shouldReceive('hasGlobal')->andReturn(false);
        $access->shouldReceive('canEnter')->andReturn(false);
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
        $project = DB::table('projects')->insertGetId(['code' => 'PAYMENT', 'name' => 'Payment Project', 'slug' => 'payment']);
        $member = DB::table('member_profiles')->insertGetId(['member_code' => 'MB-PAYMENT', 'full_name' => 'Payment Member', 'status' => 'active']);
        $property = DB::table('properties')->insertGetId(['project_id' => $project, 'code' => 'PLOT-PAY', 'type' => 'land', 'area_sqft' => 1000]);
        $workflow = app(PropertyBooking::class);
        $bookingId = $workflow->confirm(['project_id' => $project, 'member_id' => $member, 'property_id' => $property,
            'agreed_price' => '100.00', 'booking_date' => '2026-01-01'], $admin->id);
        $booking = DB::table('property_bookings')->where('id', $bookingId)->first();
        $id = $workflow->convertToSale($bookingId, $project, [
            'sale_price' => '100.00', 'agreement_date' => '2026-01-01',
            'version' => $workflow->agreementVersion($booking, DB::table('properties')->where('id', $property)->first()),
        ], $admin->id);
        $sale = DB::table('property_sales')->where('id', $id)->first();
        $schedule = app(InstallmentSchedule::class);
        $schedule->save($id, ['version' => $schedule->version($sale, collect()), 'installments' => [
            ['due_date' => '2026-01-31', 'amount' => '40.00'], ['due_date' => '2026-02-28', 'amount' => '60.00'],
        ]], $admin->id);
        return $sale;
    }

    private function payment(object $sale, string $amount = '55.50'): array
    {
        return ['sale_id' => $sale->id, 'amount' => $amount, 'method' => 'bank_transfer',
            'external_reference' => 'BANK-TEST', 'received_on' => now('Asia/Dhaka')->toDateString(), 'request_key' => (string) Str::uuid()];
    }

    public function test_payment_allocates_fifo_and_creates_one_receipt_even_when_retried(): void
    {
        $sale = $this->agreement();
        $this->get('/admin/payments/create?sale='.$sale->id)->assertOk();
        $this->getJson('/admin/payments/sale/'.$sale->id)->assertOk()->assertJsonPath('can_pay', true);
        $payload = $this->payment($sale);
        $result = $this->postJson('/admin/payments', $payload)->assertCreated()->json();
        $this->postJson('/admin/payments', $payload)->assertCreated()->assertJsonPath('id', $result['id']);
        $this->postJson('/admin/payments', array_replace($payload, ['amount' => '50.00']))->assertConflict();
        $this->assertDatabaseCount('sale_payments', 1);
        $this->assertDatabaseCount('money_receipts', 1);
        $this->assertDatabaseCount('sale_payment_allocations', 2);
        $this->assertDatabaseHas('sale_installments', ['sale_id' => $sale->id, 'installment_number' => 1, 'paid_amount' => '40.00']);
        $this->assertDatabaseHas('sale_installments', ['sale_id' => $sale->id, 'installment_number' => 2, 'paid_amount' => '15.50']);
        $this->get($result['redirect'])->assertOk()->assertSee('Print Receipt')->assertSee('Payment Member');
        $this->get('/admin/payments/'.$result['id'])->assertOk()->assertSee('Installment allocations');
        $summary = app(MemberStatement::class)->forMember($sale->customer_profile_id)['summary'];
        $this->assertEquals('55.50', $summary->paid);
        $this->assertEquals('44.50', $summary->balance);
        $this->postJson('/admin/payments', $this->payment($sale, '44.51'))->assertUnprocessable();
        $this->assertDatabaseCount('sale_payments', 1);
    }

    public function test_reversal_restores_balances_voids_receipt_and_is_safe_to_repeat(): void
    {
        $sale = $this->agreement();
        $result = $this->postJson('/admin/payments', $this->payment($sale))->assertCreated()->json();
        $this->postJson('/admin/payments/'.$result['id'].'/reverse', ['reason' => ''])->assertUnprocessable();
        $this->postJson('/admin/payments/'.$result['id'].'/reverse', ['reason' => 'Wrong payment entry'])->assertOk();
        $this->postJson('/admin/payments/'.$result['id'].'/reverse', ['reason' => 'Retry'])->assertOk();
        $this->assertDatabaseCount('sale_payment_reversals', 1);
        $this->assertDatabaseCount('sale_payment_allocations', 2);
        $this->assertEquals(0, DB::table('sale_installments')->where('sale_id', $sale->id)->sum('paid_amount'));
        $this->get($result['redirect'])->assertOk()->assertSee('VOID');
        $this->assertEquals(0, app(MemberStatement::class)->forMember($sale->customer_profile_id)['summary']->paid);
        $this->postJson('/admin/payments', $this->payment($sale, '100.00'))->assertCreated();
        $this->getJson('/admin/payments/sale/'.$sale->id)->assertOk()->assertJsonPath('can_pay', false);
    }

    public function test_member_can_only_view_their_own_receipt_and_scope_protects_admin_writes(): void
    {
        $sale = $this->agreement();
        $result = $this->postJson('/admin/payments', $this->payment($sale))->assertCreated()->json();
        $receipt = DB::table('money_receipts')->where('payment_id', $result['id'])->value('id');
        $user = User::factory()->create();
        $user->forceFill(['member_portal_status' => 'active'])->save();
        DB::table('member_profiles')->where('id', $sale->customer_profile_id)->update(['user_id' => $user->id]);
        $this->actingAs($user);
        $this->get('/member/receipts/'.$receipt)->assertOk()->assertSee('Print Receipt');
        $other = User::factory()->create();
        $other->forceFill(['member_portal_status' => 'active'])->save();
        DB::table('member_profiles')->insert(['user_id' => $other->id, 'member_code' => 'MB-OTHER', 'full_name' => 'Other', 'status' => 'active']);
        $this->actingAs($other);
        $this->get('/member/receipts/'.$receipt)->assertNotFound();
    }

    public function test_out_of_scope_sale_cannot_be_read_or_paid(): void
    {
        $sale = $this->agreement([]);
        $this->getJson('/admin/payments/sale/'.$sale->id)->assertNotFound();
        $this->postJson('/admin/payments', $this->payment($sale))->assertNotFound();
        $this->getJson('/admin/payments/data?draw=1&start=0&length=10')->assertOk()->assertJsonPath('recordsTotal', 0);
    }

    public function test_invalid_dates_and_incomplete_schedule_do_not_record_money(): void
    {
        $sale = $this->agreement();
        $payload = $this->payment($sale);
        $this->postJson('/admin/payments', array_replace($payload, ['received_on' => '2025-12-31']))->assertUnprocessable();
        DB::table('sale_installments')->where('sale_id', $sale->id)->delete();
        $this->postJson('/admin/payments', $payload)->assertUnprocessable();
        $this->assertDatabaseCount('sale_payments', 0);
        $this->assertDatabaseCount('money_receipts', 0);
        $this->assertDatabaseCount('sale_payment_allocations', 0);
    }
}
