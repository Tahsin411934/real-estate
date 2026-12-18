@php
    $title = \Modules\Materials\Http\Controllers\MaterialsController::TITLES[$kind];
    $column = fn ($label, $data, $name = null) => ['label' => $label, 'data' => $data, 'name' => $name ?? $data, 'defaultContent' => '—'];
    $columns = $kind === 'catalog' ? [
        $column('Code', 'code'), $column('Material', 'name'), $column('Base unit', 'unit_code'), $column('Active', 'is_active'),
    ] : [$column('Project', 'project_name', 'p.name')];
    if (in_array($kind, ['requisitions', 'approvals'])) {
        $columns = array_merge($columns, [$column('Requisition', 'requisition_number', 'r.requisition_number'), $column('Status', 'status', 'r.status'),
            $column('Requested by', 'requester', 'u.name'), $column('Needed on', 'needed_on', 'r.needed_on'), $column('Created', 'created_at', 'r.created_at')]);
    } elseif ($kind !== 'catalog') {
        $columns = array_merge($columns, [$column('Material code', 'material_code', 'm.code'), $column('Material', 'material_name', 'm.name'), $column('Unit', 'unit_code', 'm.unit_code')]);
        $columns = array_merge($columns, $kind === 'stock' ? [$column('On hand', 'on_hand_qty', 's.on_hand_qty'), $column('Updated', 'updated_at', 's.updated_at')]
            : [$column('Reference', 'movement_number', 's.movement_number'), $column('Type', 'type', 's.type'), $column('Quantity', 'quantity', 's.quantity'),
                $column('Recorded by', 'recorded_by', 'u.name'), $column('Recorded at', 'recorded_at', 's.recorded_at'), $column('Note', 'note', 's.note')]);
    }
    if (in_array($kind, ['catalog', 'requisitions', 'approvals'])) $columns[] = ['label' => 'Actions', 'data' => 'actions', 'orderable' => false, 'searchable' => false];
