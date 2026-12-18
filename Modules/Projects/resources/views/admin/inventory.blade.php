@php
    $columns = [['label' => 'Project', 'data' => 'project_name', 'name' => 'project.name']];
    $columns = array_merge($columns, match ($kind) {
        'buildings' => [
            ['label' => 'Code', 'data' => 'code', 'name' => 'stock.code'],
            ['label' => 'Building', 'data' => 'name', 'name' => 'stock.name'],
        ],
        'floors' => [
            ['label' => 'Building', 'data' => 'building_name', 'name' => 'building.name'],
            ['label' => 'Level', 'data' => 'level', 'name' => 'stock.level'],
            ['label' => 'Floor', 'data' => 'label', 'name' => 'stock.label'],
            ['label' => 'Units', 'data' => 'unit_count', 'searchable' => false, 'orderable' => false],
        ],
        'history' => [
            ['label' => 'Property', 'data' => 'property_code', 'name' => 'property.code'],
            ['label' => 'From', 'data' => 'from_status', 'name' => 'stock.from_status', 'defaultContent' => '—'],
            ['label' => 'To', 'data' => 'to_status', 'name' => 'stock.to_status'],
            ['label' => 'Reason', 'data' => 'reason', 'name' => 'stock.reason', 'defaultContent' => '—'],
            ['label' => 'Changed', 'data' => 'changed_at', 'name' => 'stock.changed_at'],
        ],
        default => [
            ['label' => 'Code', 'data' => 'code', 'name' => 'stock.code'],
            ['label' => 'Type', 'data' => 'type', 'name' => 'stock.type'],
            ['label' => 'Building', 'data' => 'building_name', 'name' => 'building.name', 'defaultContent' => '—'],
            ['label' => 'Floor', 'data' => 'floor_label', 'name' => 'floor.label', 'defaultContent' => '—'],
            ['label' => 'Area (sq ft)', 'data' => 'area_sqft', 'name' => 'stock.area_sqft'],
            ['label'=>'Rate / sq ft (BDT)', 'data'=>'price_per_sqft', 'name'=>'stock.price_per_sqft', 'defaultContent'=>'Not set'],
            ['label'=>'Base price (BDT)', 'data'=>'asking_price', 'name'=>'stock.asking_price', 'defaultContent'=>'Not set'],
            ['label' => 'Beds', 'data' => 'bedrooms', 'name' => 'stock.bedrooms', 'defaultContent' => '—'],
            ['label' => 'Status', 'data' => 'status', 'name' => 'stock.status'],
        ],
    });
    if ($definition['fields']) {
        $columns[] = ['label' => 'Actions', 'data' => 'actions', 'className' => 'no-export whitespace-nowrap', 'width' => '90px', 'defaultContent' => '', 'orderable' => false, 'searchable' => false];
    }
    $manageIds = app(\Modules\AccessControl\Services\AdminAccess::class)->projectIds(auth()->user(), 'inventory.manage');
    $editableProjects = $manageIds === null ? $projects : $projects->whereIn('id', $manageIds);
