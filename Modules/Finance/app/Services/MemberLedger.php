<?php

namespace Modules\Finance\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class MemberLedger
{
    private function localDate(string $column): string
    {
        return DB::getDriverName() === 'sqlite'
            ? "DATE({$column}, '+6 hours')" : "DATE(CONVERT_TZ({$column}, '+00:00', '+06:00'))";
    }

    private function localTime(string $column): string
    {
        return DB::getDriverName() === 'sqlite'
            ? "TIME({$column}, '+6 hours')" : "TIME(CONVERT_TZ({$column}, '+00:00', '+06:00'))";
    }

    public function events(int $member, ?array $projects, array $filters): Builder
    {
        $base = DB::table('property_sales as sale')
            ->join('projects as project', 'project.id', '=', 'sale.project_id')
            ->join('properties as property', 'property.id', '=', 'sale.property_id')
            ->where('sale.customer_profile_id', $member);
        if ($projects !== null) $base->whereIn('sale.project_id', $projects);
        if (!empty($filters['project'])) $base->where('sale.project_id', $filters['project']);
        if (!empty($filters['agreement'])) $base->where('sale.id', $filters['agreement']);
        $columns = ['sale.id as sale_id', 'sale.project_id', 'sale.sale_number', 'project.name as project_name', 'property.code as property_code'];
        $agreements = (clone $base)->select($columns)->selectRaw(
            $this->localDate('sale.sold_at')." AS entry_date, 0 AS event_order, sale.id AS entry_id, 'agreement' AS entry_type,
            sale.sale_number AS reference_number, sale.sale_price AS debit, CAST(0 AS DECIMAL(16,2)) AS credit, NULL AS payment_id, NULL AS receipt_id, ".
            $this->localTime('sale.sold_at')." AS event_time, 0 AS event_group"
        );
        $payments = (clone $base)->join('sale_payments as payment', 'payment.sale_id', '=', 'sale.id')
            ->leftJoin('money_receipts as receipt', 'receipt.payment_id', '=', 'payment.id')
            ->select($columns)->selectRaw("payment.received_on AS entry_date, 1 AS event_order, payment.id AS entry_id,
                'payment' AS entry_type, payment.payment_number AS reference_number, CAST(0 AS DECIMAL(16,2)) AS debit,
                payment.amount AS credit, payment.id AS payment_id, receipt.id AS receipt_id, ".
                $this->localTime('payment.recorded_at')." AS event_time, payment.id AS event_group");
        $reversals = (clone $base)->join('sale_payments as payment', 'payment.sale_id', '=', 'sale.id')
            ->join('sale_payment_reversals as reversal', 'reversal.payment_id', '=', 'payment.id')
            ->leftJoin('money_receipts as receipt', 'receipt.payment_id', '=', 'payment.id')
            ->select($columns)->selectRaw($this->localDate('reversal.reversed_at')." AS entry_date, 2 AS event_order,
                reversal.id AS entry_id, 'reversal' AS entry_type, payment.payment_number AS reference_number,
                payment.amount AS debit, CAST(0 AS DECIMAL(16,2)) AS credit, payment.id AS payment_id, receipt.id AS receipt_id, ".
                $this->localTime('reversal.reversed_at')." AS event_time, payment.id AS event_group");
        return $agreements->unionAll($payments)->unionAll($reversals);
    }

    public function rows(int $member, ?array $projects, array $filters): Builder
    {
        $running = DB::query()->fromSub($this->events($member, $projects, $filters), 'events')->select('events.*')
            ->selectRaw('SUM(debit - credit) OVER (ORDER BY entry_date, event_time, event_group, event_order, entry_id, sale_id ROWS BETWEEN UNBOUNDED PRECEDING AND CURRENT ROW) AS running_balance');
        return $this->dateRange(DB::query()->fromSub($running, 'ledger')->select('ledger.*'), $filters)
            ->orderBy('entry_date')->orderBy('event_time')->orderBy('event_group')->orderBy('event_order')->orderBy('entry_id')->orderBy('sale_id');
    }

    public function summary(int $member, ?array $projects, array $filters): object
    {
        $events = $this->events($member, $projects, $filters);
        $period = $this->dateRange(DB::query()->fromSub(clone $events, 'events'), $filters)->selectRaw(
            "COALESCE(SUM(CASE WHEN entry_type = 'agreement' THEN debit ELSE 0 END), 0) AS agreements,
             COALESCE(SUM(credit), 0) AS payments,
             COALESCE(SUM(CASE WHEN entry_type = 'reversal' THEN debit ELSE 0 END), 0) AS reversals"
        )->first();
        $period->opening = empty($filters['from']) ? '0.00' : DB::query()->fromSub(clone $events, 'events')
            ->where('entry_date', '<', $filters['from'])->selectRaw('COALESCE(SUM(debit - credit), 0) AS balance')->value('balance');
        $closing = DB::query()->fromSub($events, 'events');
        if (!empty($filters['to'])) $closing->where('entry_date', '<=', $filters['to']);
        $period->closing = $closing->selectRaw('COALESCE(SUM(debit - credit), 0) AS balance')->value('balance');
        return $period;
    }

    private function dateRange(Builder $query, array $filters): Builder
    {
        if (!empty($filters['from'])) $query->where('entry_date', '>=', $filters['from']);
        if (!empty($filters['to'])) $query->where('entry_date', '<=', $filters['to']);
        return $query;
    }
}
