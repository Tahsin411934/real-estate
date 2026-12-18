<?php

namespace Modules\Projects\Http\Controllers\Admin;

use Modules\AccessControl\Services\AdminAccess;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Illuminate\Validation\ValidationException;
use Modules\Projects\Support\Inventory;
use Yajra\DataTables\Facades\DataTables;

class InventoryController
{
    public function __construct(private AdminAccess $access) {}

    public function createBuilding(string $kind, Request $request): View
    {
        abort_unless($kind === 'buildings', 404);
        $projects = $this->scope(DB::table('projects'), $request, 'id')->orderBy('name')->get(['id', 'name'])
            ->filter(fn ($project) => $this->canManage($request, (int) $project->id));
        abort_if($projects->isEmpty(), 403);

        return view('projects::admin.building-create', compact('projects'));
    }

    public function storeBuilding(string $kind, Request $request): JsonResponse
    {
        return $this->saveBuilding($kind, $request);
    }

    public function editBuilding(string $kind, int $record, Request $request): View
    {
        abort_unless($kind === 'buildings', 404);
        $building = $this->scope(DB::table('buildings'), $request)->where('id', $record)->first();
        abort_if($building === null, 404);
        abort_unless($this->canManage($request, (int) $building->project_id), 403);
        $state = $this->buildingState($record);
        $allocatedPropertyIds = DB::table('land_share_allocations as allocation')
            ->join('property_sales as sale', 'sale.id', '=', 'allocation.sale_id')
            ->whereIn('sale.property_id', $state['units']->pluck('id'))->pluck('sale.property_id')->all();
        $projects = DB::table('projects')->where('id', $building->project_id)->get(['id', 'name']);
        $initial = [
            'building' => $building, 'version' => $this->version((object) $state),
            'floors' => $state['floors']->map(fn ($floor) => [
                'id' => $floor->id, 'level' => $floor->level, 'label' => $floor->label,
                'units' => $state['units']->where('building_floor_id', $floor->id)->map(fn ($unit) => [
                    'id' => $unit->id, 'code' => $unit->code, 'area_sqft' => $unit->area_sqft,
                    'bedrooms' => $unit->bedrooms, 'bathrooms' => $unit->bathrooms, 'asking_price' => $unit->asking_price, 'price_per_sqft' => $unit->price_per_sqft,
                    'land_share_quantity' => $unit->land_share_quantity,
                    'land_share_locked' => in_array($unit->id, $allocatedPropertyIds, true),
                ])->values(),
            ])->values(),
        ];

        return view('projects::admin.building-create', compact('projects', 'initial'));
    }

    public function updateBuilding(string $kind, int $record, Request $request): JsonResponse
    {
        return $this->saveBuilding($kind, $request, $record);
    }

    private function buildingState(int $building, bool $lock = false): array
    {
        $query = DB::table('building_floors')->where('building_id', $building)->orderBy('id');
        $floors = ($lock ? $query->lockForUpdate() : $query)->get();
        $query = DB::table('properties')->whereIn('building_floor_id', $floors->pluck('id'))->orderBy('id');
        $units = ($lock ? $query->lockForUpdate() : $query)->get();
        $record = DB::table('buildings')->where('id', $building)->first();

        return ['building' => $record, 'floors' => $floors, 'units' => $units];
    }

