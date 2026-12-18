<?php

namespace Modules\Finance\Http\Controllers\Admin;

use Modules\AccessControl\Services\AdminAccess;
use Modules\Finance\Services\MemberLedger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class MemberLedgerController
{
    public function __construct(private AdminAccess $access, private MemberLedger $ledger) {}

    public function index(Request $request)
    {
        $filters = $this->filters($request);
        $ids = $this->ids($request);
        $member = empty($filters['member']) ? null : $this->member($filters['member'], $ids);
        $projects = DB::table('projects')->when($ids !== null, fn ($query) => $query->whereIn('id', $ids))->orderBy('name')->get(['id', 'name']);
        $agreements = $member ? $this->sales($member->id, $ids, $filters)->orderByDesc('id')->get(['id', 'sale_number']) : collect();
        $summary = $member ? $this->ledger->summary($member->id, $ids, $filters) : null;
        $canExport = $this->exportAllowed($request, $ids, $filters);
        return view('finance::admin.ledger.index', compact('filters', 'member', 'projects', 'agreements', 'summary', 'canExport'));
    }

    public function members(Request $request)
    {
        $request->validate(['search' => ['nullable', 'string', 'max:100']]);
        $ids = $this->ids($request);
        $query = DB::table('member_profiles');
        if ($ids !== null) $query->whereExists(fn ($query) => $query->selectRaw('1')->from('property_sales')->whereColumn('customer_profile_id', 'member_profiles.id')->whereIn('project_id', $ids));
        if ($request->filled('search')) {
            $search = '%'.$request->input('search').'%';
            $query->where(fn ($query) => $query->where('member_code', 'like', $search)->orWhere('full_name', 'like', $search));
        }
        return response()->json(['results' => $query->orderBy('full_name')->limit(100)->get(['id', 'member_code', 'full_name'])->map(fn ($row) =>
            ['id' => $row->id, 'text' => $row->full_name.' · '.$row->member_code])]);
    }

    public function data(Request $request)
    {
        $filters = $this->filters($request, true);
        $ids = $this->ids($request);
        $this->member($filters['member'], $ids);
        $paymentIds = $this->access->projectIds($request->user(), 'payments.view');
        $saleIds = $this->access->projectIds($request->user(), 'sales.view');
        return DataTables::of($this->ledger->rows($filters['member'], $ids, $filters))
            ->editColumn('entry_type', fn ($row) => ucfirst($row->entry_type))
            ->addColumn('actions', fn ($row) => view('finance::admin.ledger.actions', [
                'entry' => $row, 'viewPayment' => $paymentIds === null || in_array($row->project_id, $paymentIds, true),
                'viewSale' => $saleIds === null || in_array($row->project_id, $saleIds, true),
            ])->render())->rawColumns(['actions'])->toJson();
    }

    public function agreements(Request $request)
    {
        $filters = $this->filters($request, true);
        $this->member($filters['member'], $this->ids($request));
        return response()->json(['agreements' => $this->sales($filters['member'], $this->ids($request), $filters)
            ->orderByDesc('id')->get(['id', 'sale_number'])]);
    }

    public function export(Request $request)
    {
        $filters = $this->filters($request, true);
        $ids = $this->ids($request);
        $member = $this->member($filters['member'], $ids);
        abort_unless($this->exportAllowed($request, $ids, $filters), 403);
        $summary = $this->ledger->summary($member->id, $ids, $filters);
        $rows = $this->ledger->rows($member->id, $ids, $filters);
        if ($request->routeIs('admin.ledger.print')) {
            return view('finance::admin.ledger.print', ['member' => $member, 'summary' => $summary, 'filters' => $filters, 'rows' => $rows->get()]);
        }
        return response()->streamDownload(function () use ($member, $summary, $rows, $filters) {
            $file = fopen('php://output', 'w');
            fwrite($file, "\xEF\xBB\xBF");
            $safe = fn ($value) => preg_match('/^\s*[=+@\-]|^[\t\r\n]/u', (string) $value) ? "'".$value : $value;
            fputcsv($file, ['Member', $safe($member->full_name), $safe($member->member_code)]);
            fputcsv($file, ['Date range', $filters['from'] ?? 'Beginning', $filters['to'] ?? 'Latest']);
            fputcsv($file, ['Opening balance (BDT)', $summary->opening]);
            fputcsv($file, ['Date', 'Type', 'Reference', 'Agreement', 'Project', 'Property', 'Debit (BDT)', 'Credit (BDT)', 'Running balance (BDT)']);
            foreach ($rows->cursor() as $row) {
                fputcsv($file, [$row->entry_date, $row->entry_type, $safe($row->reference_number), $safe($row->sale_number),
                    $safe($row->project_name), $safe($row->property_code), $row->debit, $row->credit, $row->running_balance]);
            }
            fputcsv($file, ['Closing balance (BDT)', $summary->closing]);
            fclose($file);
        }, 'member-ledger-'.$member->id.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function filters(Request $request, bool $required = false): array
    {
        $data = $request->validate([
            'member' => [$required ? 'required' : 'nullable', 'integer', 'min:1'],
            'project' => ['nullable', 'integer', 'min:1'], 'agreement' => ['nullable', 'integer', 'min:1'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', ...($request->filled('from') ? ['after_or_equal:from'] : [])],
        ]);
        $ids = $this->ids($request);
        if (!empty($data['project'])) {
            abort_unless($ids === null || in_array((int) $data['project'], $ids, true), 403);
            abort_unless(DB::table('projects')->where('id', $data['project'])->exists(), 404);
        }
        if (!empty($data['agreement'])) {
            abort_unless(!empty($data['member']) && $this->sales($data['member'], $ids, $data)->where('id', $data['agreement'])->exists(), 404);
        }
        return $data;
    }

    private function member(int $member, ?array $ids): object
    {
        $query = DB::table('member_profiles')->where('id', $member);
        if ($ids !== null) $query->whereExists(fn ($query) => $query->selectRaw('1')->from('property_sales')->whereColumn('customer_profile_id', 'member_profiles.id')->whereIn('project_id', $ids));
        $record = $query->first(['id', 'member_code', 'full_name']);
        abort_if(!$record, 404);
        return $record;
    }

    private function sales(int $member, ?array $ids, array $filters)
    {
        return DB::table('property_sales')->where('customer_profile_id', $member)
            ->when($ids !== null, fn ($query) => $query->whereIn('project_id', $ids))
            ->when(!empty($filters['project']), fn ($query) => $query->where('project_id', $filters['project']));
    }

    private function ids(Request $request): ?array
    {
        return $this->access->projectIds($request->user(), 'ledger.view');
    }

    private function exportAllowed(Request $request, ?array $view, array $filters): bool
    {
        $export = $this->access->projectIds($request->user(), 'ledger.export');
        if ($export === null) return true;
        if (!empty($filters['project'])) return in_array((int) $filters['project'], $export, true);
        if ($view !== null) return array_diff($view, $export) === [];
        return false;
    }
}
