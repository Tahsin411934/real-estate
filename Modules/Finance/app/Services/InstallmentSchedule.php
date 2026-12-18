<?php

namespace Modules\Finance\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class InstallmentSchedule
{
    public function rows(int $sale): Collection
    {
        return DB::table('sale_installments')->where('sale_id', $sale)->orderBy('installment_number')->get();
    }

    public function version(object $sale, Collection $rows): string
    {
        return hash('sha256', json_encode([$sale->id, $this->cents((string) $sale->sale_price), $rows], JSON_THROW_ON_ERROR));
    }

    public function cents(string $amount): int
    {
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');
        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
    }

    public function decimal(int $cents): string
    {
        return intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }

    public function paymentStarted(int $sale, Collection $rows): bool
    {
        return $rows->contains(fn ($row) => $this->cents((string) $row->paid_amount) > 0)
            || (Schema::hasTable('sale_payments') && DB::table('sale_payments')->where('sale_id', $sale)->exists())
            || (Schema::hasTable('sale_payment_allocations') && DB::table('sale_payment_allocations')->where('sale_id', $sale)->exists());
    }

    public function generate(object $sale, array $data): array
    {
        $total = $this->cents((string) $sale->sale_price);
        $down = $this->cents((string) ($data['down_payment'] ?? '0'));
        if ($total <= 0 || $down > $total) {
            throw ValidationException::withMessages(['down_payment' => 'The agreement must have a positive total and the down payment must not exceed it.']);
        }
        $rows = [];
        if ($down > 0) $rows[] = ['due_date' => $data['down_payment_date'], 'amount' => $this->decimal($down)];
        $remaining = $total - $down;
        if ($remaining > 0) {
            $count = (int) $data['count'];
            $regular = intdiv($remaining, $count);
            if ($regular < 1) throw ValidationException::withMessages(['count' => 'The remaining amount is too small for this number of installments.']);
            $start = CarbonImmutable::createFromFormat('!Y-m-d', $data['first_due_date']);
            for ($index = 0; $index < $count; $index++) {
                $amount = $index === $count - 1 ? $remaining - $regular * ($count - 1) : $regular;
                $rows[] = [
                    'due_date' => $start->addMonthsNoOverflow($index * (int) $data['interval_months'])->toDateString(),
                    'amount' => $this->decimal($amount),
                ];
            }
        }
        usort($rows, fn ($left, $right) => strcmp($left['due_date'], $right['due_date']));
        return $rows;
    }

    public function save(int $id, array $data, int $actor): void
    {
        DB::transaction(function () use ($id, $data, $actor) {
            $sale = DB::table('property_sales')->where('id', $id)->lockForUpdate()->first();
            abort_if(!$sale, 404);
            $rows = DB::table('sale_installments')->where('sale_id', $id)->orderBy('installment_number')->lockForUpdate()->get();
            abort_unless(hash_equals($this->version($sale, $rows), $data['version']), 409, 'The schedule changed. Reload before saving.');
            abort_if($this->paymentStarted($id, $rows), 409, 'Payments have started. Use an authorized reschedule process for further changes.');
            $sum = 0;
            foreach ($data['installments'] as $row) $sum += $this->cents((string) $row['amount']);
            if ($sum !== $this->cents((string) $sale->sale_price)) {
                throw ValidationException::withMessages(['installments' => 'The scheduled total must exactly match the final agreement price.']);
            }
            $agreementDate = CarbonImmutable::parse($sale->sold_at, 'UTC')->timezone('Asia/Dhaka')->toDateString();
            $previousDate = $agreementDate;
            foreach ($data['installments'] as $row) {
                if ($row['due_date'] < $previousDate) {
                    throw ValidationException::withMessages(['installments' => 'Due dates must be in order and on or after the agreement date.']);
                }
                $previousDate = $row['due_date'];
            }
            foreach ($data['installments'] as $index => $row) {
                DB::table('sale_installments')->updateOrInsert(['sale_id' => $id, 'installment_number' => $index + 1], [
                    'due_date' => $row['due_date'], 'amount' => $row['amount'], 'paid_amount' => 0,
                ]);
            }
            DB::table('sale_installments')->where('sale_id', $id)->where('installment_number', '>', count($data['installments']))->delete();
            DB::table('activity_logs')->insert([
                'actor_user_id' => $actor, 'project_id' => $sale->project_id,
                'action' => 'installment.schedule.saved', 'subject_type' => 'property_sale', 'subject_id' => $id,
                'metadata' => json_encode(['previous' => $rows, 'current' => $data['installments']], JSON_THROW_ON_ERROR),
            ]);
        }, 3);
    }
}