    private function saveBuilding(string $kind, Request $request, ?int $record = null): JsonResponse
    {
        abort_unless($kind === 'buildings', 404);
        $data = $request->validate([
            'project_id' => ['required', 'integer', Rule::exists('projects', 'id')],
            'code' => ['required', 'string', 'max:32'],
            'name' => ['required', 'string', 'max:160'],
            'version' => [$record === null ? 'prohibited' : 'required', 'string', 'size:64'],
            'floors' => ['present', 'array', 'list', 'min:'.($record === null ? 1 : 0), 'max:'.($record === null ? 30 : 300)],
            'floors.*' => ['required', 'array:id,level,label,units'],
            'floors.*.id' => [$record === null ? 'prohibited' : 'nullable', 'integer', 'min:1', 'distinct'],
            'floors.*.level' => ['required', 'integer', 'between:-20,200', 'distinct'],
            'floors.*.label' => ['required', 'string', 'max:80'],
            'floors.*.units' => ['present', 'array', 'list', 'min:'.($record === null ? 1 : 0), 'max:'.($record === null ? 12 : 100)],
            'floors.*.units.*' => ['required', 'array:id,code,area_sqft,bedrooms,bathrooms,asking_price,price_per_sqft,land_share_quantity'],
            'floors.*.units.*.price_per_sqft' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99', 'decimal:0,2'],
            'floors.*.units.*.id' => [$record === null ? 'prohibited' : 'nullable', 'integer', 'min:1', 'distinct'],
            'floors.*.units.*.code' => ['required', 'string', 'max:40', 'distinct'],
            'floors.*.units.*.area_sqft' => ['required', 'numeric', 'min:0.01', 'max:9999999999.99'],
            'floors.*.units.*.bedrooms' => ['nullable', 'integer', 'between:0,255'],
            'floors.*.units.*.bathrooms' => ['nullable', 'integer', 'between:0,255'],
            'floors.*.units.*.asking_price' => ['nullable', 'numeric', 'min:0', 'max:99999999999999.99'],
            'floors.*.units.*.land_share_quantity' => ['nullable', 'numeric', 'decimal:0,4', 'min:0.0001', 'max:9999999999.9999'],
        ]);
        abort_unless($this->canManage($request, (int) $data['project_id']), 403);
        try {
            $building = DB::transaction(function () use ($data, $request, $record) {
                $now = now();
                DB::table('projects')->where('id', $data['project_id'])->lockForUpdate()->first();
                if ($record !== null) {
                    $existing = $this->scope(DB::table('buildings'), $request)->where('id', $record)->lockForUpdate()->first();
                    abort_if($existing === null, 404);
                    abort_unless($this->canManage($request, (int) $existing->project_id), 403);
                    abort_unless((int) $existing->project_id === (int) $data['project_id'], 422, 'The building project cannot be changed.');
                    $state = $this->buildingState($record, true);
                    abort_unless(hash_equals($this->version((object) $state), $data['version']), 409, 'Building inventory has changed. Reload the page before saving.');
                    $floorIds = collect($data['floors'])->pluck('id')->filter()->map(fn ($id) => (int) $id)->sort()->values()->all();
                    $unitIds = collect($data['floors'])->flatMap(fn ($floor) => $floor['units'])->pluck('id')->filter()->map(fn ($id) => (int) $id)->sort()->values()->all();
                    abort_unless($floorIds === $state['floors']->pluck('id')->sort()->values()->all()
                        && $unitIds === $state['units']->pluck('id')->sort()->values()->all(), 422,
                        'All existing floors and units must be retained.');
                    $building = $record;
                    DB::table('buildings')->where('id', $record)->update([
                        'code' => $data['code'], 'name' => $data['name'], 'updated_at' => $now,
                    ]);
                } else {
                    $building = DB::table('buildings')->insertGetId([
                    'project_id' => $data['project_id'], 'code' => $data['code'], 'name' => $data['name'],
                    'created_at' => $now, 'updated_at' => $now,
                    ]);
                }
                $properties = [];
                foreach ($data['floors'] as $floor) {
                    $floorFields = [
                        'project_id' => $data['project_id'], 'building_id' => $building,
                        'level' => $floor['level'], 'label' => $floor['label'],
                        'updated_at' => $now,
                    ];
                    if (isset($floor['id'])) {
                        $floorId = $floor['id'];
                        DB::table('building_floors')->where('id', $floorId)->update($floorFields);
                    } else {
                        $floorId = DB::table('building_floors')->insertGetId($floorFields + ['created_at' => $now]);
                    }
                    foreach ($floor['units'] as $unit) {
                        $unit = \Modules\Projects\Services\PropertyPricing::apply($unit);
                        if (isset($unit['id'])) {
                            $original = $state['units']->firstWhere('id', $unit['id']);
                            if (!array_key_exists('price_per_sqft', $unit)) $unit['price_per_sqft'] = $original->price_per_sqft;
                            $unit = \Modules\Projects\Services\PropertyPricing::apply($unit);
                            if (array_key_exists('land_share_quantity', $unit)
                                && DB::table('land_share_allocations as allocation')->join('property_sales as sale', 'sale.id', '=', 'allocation.sale_id')
                                    ->where('sale.property_id', $original->id)->exists()) {
                                $before = $original->land_share_quantity;
                                $after = $unit['land_share_quantity'];
                                abort_unless(($before === null && $after === null) || ($before !== null && $after !== null
                                    && \Modules\Ownership\Services\PropertyOwnership::units((string) $before) === \Modules\Ownership\Services\PropertyOwnership::units((string) $after)), 422,
                                    'A flat with an allocated land share must retain its configured share quantity. Update the registry record separately.');
                            }
                            abort_unless((int) $original->building_floor_id === (int) $floorId, 422, 'Existing units must remain on their original floor.');
                            $unitId = $unit['id'];
                            unset($unit['id']);
                            DB::table('properties')->where('id', $unitId)->update($unit + ['updated_at' => $now]);
                            continue;
                        }
                        $properties[] = DB::table('properties')->insertGetId($unit + [
                            'project_id' => $data['project_id'], 'building_floor_id' => $floorId,
                            'type' => 'flat', 'status' => 'available',
                            'status_changed_by_user_id' => $request->user()->id,
                            'status_change_reason' => 'Building created with units',
                            'created_at' => $now, 'updated_at' => $now,
                        ]);
                    }
                }
                // SQL installations record initial history through a trigger.
                $recorded = DB::table('property_status_histories')->whereIn('property_id', $properties)->pluck('property_id')->all();
                $histories = [];
                foreach (array_diff($properties, $recorded) as $property) {
                    $histories[] = [
                        'property_id' => $property, 'from_status' => null, 'to_status' => 'available',
                        'changed_by_user_id' => $request->user()->id, 'reason' => 'Building created with units',
                    ];
                }
                if ($histories) DB::table('property_status_histories')->insert($histories);
                $this->logBuilding($request, $data['project_id'], $building, $record !== null);

                return $building;
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['code' => 'A building code or generated property code already exists in this project. Check the preview.']);
        }

        return response()->json([
            'id' => $building, 'message' => $record === null ? 'Building, floors and units created.' : 'Building inventory updated.',
            'redirect' => route('admin.inventory.index', 'buildings'),
        ], $record === null ? 201 : 200);
    }

    private function logBuilding(Request $request, int $project, int $building, bool $updated): void
    {
        DB::table('activity_logs')->insert([
            'actor_user_id' => $request->user()->id, 'project_id' => $project,
            'action' => $updated ? 'inventory.building.updated-with-units' : 'inventory.building.created-with-units', 'subject_type' => 'buildings', 'subject_id' => $building,
        ]);
    }

    public function index(string $kind, Request $request): View
    {
        $definition = Inventory::definition($kind);
        $projects = $this->scope(DB::table('projects'), $request, 'id')->orderBy('name')->get(['id', 'name']);

        return view('projects::admin.inventory', compact('kind', 'definition', 'projects'));
    }

    public function data(string $kind, Request $request): JsonResponse
    {
        $definition = Inventory::definition($kind);
        $table = $definition['table'];
        $query = DB::table($table.' as stock');
        if ($kind === 'history') {
            $query->join('properties as property', 'property.id', '=', 'stock.property_id');
            $projectColumn = 'property.project_id';
        } else {
            $projectColumn = 'stock.project_id';
        }
        $this->scope($query, $request, $projectColumn);
        $query->join('projects as project', 'project.id', '=', $projectColumn);
        $query->select('stock.*', 'project.name as project_name');
        if ($kind === 'history') {
            $query->addSelect('property.code as property_code');
        }
        if ($kind === 'floors') {
            $query->join('buildings as building', 'building.id', '=', 'stock.building_id')
                ->addSelect('building.name as building_name')
                ->selectSub(DB::table('properties')->selectRaw('COUNT(*)')->whereColumn('building_floor_id', 'stock.id'), 'unit_count');
        }
        if (in_array($kind, ['properties', 'availability'], true)) {
            $query->leftJoin('building_floors as floor', 'floor.id', '=', 'stock.building_floor_id')
                ->leftJoin('buildings as building', 'building.id', '=', 'floor.building_id')
                ->addSelect('floor.label as floor_label', 'building.name as building_name');
        }
        if ($request->filled('project')) {
            $query->where($projectColumn, $request->integer('project'));
        }

        $editable = $definition['fields'] !== [];
        return DataTables::of($query)->addColumn('actions', function ($row) use ($kind, $request, $editable) {
            if (! $editable || ! $this->canManage($request, (int) $row->project_id)) return '';

            return view('components.action-btn', [
                'editUrl' => $kind === 'buildings' ? route('admin.inventory.building-edit', [$kind, $row->id]) : route('admin.inventory.edit', [$kind, $row->id]),
                'editDialog' => $kind === 'buildings' ? null : 'inventory-drawer',
                'editLabel' => $kind === 'buildings' ? 'Edit building '.$row->code : 'Edit '.($kind === 'floors' ? 'floor '.$row->label : 'property '.$row->code),
            ])->render();
        })->rawColumns(['actions'])->toJson();
    }

    public function options(string $kind, Request $request): JsonResponse
    {
        Inventory::definition($kind);
        $project = $request->integer('project');
        abort_unless($this->canManage($request, $project), 403);
        $buildings = DB::table('buildings')->where('project_id', $project)->orderBy('name')->get(['id', 'name']);
        $floors = DB::table('building_floors')->where('project_id', $project)->orderBy('level')->get(['id', 'building_id', 'label']);

        return response()->json(compact('buildings', 'floors'));
    }

    public function edit(string $kind, int $record, Request $request): JsonResponse
    {
        $definition = Inventory::definition($kind);
        abort_if($definition['fields'] === [], 404);
        $row = $this->scope(DB::table($definition['table']), $request)->where('id', $record)->first();
        abort_if($row === null, 404);
        abort_unless($this->canManage($request, (int) $row->project_id), 403);

        return response()->json(['data' => $row, 'version' => $this->version($row)]);
    }

    public function store(string $kind, Request $request): JsonResponse
    {
        return $this->save($kind, $request);
    }

    public function update(string $kind, int $record, Request $request): JsonResponse
    {
        return $this->save($kind, $request, $record);
    }

    private function save(string $kind, Request $request, ?int $id = null): JsonResponse
    {
        $definition = Inventory::definition($kind);
        abort_if($definition['fields'] === [], 404);
        $data = $request->validate($this->rules($kind, $request, $id));
        abort_unless($this->canManage($request, (int) $data['project_id']), 403);
        $fields = array_intersect_key($data, array_flip($definition['fields']));
        if ($kind === 'properties') $fields = \Modules\Projects\Services\PropertyPricing::apply($fields);
        if ($kind === 'properties' && $fields['type'] === 'land') {
            $fields['building_floor_id'] = $fields['bedrooms'] = $fields['bathrooms'] = null;
        }
        try {
            $id = DB::transaction(function () use ($definition, $fields, $id, $request, $kind) {
                $query = DB::table($definition['table']);
                if ($id !== null) {
                    $row = $this->scope(clone $query, $request)->where('id', $id)->lockForUpdate()->first();
                    abort_if($row === null, 404);
                    abort_unless($this->canManage($request, (int) $row->project_id), 403);
                    abort_unless(hash_equals($this->version($row), $request->input('version')), 409,
                        'This record has changed. Reopen it before saving.');
                    // Moving an existing record could invalidate its descendants or contracts.
                    abort_if((int) $row->project_id !== (int) $fields['project_id'], 422, 'The project cannot be changed.');
                    if ($kind === 'floors') {
                        abort_if((int) $row->building_id !== (int) $fields['building_id'], 422, 'The building cannot be changed.');
                    }
                    if ($kind === 'properties') {
                        abort_if($row->type !== $fields['type'], 422, 'The property type cannot be changed.');
                        if (!array_key_exists('price_per_sqft', $fields)) $fields['price_per_sqft'] = $row->price_per_sqft;
                        $fields = \Modules\Projects\Services\PropertyPricing::apply($fields);
                    }
                    $query->where('id', $id)->update($fields + ['updated_at' => now()]);
                } else {
                    $initialStatus = $kind === 'properties' ? [
                        'status_changed_by_user_id' => $request->user()->id,
                        'status_change_reason' => 'Property created',
                    ] : [];
                    $id = $query->insertGetId($fields + $initialStatus + ['created_at' => now(), 'updated_at' => now()]);
                    if ($kind === 'properties') {
                        // database.sql installations already record this through a trigger.
                        $history = DB::table('property_status_histories')->where('property_id', $id);
                        if (! $history->exists()) {
                            DB::table('property_status_histories')->insert([
                                'property_id' => $id, 'from_status' => null, 'to_status' => 'available',
                                'changed_by_user_id' => $request->user()->id, 'reason' => 'Property created',
                            ]);
                        }
                    }
                }
                DB::table('activity_logs')->insert([
                    'actor_user_id' => $request->user()->id, 'project_id' => $fields['project_id'],
                    'action' => 'inventory.'.$kind.'.saved', 'subject_type' => $definition['table'], 'subject_id' => $id,
                ]);
                return $id;
            }, 3);
        } catch (UniqueConstraintViolationException) {
            return response()->json(['message' => 'That code or floor level already exists in this parent.'], 409);
        }

        return response()->json(['id' => $id, 'message' => 'Inventory saved.']);
    }

    private function rules(string $kind, Request $request, ?int $id): array
    {
        $rules = [
            'project_id' => ['required', 'integer', Rule::exists('projects', 'id')],
            'version' => [$id === null ? 'prohibited' : 'required', 'string', 'size:64'],
        ];
        return $rules + match ($kind) {
            'buildings' => ['code' => ['required', 'string', 'max:32'], 'name' => ['required', 'string', 'max:160']],
            'floors' => [
                'building_id' => ['required', 'integer', Rule::exists('buildings', 'id')->where('project_id', $request->integer('project_id'))],
                'level' => ['required', 'integer', 'between:-20,200'], 'label' => ['required', 'string', 'max:80'],
            ],
            'properties' => [
                'price_per_sqft' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99', 'decimal:0,2'],
                'code' => ['required', 'string', 'max:40'], 'type' => ['required', Rule::in(['land', 'flat'])],
                'building_floor_id' => ['required_if:type,flat', 'nullable', 'integer', Rule::exists('building_floors', 'id')->where('project_id', $request->integer('project_id'))],
                'area_sqft' => ['required', 'numeric', 'min:0.01', 'max:9999999999.99'],
                'bedrooms' => ['nullable', 'integer', 'between:0,255'],
                'bathrooms' => ['nullable', 'integer', 'between:0,255'],
                'asking_price' => ['nullable', 'numeric', 'min:0', 'max:99999999999999.99'],
            ],
        };
    }

    private function scope(Builder $query, Request $request, string $column = 'project_id'): Builder
    {
        $ids = $this->access->projectIds($request->user(), 'inventory.view');
        return $ids === null ? $query : $query->whereIn($column, $ids);
    }

    private function canManage(Request $request, int $project): bool
    {
        foreach (['inventory.view', 'inventory.manage'] as $permission) {
            $ids = $this->access->projectIds($request->user(), $permission);
            if ($ids !== null && ! in_array($project, $ids, true)) return false;
        }
        return true;
    }

    private function version(object $row): string
    {
        return hash('sha256', json_encode($row, JSON_THROW_ON_ERROR));
    }
}
