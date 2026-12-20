<?php

namespace Modules\Projects\Services;

use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class SubscriptionReport
{
    public function refresh(ProjectSubscription $billing): void
    {
        DB::table('project_subscriptions')->orderBy('id')->chunkById(100, function ($rows) use ($billing) {
            foreach ($rows as $row) $billing->accrue($row->project_id);
        });
    }

    public function projects(array $filters): Builder
    {
        $today = today('Asia/Dhaka')->toDateString();
        $charges = DB::table('project_subscription_invoices')
            ->whereBetween('period_on', [$filters['from'], $filters['to']])
            ->groupBy('subscription_id')->select('subscription_id')
            ->selectRaw('SUM(amount_minor) as charged_minor')
            ->selectRaw('SUM(CASE WHEN paid_at IS NOT NULL THEN amount_minor ELSE 0 END) as collected_minor')
            ->selectRaw('SUM(CASE WHEN paid_at IS NULL AND due_on <= ? THEN amount_minor ELSE 0 END) as overdue_minor', [$today]);

        $query = $this->scope(DB::table('project_subscriptions as s'), $filters)
            ->join('projects as p', 'p.id', '=', 's.project_id')
            ->join('users as u', 'u.id', '=', 's.admin_user_id')
            ->leftJoinSub($charges, 'charges', fn ($join) => $join->on('charges.subscription_id', '=', 's.id'))
            ->where('s.starts_on', '<=', $filters['to'])
            ->where(fn ($q) => $q->whereNull('s.ends_on')->orWhere('s.ends_on', '>', $filters['from'])->orWhere('charges.charged_minor','>',0))
            ->select('s.project_id', 'p.code', 'p.name as project_name', 'u.email', 's.plan_name', 's.monthly_amount_minor', 's.starts_on', 's.ends_on')
            ->selectRaw('COALESCE(charges.charged_minor, 0) as charged_minor, COALESCE(charges.collected_minor, 0) as collected_minor, COALESCE(charges.overdue_minor, 0) as overdue_minor')
            ->selectRaw('COALESCE(charges.charged_minor, 0) - COALESCE(charges.collected_minor, 0) as outstanding_minor')
            ->selectRaw("CASE WHEN s.starts_on > ? THEN 'Scheduled' WHEN s.ends_on IS NOT NULL AND s.ends_on <= ? THEN 'Expired' ELSE 'Active' END as subscription_status", [$today, $today]);

        return $query;
    }

    public function invoices(array $filters): Builder
    {
        return $this->invoiceBase($filters)->whereBetween('i.period_on', [$filters['from'], $filters['to']])
            ->select('i.id', 's.project_id', 'p.name as project_name', 'i.period_on', 'i.due_on', 'i.amount_minor', 'i.paid_at', 'i.payment_reference')->selectRaw('COALESCE(i.plan_name,s.plan_name) as plan_name');
    }

    public function payments(array $filters): Builder
    {
        $start = CarbonImmutable::parse($filters['from'], 'Asia/Dhaka')->startOfDay()->utc();
        $end = CarbonImmutable::parse($filters['to'], 'Asia/Dhaka')->addDay()->startOfDay()->utc();

        return $this->invoiceBase($filters)->whereNotNull('i.paid_at')
            ->where('i.paid_at', '>=', $start->toDateTimeString())->where('i.paid_at', '<', $end->toDateTimeString())
            ->select('i.id', 's.project_id', 'p.name as project_name', 'u.email', 'i.period_on', 'i.amount_minor', 'i.paid_at', 'i.payment_reference')->selectRaw('COALESCE(i.plan_name,s.plan_name) as plan_name');
    }

    public function totals(array $filters): object
    {
        $totals = DB::query()->fromSub($this->projects($filters), 'report')
            ->selectRaw('COUNT(*) as project_count, COALESCE(SUM(charged_minor), 0) as charged_minor, COALESCE(SUM(collected_minor), 0) as collected_minor, COALESCE(SUM(outstanding_minor), 0) as outstanding_minor, COALESCE(SUM(overdue_minor), 0) as overdue_minor')->first();
        $totals->cash_minor = $this->payments($filters)->sum('i.amount_minor');
        return $totals;
    }

    public function decimal(int|string $minor): string
    {
        $minor = (int) $minor;
        return intdiv($minor, 100).'.'.str_pad((string) ($minor % 100), 2, '0', STR_PAD_LEFT);
    }

    public function money(int|string $minor): string
    {
        [$whole, $fraction] = explode('.', $this->decimal($minor));
        return 'BDT '.preg_replace('/\B(?=(\d{3})+(?!\d))/', ',', $whole).'.'.$fraction;
    }

    private function invoiceBase(array $filters): Builder
    {
        $query=$this->scope(DB::table('project_subscription_invoices as i')->join('project_subscriptions as s', 's.id', '=', 'i.subscription_id'), array_replace($filters,['plan_id'=>null]))
            ->leftJoin('project_subscription_terms as t','t.id','=','i.term_id')
            ->join('projects as p', 'p.id', '=', 's.project_id')->join('users as u', 'u.id', '=', 's.admin_user_id');
        if(!empty($filters['plan_id'])) $query->whereRaw('COALESCE(t.plan_id,s.plan_id) = ?',[$filters['plan_id']]);
        return $query;
    }

    private function scope(Builder $query, array $filters): Builder
    {
        if (!empty($filters['project_id'])) $query->where('s.project_id', $filters['project_id']);
        if (!empty($filters['plan_id'])) $query->where('s.plan_id', $filters['plan_id']);
        $today = today('Asia/Dhaka')->toDateString();
        return match ($filters['status']) {
            'active' => $query->where('s.starts_on', '<=', $today)->where(fn ($q) => $q->whereNull('s.ends_on')->orWhere('s.ends_on', '>', $today)),
            'expired' => $query->whereNotNull('s.ends_on')->where('s.ends_on', '<=', $today),
            'scheduled' => $query->where('s.starts_on', '>', $today),
            default => $query,
        };
    }
}