@endphp
<x-admin.layout :title="$definition['title']" loading-table="inventory-table">
    <div data-inventory-editor data-kind="{{ $kind }}" data-base-url="{{ route('admin.inventory.index', $kind) }}">
        <p hidden data-inventory-notice role="status" class="mb-4 rounded-lg bg-emerald-50 p-4 text-sm text-emerald-800"></p>
        <x-admin.data-table id="inventory-table" :title="$definition['title']" :source="route('admin.inventory.data', $kind)"
                            :columns="$columns" :order="[[0, 'asc']]" :export-buttons="true" scroll-height="60vh">
            <x-slot:actions>
                @if ($definition['fields'] && $editableProjects->isNotEmpty())
                    @if ($kind === 'buildings')
                        <x-primary-button :href="route('admin.inventory.create', 'buildings')">Add Building</x-primary-button>
                    @else
                        <x-primary-button type="button" data-inventory-add aria-haspopup="dialog" aria-controls="inventory-drawer">Add {{ $kind === 'floors' ? 'Floor' : 'Property' }}</x-primary-button>
                    @endif
                @endif
            </x-slot:actions>
        </x-admin.data-table>
        @if ($definition['fields'] && $kind !== 'buildings')
            <x-admin.drawer id="inventory-drawer">
                <x-slot:heading><span data-inventory-title>Add inventory</span></x-slot:heading>
                <p hidden data-inventory-error role="alert" class="mb-4 rounded-lg bg-red-50 p-3 text-sm text-red-800"></p>
                <form id="inventory-form">
                    <fieldset class="grid gap-4">
                        <div class="grid gap-1">
                            <label for="inventory-project" class="text-sm font-semibold">Project</label>
                            <select id="inventory-project" name="project_id" required class="admin-form-input">
                                <option value="">Choose project</option>
                                @foreach ($editableProjects as $project)
                                    <option value="{{ $project->id }}">{{ $project->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        @if ($kind === 'floors' || $kind === 'properties')
                            <div data-building-field class="grid gap-1">
                                <label for="inventory-building" class="text-sm font-semibold">Building</label>
                                <select id="inventory-building" @if ($kind === 'floors') name="building_id" required @endif class="admin-form-input">
                                    <option value="">Choose building</option>
                                </select>
                            </div>
                        @endif
                        @if ($kind === 'properties')
                            <div class="grid gap-1">
                                <label for="inventory-type" class="text-sm font-semibold">Property type</label>
                                <select id="inventory-type" name="type" class="admin-form-input" required>
                                    <option value="flat">Flat</option><option value="land">Land / Plot</option>
                                </select>
                            </div>
                            <div data-floor-field class="grid gap-1">
                                <label for="inventory-floor" class="text-sm font-semibold">Floor</label>
                                <select id="inventory-floor" name="building_floor_id" class="admin-form-input"><option value="">Choose floor</option></select>
                            </div>
                        @endif
                        @foreach (match ($kind) {
                            'buildings' => [['code', 'Building code', 'text', 32], ['name', 'Building name', 'text', 160]],
                            'floors' => [['level', 'Floor level (ground = 0)', 'number', null], ['label', 'Floor label', 'text', 80]],
                            default => [['code', 'Property code', 'text', 40], ['area_sqft', 'Area (sq ft)', 'number', null], ['bedrooms', 'Bedrooms', 'number', null], ['bathrooms', 'Bathrooms', 'number', null], ['price_per_sqft', 'Rate / sq ft (BDT)', 'number', null], ['asking_price', 'Base asking price (BDT)', 'number', null]],
                        } as [$field, $label, $type, $max])
                            <div class="grid gap-1" @if (in_array($field, ['bedrooms', 'bathrooms'])) data-flat-field @endif>
                                <label for="inventory-{{ $field }}" class="text-sm font-semibold">{{ $label }}</label>
                                <input id="inventory-{{ $field }}" name="{{ $field }}" type="{{ $type }}" class="admin-form-input"
                                       @if ($max) maxlength="{{ $max }}" @endif
                                       @if (!in_array($field, ['bedrooms', 'bathrooms', 'asking_price', 'price_per_sqft'])) required @endif
                                       @if ($type === 'number') step="{{ in_array($field, ['area_sqft', 'asking_price', 'price_per_sqft']) ? '0.01' : '1' }}" min="{{ $field === 'level' ? '-20' : ($field === 'area_sqft' ? '0.01' : '0') }}" @endif>
                            </div>
                        @endforeach
                    </fieldset>
                </form>
                <x-slot:footer>
                    <x-secondary-button data-dialog-close>Cancel</x-secondary-button>
                    <x-primary-button form="inventory-form" data-inventory-submit>Save</x-primary-button>
                </x-slot:footer>
            </x-admin.drawer>
        @endif
    </div>
</x-admin.layout>
