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
        $materials = $this->scope(DB::table('materials'),$request)->where('is_active', true)->when($request->filled('project'),fn ($q)=>$q->where('project_id',$request->project))->orderBy('name')->get();
        $catalogProjects=$this->scope(DB::table('projects'),$request,'id','catalog')->orderBy('name')->get(['id','name']);
        $catalog = $catalogProjects->isNotEmpty();
        $can = fn (string $action, int $project) => ($ids = $this->access->projectIds($request->user(), 'materials.'.$action)) === null || in_array($project, $ids);
        $requestProjects = $projects->filter(fn ($p) => $can('request', (int) $p->id));
        $receiptProjects = $projects->filter(fn ($p) => $can('receive', (int) $p->id));
        $issueItems = $kind === 'transactions' ? $this->issueItems($request) : collect();
        return view('materials::index', compact('kind', 'projects', 'materials', 'catalog', 'catalogProjects', 'requestProjects', 'receiptProjects', 'issueItems'));
    }

    private function issueItems(Request $request)
    {
        return $this->scope(DB::table('material_requisition_items as i'), $request, 'i.project_id', 'issue')
            ->join('material_requisitions as r', 'r.id', '=', 'i.requisition_id')->join('materials as m', 'm.id', '=', 'i.material_id')
            ->join('projects as p', 'p.id', '=', 'i.project_id')->whereIn('r.status', ['approved', 'partially_issued'])
            ->whereColumn('i.issued_qty', '<', 'i.requested_qty')
            ->when($request->filled('project'), fn ($q) => $q->where('i.project_id', $request->project))
            ->when($request->filled('requisition'), fn ($q) => $q->where('r.id', $request->requisition))
            ->orderBy('r.id')->get(['i.*', 'r.requisition_number', 'm.name', 'm.unit_code', 'p.name as project_name']);
    }

    public function issueOptions(Request $request)
    {
        $request->validate(['project' => ['nullable', 'integer', 'min:1'], 'requisition' => ['nullable', 'integer', 'min:1']]);
        if ($request->filled('project')) $this->inventory->authorize($request->user(), (int) $request->project, 'view');
        return response()->json(['items' => $this->issueItems($request)->map(fn ($item) => ['id' => $item->id,
            'label' => $item->project_name.' · '.$item->requisition_number.' · '.$item->name.' · '.MaterialInventory::decimal(MaterialInventory::units($item->requested_qty) - MaterialInventory::units($item->issued_qty)).' '.$item->unit_code.' remaining'])]);
    }

    public function data(string $kind, Request $request)
    {
        if ($kind === 'approvals') abort_unless($this->access->projectIds($request->user(), 'materials.approve') !== [], 403);
        $request->validate(['project' => ['nullable', 'integer', 'min:1']]);
        if ($request->filled('project')) $this->inventory->authorize($request->user(), (int) $request->project, 'view');
        if ($kind === 'catalog') {
            $query=$this->scope(DB::table('materials as m'),$request,'m.project_id')->join('projects as p','p.id','=','m.project_id')->select('m.*','p.name as project_name');
            if($request->filled('project'))$query->where('m.project_id',$request->project);
            return DataTables::query($query)
                ->editColumn('is_active', fn ($row) => view('components.admin.status-badge', ['active' => (bool) $row->is_active])->render())
                ->filterColumn('m.is_active', fn ($query, $keyword) => $query->whereRaw("CASE WHEN m.is_active = 1 THEN 'Active' ELSE 'Inactive' END LIKE ?", ['%'.$keyword.'%']))
                ->addColumn('actions', function ($row) use ($request) {
                $ids=$this->access->projectIds($request->user(),'materials.catalog');
                if ($ids!==null && !in_array((int)$row->project_id,$ids,true)) return '';
                return view('components.action-btn', ['editUrl' => route('admin.materials.catalog.edit', $row->id),
                    'editDialog' => 'material-catalog-drawer', 'editLabel' => 'Edit material '.$row->code])->render();
            })->rawColumns(['actions', 'is_active'])->toJson();
        }
        if (in_array($kind, ['requisitions', 'approvals'])) {
            $query = $this->scope(DB::table('material_requisitions as r'), $request, 'r.project_id', $kind === 'approvals' ? 'approve' : 'view')
                ->join('projects as p', 'p.id', '=', 'r.project_id')->leftJoin('users as u', 'u.id', '=', 'r.requested_by_user_id')
                ->select('r.*', 'p.name as project_name', 'u.name as requester');
            if ($kind === 'approvals') $query->where('r.status', 'submitted');
            if ($request->filled('project')) $query->where('r.project_id', $request->project);
            return DataTables::query($query)->addColumn('actions', function ($r) use ($request) {
                $ids = $this->access->projectIds($request->user(), 'materials.request');
                $editable = $r->status === 'draft' && ($ids === null || in_array((int) $r->project_id, $ids, true));
                return view('components.action-btn', ['viewUrl' => route('admin.materials.requisitions.show', $r->id),
                    'editUrl' => $editable ? route('admin.materials.requisitions.edit', $r->id) : null,
                    'editDialog' => 'material-requisition-drawer', 'editLabel' => 'Edit draft '.$r->requisition_number])->render();
            })->rawColumns(['actions'])->toJson();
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

    public function editMaterial(int $material, Request $request)
    {
        abort_unless($this->access->projectIds($request->user(),'materials.catalog')!==[],403);
        $data = $this->scope(DB::table('materials'),$request,'project_id','catalog')->where('id', $material)->first();
        abort_unless($data, 404);
        return response()->json(['data' => (array)$data+['valuation_rate'=>$data->valuation_rate_minor===null ? null : number_format($data->valuation_rate_minor/100,2,'.','')], 'version' => hash('sha256', json_encode($data, JSON_THROW_ON_ERROR)),
            'unit_locked' => DB::table('project_material_stocks')->where('material_id', $material)->exists() || DB::table('material_requisition_items')->where('material_id', $material)->exists(),
            'update_url' => route('admin.materials.catalog.update', $material)]);
    }

    public function saveMaterial(Request $request, ?int $material = null)
    {
        abort_unless($this->access->projectIds($request->user(),'materials.catalog')!==[],403);
        $record=$material ? $this->scope(DB::table('materials'),$request,'project_id','catalog')->where('id',$material)->first() : null;
        if($material)abort_unless($record,404);
        if(!$request->filled('project_id') && $record)$request->merge(['project_id'=>$record->project_id]);
        $projectData=$request->validate(['project_id'=>['required','integer',Rule::exists('projects','id')]]);
        $project=(int)$projectData['project_id'];
        if($record && $request->filled('project_id') && $project!==(int)$record->project_id)throw ValidationException::withMessages(['project_id'=>'An existing material cannot move between projects.']);
        $this->inventory->authorize($request->user(),$project,'view');
        $this->inventory->authorize($request->user(),$project,'catalog');
        $request->merge(['project_id'=>$project]);
        $data = $request->validate([
            'project_id'=>['required','integer',Rule::exists('projects','id')],
            'code' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9_-]+$/', Rule::unique('materials')->where('project_id',$project)->ignore($material)],
            'name' => ['required', 'string', 'max:160'], 'unit_code' => ['required', Rule::in(['bag', 'kg', 'ton', 'cft', 'sqft', 'pcs', 'litre', 'm', 'm3'])],
            'is_active' => ['required', 'boolean'],
            'valuation_rate'=>['nullable','regex:/^[0-9]{1,7}(?:\.[0-9]{1,2})?$/'],
            'reorder_level'=>['nullable','numeric','decimal:0,3','min:0','max:9999999999999.999'],
            'version' => [$material ? 'required' : 'prohibited', 'string', 'size:64'],
        ]);
        $version = $data['version'] ?? null;
        if(array_key_exists('valuation_rate',$data)) {
            $data['valuation_rate_minor']=$data['valuation_rate']===null ? null : app(\Modules\Finance\Services\InstallmentSchedule::class)->cents($data['valuation_rate']);
            unset($data['valuation_rate']);
        }
        unset($data['version']);
        try { DB::transaction(function () use ($data, $material, $version) {
            if ($material) {
                $row = DB::table('materials')->where('id', $material)->lockForUpdate()->first();
                abort_unless($row, 404);
                if ($version) abort_unless(hash_equals(hash('sha256', json_encode($row, JSON_THROW_ON_ERROR)), $version), 409, 'This material has changed. Close and reopen the drawer before saving.');
                if ($row->unit_code !== $data['unit_code'] && (DB::table('project_material_stocks')->where('material_id', $material)->exists()
                    || DB::table('material_requisition_items')->where('material_id', $material)->exists())) {
                    throw ValidationException::withMessages(['unit_code' => 'The unit cannot change after a material is used. Create a separate catalog entry for a different unit.']);
                }
                DB::table('materials')->where('id', $material)->update($data + ['updated_at' => now()]);
            } else DB::table('materials')->insert($data + ['created_at' => now(), 'updated_at' => now()]);
        }, 3); } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['code'=>'This project already has a material with that code.']);
        }
        return $request->expectsJson() ? response()->json(['message' => 'Material catalog saved.']) : back()->with('material_success', 'Material catalog saved.');
    }

    public function storeRequisition(Request $request)
    {
        $data = $request->validate($this->requisitionRules());
        try { $id = $this->inventory->createRequisition($data, $request->user()); }
        catch (UniqueConstraintViolationException $e) { throw ValidationException::withMessages(['requisition_number' => 'This project already has a requisition with that number.']); }
        if ($request->expectsJson()) return response()->json(['id' => $id, 'message' => 'Draft requisition created.']);
        return redirect()->route('admin.materials.requisitions.show', $id)->with('material_success', 'Draft created. Review the materials and submit for approval.');
    }

    private function requisitionRules(bool $editing = false): array
    {
        return [
            'project_id' => ['required', 'integer', 'min:1'], 'requisition_number' => ['required', 'string', 'max:40'],
            'needed_on' => ['nullable', 'date_format:Y-m-d'], 'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1', 'max:50'], 'items.*.material_id' => ['required', 'integer', 'distinct'],
            'items.*.quantity' => ['required', 'regex:/^\d{1,13}(\.\d{1,3})?$/'],
            'version' => [$editing ? 'required' : 'prohibited', 'string', 'size:64'],
        ];
    }

    public function editRequisition(int $requisition, Request $request)
    {
        return DB::transaction(function () use ($requisition, $request) {
            $header = DB::table('material_requisitions')->where('id', $requisition)->lockForUpdate()->first();
            abort_unless($header, 404);
            $this->inventory->authorize($request->user(), (int) $header->project_id, 'view');
            $this->inventory->authorize($request->user(), (int) $header->project_id, 'request');
            abort_unless($header->status === 'draft', 409, 'Only draft requisitions can be edited.');
            $items = DB::table('material_requisition_items as i')->join('materials as m', 'm.id', '=', 'i.material_id')->where('i.requisition_id', $requisition)
                ->orderBy('i.id')->get(['i.material_id', 'i.requested_qty as quantity', 'm.name', 'm.unit_code']);
            return response()->json(['data' => $header, 'items' => $items, 'version' => $this->inventory->requisitionVersion($header),
                'update_url' => route('admin.materials.requisitions.update', $requisition)]);
        });
    }

    public function updateRequisition(int $requisition, Request $request)
    {
        $data = $request->validate($this->requisitionRules(true));
        try { $this->inventory->updateDraft($requisition, $data, $request->user()); }
        catch (UniqueConstraintViolationException $e) { throw ValidationException::withMessages(['requisition_number' => 'This project already has a requisition with that number.']); }
        return $request->expectsJson() ? response()->json(['message' => 'Draft requisition updated.']) : back()->with('material_success', 'Draft requisition updated.');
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
        $materials = DB::table('materials')->where('project_id',$header->project_id)->where('is_active', true)->orderBy('name')->get();
        $requestProjects = DB::table('projects')->where('id', $header->project_id)->get(['id', 'name']);
        $issueItems = $items->filter(fn ($item) => MaterialInventory::units($item->requested_qty) > MaterialInventory::units($item->issued_qty))
            ->map(function ($item) use ($header) { $item->project_name = $header->project_name; $item->requisition_number = $header->requisition_number; return $item; });
        return view('materials::show', compact('header', 'items', 'movements', 'can', 'materials', 'requestProjects', 'issueItems'));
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
        return $request->expectsJson() ? response()->json(['message' => 'Stock received and project balance updated.']) : back()->with('material_success', 'Stock received and project balance updated.');
    }

    public function issue(Request $request)
    {
        $data = $request->validate($this->movementRules() + ['requisition_item_id' => ['required', 'integer', 'min:1']]);
        try { $this->inventory->issue($data, $request->user()); }
        catch (UniqueConstraintViolationException $e) { throw ValidationException::withMessages(['movement_number' => 'This movement reference already exists in this project. Check history before recording it again.']); }
        return $request->expectsJson() ? response()->json(['message' => 'Material issued and requisition balance updated.']) : back()->with('material_success', 'Material issued and requisition balance updated.');
    }

    private function movementRules(): array
    {
        return ['movement_number' => ['required', 'string', 'max:48'], 'quantity' => ['required', 'regex:/^\d{1,13}(\.\d{1,3})?$/'], 'note' => ['nullable', 'string', 'max:255']];
    }
}
