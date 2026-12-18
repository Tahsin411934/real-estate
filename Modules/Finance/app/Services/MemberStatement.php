<?php

namespace Modules\Finance\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MemberStatement
{
    public function forMember(int $member): array
    {
        $bookings = collect();
        $agreements = collect();
        $installments = collect();
        $payments = collect();
        $shares = collect();
        $allotments = collect();
        foreach (['land_share_allocations' => 'shares', 'unit_allotments' => 'allotments'] as $table => $key) {
            if (!Schema::hasTable($table)) continue;
            $$key = DB::table($table.' as record')
                ->join('property_sales as sale', 'sale.id', '=', 'record.sale_id')
                ->join('projects as project', 'project.id', '=', 'sale.project_id')
                ->join('properties as property', 'property.id', '=', 'sale.property_id')
                ->where('sale.customer_profile_id', $member)
                ->select('record.*', 'sale.sale_number', 'project.name as project_name', 'property.code as property_code')
                ->orderByDesc('record.id')->paginate(10, ['*'], $key.'_page');
        }
        $summary = $this->totals($member);
        if (Schema::hasTable('property_bookings')) {
            $bookings = DB::table('property_bookings as booking')
                ->join('properties as property', 'property.id', '=', 'booking.property_id')
                ->join('projects as project', 'project.id', '=', 'booking.project_id')
                ->where('booking.customer_profile_id', $member)
                ->select('booking.*', 'property.code as property_code', 'property.type as property_type', 'project.name as project_name')
                ->orderByDesc('booking.id')->paginate(10, ['*'], 'bookings_page');
        }
        if (!Schema::hasTable('property_sales')) return compact('bookings', 'agreements', 'installments', 'payments', 'summary', 'shares', 'allotments');
        $sales = DB::table('property_sales')->where('customer_profile_id', $member);
        $agreements = DB::table('property_sales as sale')->join('properties as property', 'property.id', '=', 'sale.property_id')
            ->join('projects as project', 'project.id', '=', 'sale.project_id')
            ->where('sale.customer_profile_id', $member)
            ->select('sale.*', 'property.code as property_code', 'project.name as project_name')
            ->orderByDesc('sale.id')->paginate(10, ['*'], 'agreements_page');
        if (Schema::hasTable('sale_installments')) {
            $installments = DB::table('sale_installments as installment')
                ->join('property_sales as sale', 'sale.id', '=', 'installment.sale_id')
                ->join('properties as property', 'property.id', '=', 'sale.property_id')
                ->where('sale.customer_profile_id', $member)
                ->select('installment.*', 'sale.sale_number', 'property.code as property_code')
                ->selectRaw("CASE WHEN installment.paid_amount >= installment.amount THEN 'Paid' WHEN installment.due_date < ? THEN 'Overdue' WHEN installment.paid_amount > 0 THEN 'Partial' ELSE 'Pending' END AS installment_status", [now('Asia/Dhaka')->toDateString()])
                ->orderBy('installment.due_date')->orderBy('installment.id')->paginate(10, ['*'], 'installments_page');
            $summary->overdue = DB::table('sale_installments')->whereIn('sale_id', (clone $sales)->select('id'))
                ->where('due_date', '<', now('Asia/Dhaka')->toDateString())->selectRaw('COALESCE(SUM(amount - paid_amount), 0) as overdue')->value('overdue');
        }
        if (Schema::hasTable('sale_payments') && Schema::hasTable('sale_payment_reversals')) {
            $query = DB::table('sale_payments as payment')
                ->join('property_sales as sale', 'sale.id', '=', 'payment.sale_id')
                ->leftJoin('sale_payment_reversals as reversal', 'reversal.payment_id', '=', 'payment.id')
                ->where('sale.customer_profile_id', $member)
                ->select('payment.*', 'sale.sale_number', 'reversal.id as reversal_id');
            if (Schema::hasTable('money_receipts')) {
                $query->leftJoin('money_receipts as receipt', 'receipt.payment_id', '=', 'payment.id')
                    ->addSelect('receipt.id as receipt_id', 'receipt.receipt_number');
            }
            $payments = $query->orderByDesc('payment.received_on')->orderByDesc('payment.id')->paginate(10, ['*'], 'payments_page');
        }
        return compact('bookings', 'agreements', 'installments', 'payments', 'summary', 'shares', 'allotments');
    }

    private function totals(int $member): object
    {
        $rows = null;
        $hasSales = Schema::hasTable('property_sales');
        if (Schema::hasTable('property_bookings')) {
            $rows = DB::table('property_bookings as booking')->where('booking.customer_profile_id', $member)
                ->where('booking.status', 'confirmed')
                ->selectRaw('booking.agreed_price AS amount, CAST(0 AS DECIMAL(16,2)) AS paid');
            if ($hasSales) {
                $rows->whereNotExists(fn ($query) => $query->selectRaw('1')->from('property_sales')
                    ->whereColumn('property_sales.booking_id', 'booking.id'));
            }
        }
        if ($hasSales) {
            $sales = DB::table('property_sales')->where('customer_profile_id', $member)->select('sale_price as amount');
            if (Schema::hasTable('sale_payments') && Schema::hasTable('sale_payment_reversals')) {
                $payments = DB::table('sale_payments as payment')->whereColumn('payment.sale_id', 'property_sales.id')
                    ->whereNotExists(fn ($query) => $query->selectRaw('1')->from('sale_payment_reversals')->whereColumn('payment_id', 'payment.id'))
                    ->selectRaw('COALESCE(SUM(payment.amount), 0)');
                $sales->selectSub($payments, 'paid');
            } else {
                $sales->selectRaw('CAST(0 AS DECIMAL(16,2)) AS paid');
            }
            $rows = $rows ? $rows->unionAll($sales) : $sales;
        }
        if (!$rows) return (object) ['total' => '0.00', 'paid' => '0.00', 'balance' => '0.00', 'overdue' => '0.00'];

        return DB::query()->fromSub($rows, 'commitments')->selectRaw(
            'COALESCE(SUM(amount), 0) AS total, COALESCE(SUM(paid), 0) AS paid, COALESCE(SUM(amount - paid), 0) AS balance, 0 AS overdue'
        )->first();
    }
}
