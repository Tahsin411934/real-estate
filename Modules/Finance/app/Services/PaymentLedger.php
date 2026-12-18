<?php

namespace Modules\Finance\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PaymentLedger
{
    public function __construct(private InstallmentSchedule $money) {}

    public function post(int $saleId, array $data, int $actor): int
    {
        return DB::transaction(function () use ($saleId, $data, $actor) {
            $sale = DB::table('property_sales')->where('id', $saleId)->lockForUpdate()->first();
            abort_if(!$sale, 404);
            $existing = DB::table('sale_payments')->where('request_key', $data['request_key'])->first();
            if ($existing) {
                abort_unless((int) $existing->sale_id === $saleId
                    && $this->money->cents((string) $existing->amount) === $this->money->cents((string) $data['amount'])
                    && $existing->method === $data['method']
                    && ($existing->external_reference ?? '') === ($data['external_reference'] ?? '')
                    && $existing->received_on === $data['received_on'], 409,
                    'This submission was already recorded with different payment details. Open a new payment entry.');
                return $existing->id;
            }
            $date = \Carbon\CarbonImmutable::parse($sale->sold_at, 'UTC')->timezone('Asia/Dhaka')->toDateString();
            if ($data['received_on'] < $date) {
                throw ValidationException::withMessages(['received_on' => 'The payment date must be on or after the agreement date.']);
            }
            $rows = DB::table('sale_installments')->where('sale_id', $saleId)->orderBy('due_date')->orderBy('id')->lockForUpdate()->get();
            $scheduled = 0;
            $outstanding = 0;
            foreach ($rows as $row) {
                $scheduled += $this->money->cents((string) $row->amount);
                $outstanding += $this->money->cents((string) $row->amount) - $this->money->cents((string) $row->paid_amount);
            }
            if ($scheduled !== $this->money->cents((string) $sale->sale_price) || $rows->isEmpty()) {
                throw ValidationException::withMessages(['sale_id' => 'Create a complete installment schedule before recording payment.']);
            }
            $amount = $this->money->cents((string) $data['amount']);
            if ($amount <= 0 || $amount > $outstanding) {
                throw ValidationException::withMessages(['amount' => 'The payment must be positive and cannot exceed the outstanding balance.']);
            }
            $id = DB::table('sale_payments')->insertGetId([
                'sale_id' => $saleId, 'payment_number' => 'PAY-'.Str::upper((string) Str::ulid()),
                'request_key' => $data['request_key'], 'amount' => $this->money->decimal($amount),
                'method' => $data['method'], 'external_reference' => $data['external_reference'] ?? null,
                'received_on' => $data['received_on'], 'recorded_by_user_id' => $actor,
            ]);
            $remaining = $amount;
            foreach ($rows as $row) {
                if ($remaining === 0) break;
                $paid = $this->money->cents((string) $row->paid_amount);
                $allocate = min($remaining, $this->money->cents((string) $row->amount) - $paid);
                if ($allocate <= 0) continue;
                DB::table('sale_installments')->where('id', $row->id)->update(['paid_amount' => $this->money->decimal($paid + $allocate)]);
                DB::table('sale_payment_allocations')->insert([
                    'sale_id' => $saleId, 'payment_id' => $id, 'installment_id' => $row->id, 'amount' => $this->money->decimal($allocate),
                ]);
                $remaining -= $allocate;
            }
            abort_unless($remaining === 0, 409, 'The full payment could not be allocated. Reload the agreement.');
            DB::table('money_receipts')->insert(['payment_id' => $id, 'receipt_number' => 'RCT-'.Str::upper((string) Str::ulid())]);
            $this->audit($sale->project_id, $id, $actor, 'payment.posted');
            return $id;
        }, 3);
    }

    public function reverse(int $paymentId, string $reason, int $actor): void
    {
        DB::transaction(function () use ($paymentId, $reason, $actor) {
            $reference = DB::table('sale_payments')->where('id', $paymentId)->first();
            abort_if(!$reference, 404);
            $sale = DB::table('property_sales')->where('id', $reference->sale_id)->lockForUpdate()->first();
            $payment = DB::table('sale_payments')->where('id', $paymentId)->lockForUpdate()->first();
            if (DB::table('sale_payment_reversals')->where('payment_id', $paymentId)->exists()) return;
            $allocations = DB::table('sale_payment_allocations')->where('payment_id', $paymentId)->where('sale_id', $sale->id)->get();
            $sum = 0;
            foreach ($allocations as $allocation) $sum += $this->money->cents((string) $allocation->amount);
            abort_unless($sum > 0 && $sum === $this->money->cents((string) $payment->amount), 409, 'Payment allocations require review before reversal.');
            foreach ($allocations as $allocation) {
                $row = DB::table('sale_installments')->where('id', $allocation->installment_id)->where('sale_id', $sale->id)->lockForUpdate()->first();
                $paid = $row ? $this->money->cents((string) $row->paid_amount) : 0;
                $amount = $this->money->cents((string) $allocation->amount);
                abort_unless($row && $paid >= $amount, 409, 'Installment balances require review before reversal.');
                DB::table('sale_installments')->where('id', $row->id)->update(['paid_amount' => $this->money->decimal($paid - $amount)]);
            }
            DB::table('sale_payment_reversals')->insert(['payment_id' => $paymentId, 'reason' => $reason, 'reversed_by_user_id' => $actor]);
            $this->audit($sale->project_id, $paymentId, $actor, 'payment.reversed');
        }, 3);
    }

    private function audit(int $project, int $payment, int $actor, string $action): void
    {
        DB::table('activity_logs')->insert([
            'actor_user_id' => $actor, 'project_id' => $project, 'action' => $action,
            'subject_type' => 'sale_payment', 'subject_id' => $payment,
        ]);
    }
}
