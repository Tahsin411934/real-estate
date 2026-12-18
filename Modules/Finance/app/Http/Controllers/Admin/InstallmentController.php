<?php

namespace Modules\Finance\Http\Controllers\Admin;

use Modules\AccessControl\Services\AdminAccess;
use Modules\Finance\Services\InstallmentSchedule;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Yajra\DataTables\Facades\DataTables;

class InstallmentController
{
    public function __construct(private AdminAccess $access, private InstallmentSchedule $schedule) {}

    public function index()
    {
        return view('finance::admin.installments.index');
    }

    public function data(Request $request)
    {
        $query = $this->query($request)->selectSub(
            DB::table('sale_installments')->whereColumn('sale_id', 'sale.id')->selectRaw('COUNT(*)'), 'installment_count',
        );
        return DataTables::of($query)->addColumn('actions', fn ($row) => view('finance::admin.installments.actions', ['sale' => $row])->render())
            ->rawColumns(['actions'])->toJson();
    }

    public function edit(int $sale, Request $request)
    {
        $sale = $this->sale($sale, $request);
        $rows = $this->schedule->rows($sale->id);
        $version = $this->schedule->version($sale, $rows);
        $editable = $this->canManage($request, $sale->project_id) && !$this->schedule->paymentStarted($sale->id, $rows);
        return view('finance::admin.installments.edit', compact('sale', 'rows', 'version', 'editable'));
    }

    public function preview(int $sale, Request $request)
    {
        $sale = $this->sale($sale, $request);
        abort_unless($this->canManage($request, $sale->project_id), 403);
        abort_if($this->schedule->paymentStarted($sale->id, $this->schedule->rows($sale->id)), 409, 'Payments have started. This schedule is read-only.');
        $minimum = CarbonImmutable::parse($sale->sold_at, 'UTC')->timezone('Asia/Dhaka')->toDateString();
        $data = $request->validate([
            'down_payment' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999999999.99'],
            'down_payment_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:'.$minimum],
            'count' => ['nullable', 'integer', 'between:1,360'],
            'first_due_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:'.$minimum],
            'interval_months' => ['nullable', 'integer', 'between:1,12'],
        ]);
        $down = $this->schedule->cents((string) ($data['down_payment'] ?? '0'));
        if ($down > 0 && empty($data['down_payment_date'])) {
            throw ValidationException::withMessages(['down_payment_date' => 'Choose a down payment due date.']);
        }
        if ($down < $this->schedule->cents((string) $sale->sale_price)
            && (empty($data['count']) || empty($data['first_due_date']) || empty($data['interval_months']))) {
            throw ValidationException::withMessages(['count' => 'Set the installment count, first due date and interval for the remaining balance.']);
        }
        return response()->json(['installments' => $this->schedule->generate($sale, $data)]);
    }

    public function store(int $sale, Request $request)
    {
        $record = $this->sale($sale, $request);
        abort_unless($this->canManage($request, $record->project_id), 403);
        $data = $request->validate([
            'version' => ['required', 'string', 'size:64'],
            'installments' => ['required', 'array', 'list', 'min:1', 'max:361'],
            'installments.*' => ['required', 'array:amount,due_date'],
            'installments.*.amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:99999999999999.99'],
            'installments.*.due_date' => ['required', 'date_format:Y-m-d'],
        ]);
        $this->schedule->save($sale, $data, $request->user()->id);
        return response()->json(['message' => 'Installment schedule saved.', 'redirect' => route('admin.installments.edit', $sale)]);
    }

    private function sale(int $id, Request $request): object
    {
        $sale = $this->query($request)->where('sale.id', $id)->first();
        abort_if(!$sale, 404);
        return $sale;
    }

    private function query(Request $request): Builder
    {
        $query = DB::table('property_sales as sale')
            ->join('projects as project', 'project.id', '=', 'sale.project_id')
            ->join('properties as property', 'property.id', '=', 'sale.property_id')
            ->join('member_profiles as member', 'member.id', '=', 'sale.customer_profile_id')
            ->select('sale.*', 'project.name as project_name', 'property.code as property_code', 'member.full_name as member_name');
        $ids = $this->access->projectIds($request->user(), 'installments.view');
        return $ids === null ? $query : $query->whereIn('sale.project_id', $ids);
    }

    private function canManage(Request $request, int $project): bool
    {
        $ids = $this->access->projectIds($request->user(), 'installments.manage');
        return $ids === null || in_array($project, $ids, true);
    }
}
