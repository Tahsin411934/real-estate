<?php

namespace Modules\Finance\Http\Controllers\Admin;

use Modules\AccessControl\Services\AdminAccess;
use Modules\Finance\Services\InstallmentSchedule;
use Modules\Finance\Services\PaymentLedger;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;

class PaymentController
{
    public const METHODS = ['cash' => 'Cash', 'bank_transfer' => 'Bank transfer', 'cheque' => 'Cheque', 'mobile_banking' => 'Mobile banking', 'card' => 'Card'];

    public function __construct(private AdminAccess $access, private InstallmentSchedule $money) {}

    public function index(Request $request)
    {
        $kind = $request->routeIs('admin.payments.receipts') ? 'receipts' : ($request->routeIs('admin.payments.reversals') ? 'reversed' : 'all');
        $canCreate = $this->access->projectIds($request->user(), 'payments.manage') !== [];
        return view('finance::admin.payments.index', compact('kind', 'canCreate'));
    }

    public function data(Request $request)
    {
        $request->validate(['kind' => ['nullable', Rule::in(['all', 'receipts', 'reversed'])]]);
        $query = $this->payments($request);
        if ($request->input('kind') === 'receipts') $query->whereNotNull('receipt.id');
        if ($request->input('kind') === 'reversed') $query->whereNotNull('reversal.id');
        return DataTables::of($query)->addColumn('status', fn ($row) => $row->reversal_id ? 'Reversed / Void' : 'Received')
            ->addColumn('actions', fn ($row) => view('finance::admin.payments.actions', [
                'payment' => $row, 'canReverse' => !$row->reversal_id && $this->allowed($request, $row->project_id, 'payments.reverse'),
            ])->render())->rawColumns(['actions'])->toJson();
    }

    public function create(Request $request)
    {
        abort_if($this->access->projectIds($request->user(), 'payments.manage') === [], 403);
        $request->validate(['sale' => ['nullable', 'integer']]);
        $selectedSale = $request->filled('sale') ? $this->sale($request->integer('sale'), $request, true) : null;
        return view('finance::admin.payments.create', [
            'selectedSale' => $selectedSale, 'requestKey' => (string) Str::uuid(), 'methods' => self::METHODS,
        ]);
    }

    public function agreements(Request $request)
    {
        $request->validate(['search' => ['nullable', 'string', 'max:100']]);
        $query = $this->sales($request);
        $ids = $this->access->projectIds($request->user(), 'payments.manage');
        if ($ids !== null) $query->whereIn('sale.project_id', $ids);
        if ($request->filled('search')) {
            $search = '%'.$request->input('search').'%';
            $query->where(fn ($query) => $query->where('sale.sale_number', 'like', $search)->orWhere('member.full_name', 'like', $search)->orWhere('property.code', 'like', $search));
        }
        return response()->json(['results' => $query->orderByDesc('sale.id')->limit(100)->get()->map(fn ($sale) => [
            'id' => $sale->id, 'text' => $sale->sale_number.' · '.$sale->member_name.' · '.$sale->property_code,
        ])]);
    }

    public function summary(int $sale, Request $request)
    {
        $sale = $this->sale($sale, $request, true);
        $rows = DB::table('sale_installments')->where('sale_id', $sale->id)->orderBy('due_date')->orderBy('id')->get();
        $scheduled = 0;
        $outstanding = 0;
        foreach ($rows as $row) {
            $scheduled += $this->money->cents((string) $row->amount);
            $balance = $this->money->cents((string) $row->amount) - $this->money->cents((string) $row->paid_amount);
            $row->remaining_amount = $this->money->decimal($balance);
            $outstanding += $balance;
        }
        $complete = $rows->isNotEmpty() && $scheduled === $this->money->cents((string) $sale->sale_price);
        return response()->json([
            'sale' => $sale, 'installments' => $rows, 'outstanding' => $this->money->decimal($outstanding),
            'agreement_date' => \Carbon\CarbonImmutable::parse($sale->sold_at, 'UTC')->timezone('Asia/Dhaka')->toDateString(),
            'schedule_complete' => $complete, 'can_pay' => $complete && $outstanding > 0,
        ]);
    }

