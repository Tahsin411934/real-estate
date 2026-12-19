<?php

namespace Modules\Materials\Http\Controllers;

use Illuminate\Database\Query\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Modules\AccessControl\Services\AdminAccess;
use Modules\Materials\Services\MaterialInventory;
use Yajra\DataTables\Facades\DataTables;

class MaterialsController
{
    public const TITLES = ['catalog' => 'Material Catalog', 'stock' => 'Project Stock', 'requisitions' => 'Material Requisitions',
        'approvals' => 'Requisition Approvals', 'transactions' => 'Stock Receipts & Issues', 'movements' => 'Stock Movement History'];

    public function __construct(private AdminAccess $access, private MaterialInventory $inventory) {}

    private function scope(Builder $query, Request $request, string $column = 'project_id', string $permission = 'view'): Builder
    {
        $ids = $this->access->projectIds($request->user(), 'materials.'.$permission);
        if ($ids !== null) $query->whereIn($column, $ids);
        if ($permission !== 'view') {
            $viewIds = $this->access->projectIds($request->user(), 'materials.view');
            if ($viewIds !== null) $query->whereIn($column, $viewIds);
        }
        return $query;
    }

    public function index(string $kind, Request $request)
    {
        if ($kind === 'approvals') abort_unless($this->access->projectIds($request->user(), 'materials.approve') !== [], 403);
        $request->validate(['project' => ['nullable', 'integer', 'min:1']]);
        if ($request->filled('project')) $this->inventory->authorize($request->user(), (int) $request->project, 'view');
        $permission = $kind === 'approvals' ? 'approve' : 'view';
        $projects = $this->scope(DB::table('projects'), $request, 'id', $permission)->orderBy('name')->get(['id', 'name']);
        $materials = DB::table('materials')->where('is_active', true)->orderBy('name')->get();
        $catalog = $this->access->hasGlobal($request->user(), 'materials.catalog');
        $can = fn (string $action, int $project) => ($ids = $this->access->projectIds($request->user(), 'materials.'.$action)) === null || in_array($project, $ids);
        $requestProjects = $projects->filter(fn ($p) => $can('request', (int) $p->id));
        $receiptProjects = $projects->filter(fn ($p) => $can('receive', (int) $p->id));
        $issueItems = $kind === 'transactions' ? $this->scope(DB::table('material_requisition_items as i'), $request, 'i.project_id', 'issue')
            ->join('material_requisitions as r', 'r.id', '=', 'i.requisition_id')->join('materials as m', 'm.id', '=', 'i.material_id')
            ->join('projects as p', 'p.id', '=', 'i.project_id')->whereIn('r.status', ['approved', 'partially_issued'])
            ->whereColumn('i.issued_qty', '<', 'i.requested_qty')
            ->when($request->filled('project'), fn ($q) => $q->where('i.project_id', $request->project))
            ->orderBy('r.id')->get(['i.*', 'r.requisition_number', 'm.name', 'm.unit_code', 'p.name as project_name']) : collect();
        return view('materials::index', compact('kind', 'projects', 'materials', 'catalog', 'requestProjects', 'receiptProjects', 'issueItems'));
    }

    public function data(string $kind, Request $request)
    {
        if ($kind === 'approvals') abort_unless($this->access->projectIds($request->user(), 'materials.approve') !== [], 403);
        $request->validate(['project' => ['nullable', 'integer', 'min:1']]);
        if ($request->filled('project')) $this->inventory->authorize($request->user(), (int) $request->project, 'view');
        if ($kind === 'catalog') {
            return DataTables::query(DB::table('materials'))->addColumn('actions', function ($row) use ($request) {
                if (!$this->access->hasGlobal($request->user(), 'materials.catalog')) return '';
                $json = e(json_encode($row, JSON_THROW_ON_ERROR));
                return '<button type="button" class="row-action-btn" data-edit-material="'.$json.'">Edit</button>';
            })->rawColumns(['actions'])->toJson();
        }
        if (in_array($kind, ['requisitions', 'approvals'])) {
            $query = $this->scope(DB::table('material_requisitions as r'), $request, 'r.project_id', $kind === 'approvals' ? 'approve' : 'view')
                ->join('projects as p', 'p.id', '=', 'r.project_id')->leftJoin('users as u', 'u.id', '=', 'r.requested_by_user_id')
                ->select('r.*', 'p.name as project_name', 'u.name as requester');
            if ($kind === 'approvals') $query->where('r.status', 'submitted');
            if ($request->filled('project')) $query->where('r.project_id', $request->project);
            return DataTables::query($query)->addColumn('actions', fn ($r) => '<a class="row-action-btn" href="'.e(route('admin.materials.requisitions.show', $r->id)).'">View details</a>')->rawColumns(['actions'])->toJson();
        }
        $stock = $kind === 'stock';
        $table = $stock ? 'project_material_stocks' : 'material_stock_movements';
        $query = $this->scope(DB::table($table.' as s'), $request, 's.project_id')
            ->join('projects as p', 'p.id', '=', 's.project_id')->join('materials as m', 'm.id', '=', 's.material_id')
            ->select('s.*', 'p.name as project_name', 'm.name as material_name', 'm.code as material_code', 'm.unit_code');
        if (!$stock) $query->leftJoin('users as u', 'u.id', '=', 's.recorded_by_user_id')->addSelect('u.name as recorded_by');
        if ($request->filled('project')) $query->where('s.project_id', $request->project);
        return DataTables::query($query)->toJson();
    }

