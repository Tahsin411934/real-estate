@php
    $title = \Modules\Materials\Http\Controllers\MaterialsController::TITLES[$kind];
    $column = fn ($label, $data, $name = null) => ['label'=>$label,'data'=>$data,'name'=>$name ?? $data,'defaultContent'=>'—'];
    $columns = $kind === 'catalog' ? [$column('Code','code','m.code'),$column('Material','name','m.name'),$column('Base unit','unit_code','m.unit_code'),$column('Status','is_active','m.is_active')] : [$column('Project','project_name','p.name')];
    if($kind==='catalog' && !request()->attributes->get('buildself.project_id'))array_unshift($columns,$column('Project','project_name','p.name'));
    if (in_array($kind, ['requisitions','approvals'])) {
        $columns = array_merge($columns, [$column('Requisition','requisition_number','r.requisition_number'),$column('Status','status','r.status'),$column('Requested by','requester','u.name'),$column('Needed on','needed_on','r.needed_on'),$column('Created','created_at','r.created_at')]);
    } elseif ($kind !== 'catalog') {
        $columns = array_merge($columns, [$column('Material code','material_code','m.code'),$column('Material','material_name','m.name'),$column('Unit','unit_code','m.unit_code')]);
        $columns = array_merge($columns, $kind === 'stock' ? [$column('On hand','on_hand_qty','s.on_hand_qty'),$column('Updated','updated_at','s.updated_at')]
            : [$column('Reference','movement_number','s.movement_number'),$column('Type','type','s.type'),$column('Quantity','quantity','s.quantity'),$column('Recorded by','recorded_by','u.name'),$column('Recorded at','recorded_at','s.recorded_at'),$column('Note','note','s.note')]);
    }
    if (in_array($kind, ['catalog','requisitions','approvals'])) $columns[] = ['label'=>'Actions','data'=>'actions','orderable'=>false,'searchable'=>false,'className'=>'no-export whitespace-nowrap'];
@endphp
<x-admin.layout :title="$title" loading-table="materials-table">
    <div data-materials-page data-material-options-url="{{ route('admin.materials.issues.options', ['project'=>request('project')]) }}">
        @include('materials::partials.feedback')
        <p hidden data-material-notice role="status" class="mb-5 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800"></p>
        <div class="mb-5 flex flex-wrap items-end justify-between gap-4">
            <p class="max-w-2xl text-sm leading-6 text-slate-500">{{ match($kind) {
                'catalog'=>'Maintain this project’s construction materials and base units. Catalog entries and material codes belong to their own project.',
                'stock'=>'Current material balances by project. Stock changes only through recorded receipts and approved requisition issues.',
                'requisitions'=>'Prepare a draft, review its quantities and submit it for approval.',
                'approvals'=>'Review submitted material requests before authorizing stock to leave the store.',
                'transactions'=>'Receive delivered materials or issue stock against an approved requisition.',
                default=>'A permanent record of receipts and issues, their references and the person who recorded each movement.',
            } }}</p>
            @unless(request()->attributes->get('buildself.project_id'))<form method="get" class="min-w-52"><x-admin.project-select id="material-project-filter" name="project" :projects="$projects" :selected="request('project')" :required="false" placeholder="All permitted projects" data-material-project-filter /><noscript><x-secondary-button type="submit">Filter</x-secondary-button></noscript></form>@endunless
        </div>
        <x-admin.data-table id="materials-table" :title="$title" :source="route('admin.materials.data', ['kind'=>$kind,'project'=>request('project')])" :columns="$columns" :order="[[0,'asc']]" :export-buttons="true">
            <x-slot:actions>
                <div class="flex flex-wrap gap-2">
                    @if($kind === 'catalog' && $catalog)<x-primary-button type="button" data-material-add="catalog" aria-haspopup="dialog" aria-controls="material-catalog-drawer">Add material</x-primary-button>@endif
                    @if($kind === 'requisitions' && $requestProjects->isNotEmpty())<x-primary-button type="button" data-material-add="requisition" aria-haspopup="dialog" aria-controls="material-requisition-drawer" :disabled="$materials->isEmpty()">Add requisition</x-primary-button>@endif
                    @if($kind === 'transactions')
                        @if($receiptProjects->isNotEmpty())<x-primary-button type="button" data-material-add="receipt" aria-haspopup="dialog" aria-controls="material-receipt-drawer">Record receipt</x-primary-button>@endif
                        <x-secondary-button type="button" data-material-add="issue" aria-haspopup="dialog" aria-controls="material-issue-drawer" :disabled="$issueItems->isEmpty()">Issue materials</x-secondary-button>
                    @endif
                </div>
            </x-slot:actions>
        </x-admin.data-table>
        @if($kind === 'catalog' && $catalog) @include('materials::drawers.catalog') @endif
        @if($kind === 'requisitions' && $requestProjects->isNotEmpty()) @include('materials::drawers.requisition') @endif
        @if($kind === 'transactions')
            @if($receiptProjects->isNotEmpty()) @include('materials::drawers.receipt') @endif
            @include('materials::drawers.issue')
        @endif
    </div>
</x-admin.layout>