    public function store(Request $request, PaymentLedger $ledger)
    {
        $data = $request->validate([
            'sale_id' => ['required', 'integer'], 'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:99999999999999.99'],
            'method' => ['required', Rule::in(array_keys(self::METHODS))], 'external_reference' => ['nullable', 'string', 'max:100'],
            'received_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.now('Asia/Dhaka')->toDateString()],
            'request_key' => ['required', 'uuid'],
        ]);
        $this->sale($data['sale_id'], $request, true);
        try {
            $payment = $ledger->post($data['sale_id'], $data, $request->user()->id);
        } catch (UniqueConstraintViolationException) {
            abort(409, 'This submission was already recorded. Reload the payment list before retrying.');
        }
        $receipt = DB::table('money_receipts')->where('payment_id', $payment)->value('id');
        return response()->json([
            'id' => $payment, 'redirect' => route('admin.payments.receipt', $receipt),
            'payment_url' => route('admin.payments.show', $payment),
        ], 201);
    }

    public function show(int $payment, Request $request)
    {
        $payment = $this->payments($request)->where('payment.id', $payment)->first();
        abort_if(!$payment, 404);
        $allocations = DB::table('sale_payment_allocations as allocation')
            ->join('sale_installments as installment', 'installment.id', '=', 'allocation.installment_id')
            ->where('allocation.payment_id', $payment->id)->orderBy('installment.due_date')->orderBy('installment.id')
            ->get(['allocation.amount', 'installment.installment_number', 'installment.due_date']);
        $canReverse = !$payment->reversal_id && $this->allowed($request, $payment->project_id, 'payments.reverse');
        return view('finance::admin.payments.show', compact('payment', 'allocations', 'canReverse'));
    }

    public function receipt(int $receipt, Request $request)
    {
        $payment = $this->payments($request)->where('receipt.id', $receipt)->first();
        abort_if(!$payment, 404);
        return view('finance::receipts.show', ['receipt' => $payment, 'backUrl' => route('admin.payments.show', $payment->id)]);
    }

    public function reverse(int $payment, Request $request, PaymentLedger $ledger)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        $record = $this->payments($request)->where('payment.id', $payment)->first();
        abort_if(!$record, 404);
        abort_unless($this->allowed($request, $record->project_id, 'payments.reverse'), 403);
        $ledger->reverse($payment, $data['reason'], $request->user()->id);
        return response()->json(['message' => 'Payment reversed. The receipt is void and installment balances are restored.']);
    }

    private function sale(int $id, Request $request, bool $manage): object
    {
        $sale = $this->sales($request)->where('sale.id', $id)->first();
        abort_if(!$sale, 404);
        if ($manage) abort_unless($this->allowed($request, $sale->project_id, 'payments.manage'), 403);
        return $sale;
    }

    private function sales(Request $request): Builder
    {
        return $this->scope(DB::table('property_sales as sale'), $request)
            ->join('member_profiles as member', 'member.id', '=', 'sale.customer_profile_id')
            ->join('properties as property', 'property.id', '=', 'sale.property_id')
            ->join('projects as project', 'project.id', '=', 'sale.project_id')
            ->select('sale.*', 'member.full_name as member_name', 'member.member_code', 'property.code as property_code', 'project.name as project_name');
    }

    private function payments(Request $request): Builder
    {
        return $this->scope(DB::table('sale_payments as payment')->join('property_sales as sale', 'sale.id', '=', 'payment.sale_id'), $request)
            ->join('member_profiles as member', 'member.id', '=', 'sale.customer_profile_id')
            ->join('properties as property', 'property.id', '=', 'sale.property_id')
            ->join('projects as project', 'project.id', '=', 'sale.project_id')
            ->leftJoin('money_receipts as receipt', 'receipt.payment_id', '=', 'payment.id')
            ->leftJoin('sale_payment_reversals as reversal', 'reversal.payment_id', '=', 'payment.id')
            ->leftJoin('users as actor', 'actor.id', '=', 'payment.recorded_by_user_id')
            ->select('payment.*', 'sale.project_id', 'sale.sale_number', 'member.full_name as member_name', 'member.member_code',
                'property.code as property_code', 'project.name as project_name', 'receipt.id as receipt_id', 'receipt.receipt_number',
                'receipt.issued_at', 'reversal.id as reversal_id', 'reversal.reason as reversal_reason', 'reversal.reversed_at', 'actor.name as actor_name');
    }

    private function scope(Builder $query, Request $request): Builder
    {
        $ids = $this->access->projectIds($request->user(), 'payments.view');
        return $ids === null ? $query : $query->whereIn('sale.project_id', $ids);
    }

    private function allowed(Request $request, int $project, string $permission): bool
    {
        $ids = $this->access->projectIds($request->user(), $permission);
        return $ids === null || in_array($project, $ids, true);
    }
}