    public function saveMaterial(Request $request, ?int $material = null)
    {
        abort_unless($this->access->hasGlobal($request->user(), 'materials.catalog'), 403);
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9_-]+$/', Rule::unique('materials')->ignore($material)],
            'name' => ['required', 'string', 'max:160'], 'unit_code' => ['required', Rule::in(['bag', 'kg', 'ton', 'cft', 'sqft', 'pcs', 'litre', 'm', 'm3'])],
            'is_active' => ['required', 'boolean'],
        ]);
        DB::transaction(function () use ($data, $material) {
            if ($material) {
                $row = DB::table('materials')->where('id', $material)->lockForUpdate()->first();
                abort_unless($row, 404);
                if ($row->unit_code !== $data['unit_code'] && (DB::table('project_material_stocks')->where('material_id', $material)->exists()
                    || DB::table('material_requisition_items')->where('material_id', $material)->exists())) {
                    throw ValidationException::withMessages(['unit_code' => 'The unit cannot change after a material is used. Create a separate catalog entry for a different unit.']);
                }
                DB::table('materials')->where('id', $material)->update($data + ['updated_at' => now()]);
            } else DB::table('materials')->insert($data + ['created_at' => now(), 'updated_at' => now()]);
        }, 3);
        return back()->with('material_success', 'Material catalog saved.');
    }

    public function storeRequisition(Request $request)
    {
        $data = $request->validate([
            'project_id' => ['required', 'integer', 'min:1'], 'requisition_number' => ['required', 'string', 'max:40'],
            'needed_on' => ['nullable', 'date_format:Y-m-d'], 'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1', 'max:50'], 'items.*.material_id' => ['required', 'integer', 'distinct'],
            'items.*.quantity' => ['required', 'regex:/^\d{1,13}(\.\d{1,3})?$/'],
        ]);
        try { $id = $this->inventory->createRequisition($data, $request->user()); }
        catch (UniqueConstraintViolationException $e) { throw ValidationException::withMessages(['requisition_number' => 'This project already has a requisition with that number.']); }
        return redirect()->route('admin.materials.requisitions.show', $id)->with('material_success', 'Draft created. Review the materials and submit for approval.');
    }

    public function show(int $requisition, Request $request)
    {
        $header = DB::table('material_requisitions as r')->join('projects as p', 'p.id', '=', 'r.project_id')
            ->leftJoin('users as requester', 'requester.id', '=', 'r.requested_by_user_id')->leftJoin('users as decider', 'decider.id', '=', 'r.decided_by_user_id')
            ->where('r.id', $requisition)->first(['r.*', 'p.name as project_name', 'requester.name as requester_name', 'decider.name as decider_name']);
        abort_unless($header, 404);
        $this->inventory->authorize($request->user(), (int) $header->project_id, 'view');
        $items = DB::table('material_requisition_items as i')->join('materials as m', 'm.id', '=', 'i.material_id')
            ->leftJoin('project_material_stocks as s', fn ($j) => $j->on('s.project_id', '=', 'i.project_id')->on('s.material_id', '=', 'i.material_id'))
            ->where('i.requisition_id', $requisition)->orderBy('i.id')->get(['i.*', 'm.name', 'm.code', 'm.unit_code', 's.on_hand_qty']);
        $movements = DB::table('material_stock_movements as s')->join('material_requisition_items as i', 'i.id', '=', 's.requisition_item_id')
            ->join('materials as m', 'm.id', '=', 's.material_id')->leftJoin('users as u', 'u.id', '=', 's.recorded_by_user_id')
            ->where('i.requisition_id', $requisition)->orderByDesc('s.id')->get(['s.*', 'm.name', 'm.unit_code', 'u.name as recorded_by']);
        $can = fn (string $action) => ($ids = $this->access->projectIds($request->user(), 'materials.'.$action)) === null || in_array((int) $header->project_id, $ids);
        return view('materials::show', compact('header', 'items', 'movements', 'can'));
    }

    public function transition(int $requisition, string $action, Request $request)
    {
        $data = $request->validate(['decision_note' => ['nullable', 'string', 'max:255']]);
        $this->inventory->transition($requisition, $action, $data['decision_note'] ?? null, $request->user());
        return back()->with('material_success', 'Requisition '.['submit' => 'submitted for approval', 'approve' => 'approved', 'reject' => 'rejected'][$action].'.');
    }

    public function receipt(Request $request)
    {
        $data = $request->validate($this->movementRules() + ['project_id' => ['required', 'integer', 'min:1'], 'material_id' => ['required', 'integer', 'min:1']]);
        try { $this->inventory->receive($data, $request->user()); }
        catch (UniqueConstraintViolationException $e) { throw ValidationException::withMessages(['movement_number' => 'This movement reference already exists in this project. Check history before recording it again.']); }
        return back()->with('material_success', 'Stock received and project balance updated.');
    }

    public function issue(Request $request)
    {
        $data = $request->validate($this->movementRules() + ['requisition_item_id' => ['required', 'integer', 'min:1']]);
        try { $this->inventory->issue($data, $request->user()); }
        catch (UniqueConstraintViolationException $e) { throw ValidationException::withMessages(['movement_number' => 'This movement reference already exists in this project. Check history before recording it again.']); }
        return back()->with('material_success', 'Material issued and requisition balance updated.');
    }

    private function movementRules(): array
    {
        return ['movement_number' => ['required', 'string', 'max:48'], 'quantity' => ['required', 'regex:/^\d{1,13}(\.\d{1,3})?$/'], 'note' => ['nullable', 'string', 'max:255']];
    }
}