@endphp
<x-admin.layout :title="$title" loading-table="materials-table">
    <div data-materials-page>
        @include('materials::partials.feedback')
        <div class="mb-5 flex flex-wrap items-end justify-between gap-4">
            <p class="max-w-2xl text-sm leading-6 text-slate-500">{{ match($kind) {
                'catalog' => 'Maintain construction materials and their base units. Deactivate unused entries to preserve their history.',
                'stock' => 'Current material balances by project. Stock changes only through recorded receipts and approved requisition issues.',
                'requisitions' => 'Prepare a material request, review its quantities and submit it for approval.',
                'approvals' => 'Review submitted material requests before authorizing stock to leave the store.',
                'transactions' => 'Receive delivered materials or issue stock against an approved requisition.',
                default => 'A permanent record of material receipts and issues, including references and the person who recorded each movement.',
            } }}</p>
            @if ($kind !== 'catalog')
                <form method="get" class="min-w-52">
                    <label class="mb-1 block text-xs font-semibold text-slate-600" for="material-project-filter">Project</label>
                    <select id="material-project-filter" class="admin-form-input" name="project" data-material-project-filter>
                        <option value="">All permitted projects</option>
                        @foreach ($projects as $project)<option value="{{ $project->id }}" @selected((string) request('project') === (string) $project->id)>{{ $project->name }}</option>@endforeach
                    </select>
                    <noscript><x-secondary-button type="submit">Filter</x-secondary-button></noscript>
                </form>
            @endif
        </div>

        @if ($kind === 'catalog' && $catalog)
            <details class="mb-5 rounded-xl border border-slate-200 bg-white p-5" data-material-catalog-panel @if($errors->any()) open @endif>
                <summary class="cursor-pointer text-sm font-bold text-[#102b50]">Add or edit material</summary>
                <form method="post" action="{{ route('admin.materials.catalog.store') }}" data-material-catalog-form data-store-url="{{ route('admin.materials.catalog.store') }}" class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    @csrf <input type="hidden" name="_method" value="POST">
                    <label class="text-sm font-medium text-slate-700">Material code<input class="admin-form-input mt-2" name="code" value="{{ old('code') }}" maxlength="40" placeholder="CEM-OPC" required></label>
                    <label class="text-sm font-medium text-slate-700">Material name<input class="admin-form-input mt-2" name="name" value="{{ old('name') }}" maxlength="160" placeholder="OPC Cement" required></label>
                    <label class="text-sm font-medium text-slate-700">Base unit<select class="admin-form-input mt-2" name="unit_code" required>
                        @foreach (['bag','kg','ton','cft','sqft','pcs','litre','m','m3'] as $unit)<option value="{{ $unit }}" @selected(old('unit_code') === $unit)>{{ $unit }}</option>@endforeach
                    </select></label>
                    <label class="text-sm font-medium text-slate-700">Status<select class="admin-form-input mt-2" name="is_active"><option value="1">Active</option><option value="0">Inactive</option></select></label>
                    <div class="flex gap-3 sm:col-span-2 lg:col-span-4"><x-primary-button>Save material</x-primary-button><x-secondary-button type="button" data-material-new>New material</x-secondary-button></div>
                </form>
            </details>
        @endif

        @if ($kind === 'requisitions' && $requestProjects->isNotEmpty())
            <details class="mb-5 rounded-xl border border-slate-200 bg-white p-5" @if($errors->any()) open @endif>
                <summary class="cursor-pointer text-sm font-bold text-[#102b50]">Create material requisition</summary>
                <form method="post" action="{{ route('admin.materials.requisitions.store') }}" class="mt-5 space-y-5" data-requisition-form>
                    @csrf
                    <div class="grid gap-4 sm:grid-cols-3">
                        <label class="text-sm font-medium text-slate-700">Project<select name="project_id" class="admin-form-input mt-2" required><option value="">Choose project</option>@foreach ($requestProjects as $project)<option value="{{ $project->id }}" @selected((string)old('project_id', request('project')) === (string)$project->id)>{{ $project->name }}</option>@endforeach</select></label>
                        <label class="text-sm font-medium text-slate-700">Requisition number<input class="admin-form-input mt-2" name="requisition_number" maxlength="40" value="{{ old('requisition_number', 'REQ-'.now()->format('ymd').'-'.strtoupper(Str::random(6))) }}" required></label>
                        <label class="text-sm font-medium text-slate-700">Needed on<input type="date" class="admin-form-input mt-2" name="needed_on" value="{{ old('needed_on') }}"></label>
                    </div>
                    <div data-material-items class="space-y-3">
                        @foreach (old('items', [['material_id'=>'','quantity'=>'']]) as $index => $item)
                            @include('materials::partials/requisition-row', ['index' => $index, 'item' => $item])
                        @endforeach
                    </div>
                    <template data-material-item-template>@include('materials::partials/requisition-row', ['index'=>'__INDEX__', 'item'=>['material_id'=>'','quantity'=>'']])</template>
                    <x-secondary-button type="button" data-add-material-item>Add another material</x-secondary-button>
                    <label class="block text-sm font-medium text-slate-700">Purpose / work location<textarea class="admin-form-input mt-2" name="notes" maxlength="500" rows="2" placeholder="Describe the work this material is needed for">{{ old('notes') }}</textarea></label>
                    <x-primary-button :disabled="$materials->isEmpty()">Save draft</x-primary-button>
                    @if ($materials->isEmpty())<p class="text-sm text-amber-700">Add an active material to the catalog first.</p>@endif
                </form>
            </details>
        @endif

        @if ($kind === 'transactions')
            <div class="mb-6 grid items-start gap-5 xl:grid-cols-2">
                @if ($receiptProjects->isNotEmpty())
                    <section class="rounded-xl border border-slate-200 bg-white p-5 sm:p-6">
                        <h2 class="text-base font-bold text-[#102b50]">Receive materials</h2><p class="mt-1 text-sm text-slate-500">Record a delivery into the selected project's store.</p>
                        <form method="post" action="{{ route('admin.materials.receipts.store') }}" class="mt-5 grid gap-4 sm:grid-cols-2">@csrf
                            <label class="text-sm font-medium text-slate-700">Project<select class="admin-form-input mt-2" name="project_id" required><option value="">Choose project</option>@foreach ($receiptProjects as $project)<option value="{{ $project->id }}" @selected((string) request('project') === (string)$project->id)>{{ $project->name }}</option>@endforeach</select></label>
                            <label class="text-sm font-medium text-slate-700">Material<select class="admin-form-input mt-2" name="material_id" required><option value="">Choose material</option>@foreach ($materials as $material)<option value="{{ $material->id }}">{{ $material->name }} ({{ $material->unit_code }})</option>@endforeach</select></label>
                            @include('materials::partials.movement-fields', ['reference'=>'RCV-'.strtoupper(Str::random(12))])
                            <div class="sm:col-span-2"><x-primary-button>Record receipt</x-primary-button></div>
                        </form>
                    </section>
                @endif
                <section class="rounded-xl border border-slate-200 bg-white p-5 sm:p-6">
                    <h2 class="text-base font-bold text-[#102b50]">Issue approved materials</h2><p class="mt-1 text-sm text-slate-500">Partial issues are supported. Quantity must fit both the approved balance and stock on hand.</p>
                    @if ($issueItems->isNotEmpty())
                        <form method="post" action="{{ route('admin.materials.issues.store') }}" class="mt-5 grid gap-4 sm:grid-cols-2">@csrf
                            <label class="text-sm font-medium text-slate-700 sm:col-span-2">Approved requisition item<select class="admin-form-input mt-2" name="requisition_item_id" required><option value="">Choose approved item</option>@foreach ($issueItems as $item)<option value="{{ $item->id }}">{{ $item->project_name }} · {{ $item->requisition_number }} · {{ $item->name }} · {{ \Modules\Materials\Services\MaterialInventory::decimal(\Modules\Materials\Services\MaterialInventory::units($item->requested_qty) - \Modules\Materials\Services\MaterialInventory::units($item->issued_qty)) }} {{ $item->unit_code }} remaining</option>@endforeach</select></label>
                            @include('materials::partials.movement-fields', ['reference'=>'ISS-'.strtoupper(Str::random(12))])
                            <div class="sm:col-span-2"><x-primary-button>Record issue</x-primary-button></div>
                        </form>
                    @else <p class="mt-5 rounded-lg bg-slate-50 p-4 text-sm text-slate-500">No approved items are available for you to issue. Review requisitions or ask your administrator for issue permission.</p> @endif
                </section>
            </div>
        @endif
        <x-admin.data-table id="materials-table" :title="$title" :source="route('admin.materials.data', ['kind'=>$kind, 'project'=>request('project')])" :columns="$columns" :order="[[0, 'asc']]" :export-buttons="true" />
    </div>
</x-admin.layout>
