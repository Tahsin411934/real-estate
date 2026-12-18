<?php

namespace Modules\Ownership\Http\Controllers\Admin;

use Modules\AccessControl\Services\AdminAccess;
use Modules\Ownership\Services\PropertyOwnership;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class OwnershipController
{
    public function __construct(private AdminAccess $access, private PropertyOwnership $ownership) {}

    public function index(string $kind, Request $request)
    {
        PropertyOwnership::table($kind);
        $projects = $this->scope(DB::table('projects'), $request, 'id')->orderBy('name')->get(['id', 'name', 'total_land_shares']);
        $project = $request->validate(['project' => ['nullable', 'integer', 'min:1']])['project'] ?? null;
        if ($project) abort_unless($projects->contains('id', (int) $project), 404);
        $selected = $project ? $projects->firstWhere('id', (int) $project) : null;
        $allocated = $selected ? $this->ownership->projectAllocated($selected->id) : '0';
        $remaining = $selected ? PropertyOwnership::decimal(max(0,
            PropertyOwnership::units((string) ($selected->total_land_shares ?? '0')) - PropertyOwnership::units($allocated)
        )) : '0';
        $canManage = $selected && $this->canManage($request, $selected->id);
        return view('ownership::admin.ownership.index', compact('kind', 'projects', 'project', 'selected', 'allocated', 'remaining', 'canManage'));
    }

    public function data(string $kind, Request $request)
    {
        $table = PropertyOwnership::table($kind);
        $query = $this->sales($request)->leftJoin($table.' as record', 'record.sale_id', '=', 'sale.id')
            ->addSelect('record.id as record_id');
        if ($kind === 'shares') {
            $query->addSelect('record.quantity', 'record.allocated_on', 'record.deed_number', 'record.registered_on', 'record.registration_office');
        } else {
            $query->where('property.type', 'flat')->addSelect('record.allotment_number', 'record.allotted_on');
        }
        $project = $request->validate(['project' => ['nullable', 'integer', 'min:1']])['project'] ?? null;
        if ($project) $query->where('sale.project_id', $project);
        return DataTables::of($query)->addColumn('actions', function ($row) use ($kind, $request) {
            return view('ownership::admin.ownership.actions', [
                'kind' => $kind, 'sale' => $row, 'canManage' => $this->canManage($request, $row->project_id),
            ])->render();
        })->rawColumns(['actions'])->toJson();
    }

    public function capacity(string $kind, int $project, Request $request)
    {
        abort_unless($kind === 'shares', 404);
        $reference = $this->scope(DB::table('projects'), $request, 'id')->where('id', $project)->first();
        abort_if(!$reference, 404);
        abort_unless($this->canManage($request, $project), 403);
        $data = $request->validate([
            'total_land_shares' => ['required', 'numeric', 'decimal:0,4', 'min:0.0001', 'max:9999999999.9999'],
            'version' => ['required', 'string', 'size:64'],
        ]);
        DB::transaction(function () use ($project, $data, $request) {
            $record = DB::table('projects')->where('id', $project)->lockForUpdate()->first();
            abort_unless(hash_equals(hash('sha256', (string) $record->total_land_shares), $data['version']), 409,
                'Project share capacity changed. Refresh the page before saving.');
            $quantity = PropertyOwnership::units((string) $data['total_land_shares']);
            if ($quantity < PropertyOwnership::units($this->ownership->projectAllocated($project))) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'total_land_shares' => 'Total shares cannot be less than already allocated shares.',
                ]);
            }
            $total = PropertyOwnership::decimal($quantity);
            DB::table('projects')->where('id', $project)->update(['total_land_shares' => $total, 'updated_at' => now()]);
            DB::table('activity_logs')->insert([
                'actor_user_id' => $request->user()->id, 'project_id' => $project, 'action' => 'shares.capacity_updated',
                'subject_type' => 'project', 'subject_id' => $project,
                'metadata' => json_encode(['before' => $record->total_land_shares, 'after' => $total], JSON_THROW_ON_ERROR),
            ]);
        }, 3);
        return response()->json(['message' => 'Project share capacity saved.']);
    }

    public function edit(string $kind, int $sale, Request $request)
    {
        $reference = $this->sales($request)->where('sale.id', $sale)->first();
        abort_if(!$reference, 404);
        abort_unless($this->canManage($request, $reference->project_id), 403);
        abort_unless($kind !== 'allotments' || $reference->property_type === 'flat', 422);
        $record = DB::table(PropertyOwnership::table($kind))->where('sale_id', $sale)->first();
        return response()->json([
            'sale' => $reference, 'record' => $record, 'version' => $this->ownership->version($record),
            'update_url' => route('admin.ownership.store', [$kind, $sale]),
        ]);
    }

    public function store(string $kind, int $sale, Request $request)
    {
        PropertyOwnership::table($kind);
        $reference = $this->sales($request)->where('sale.id', $sale)->first();
        abort_if(!$reference, 404);
        abort_unless($this->canManage($request, $reference->project_id), 403);
        $today = now('Asia/Dhaka')->toDateString();
        $rules = [
            'version' => ['required', 'string', 'size:64'], 'notes' => ['nullable', 'string', 'max:2000'],
            ($kind === 'shares' ? 'allocated_on' : 'allotted_on') => ['required', 'date_format:Y-m-d', 'before_or_equal:'.$today],
        ];
        if ($kind === 'shares') $rules += [
            'quantity' => ['required', 'numeric', 'decimal:0,4', 'min:0.0001', 'max:9999999999.9999'],
            'deed_number' => ['nullable', 'required_with:registered_on,registration_office', 'string', 'max:100'],
            'registered_on' => ['nullable', 'required_with:deed_number,registration_office', 'date_format:Y-m-d', 'before_or_equal:'.$today],
            'registration_office' => ['nullable', 'required_with:deed_number,registered_on', 'string', 'max:180'],
        ];
        $data = $request->validate($rules);
        $id = $this->ownership->save($kind, $sale, $reference->project_id, $data, $request->user()->id);
        return response()->json(['id' => $id, 'message' => 'Record saved.']);
    }

    private function sales(Request $request): Builder
    {
        return $this->scope(DB::table('property_sales as sale'), $request, 'sale.project_id')
            ->join('projects as project', 'project.id', '=', 'sale.project_id')
            ->join('member_profiles as member', 'member.id', '=', 'sale.customer_profile_id')
            ->join('properties as property', 'property.id', '=', 'sale.property_id')
            ->select('sale.id', 'sale.project_id', 'sale.sale_number', 'sale.sold_at',
                'project.name as project_name', 'member.full_name as member_name', 'member.member_code',
                'property.code as property_code', 'property.type as property_type', 'property.land_share_quantity');
    }

    private function scope(Builder $query, Request $request, string $column): Builder
    {
        $ids = $this->access->projectIds($request->user(), 'ownership.view');
        return $ids === null ? $query : $query->whereIn($column, $ids);
    }

    private function canManage(Request $request, int $project): bool
    {
        $ids = $this->access->projectIds($request->user(), 'ownership.manage');
        return $ids === null || in_array($project, $ids, true);
    }
}
