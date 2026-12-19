<x-admin.drawer id="material-issue-drawer">
    <x-slot:heading>Issue approved materials</x-slot:heading>
    @include('materials::drawers.feedback')
    <form id="material-issue-form" method="post" action="{{ route('admin.materials.issues.store') }}" data-material-form="issue">
        @csrf
        <fieldset class="grid gap-5">
            <p class="text-sm leading-6 text-slate-500">Issue against an approved requisition. Quantity must fit the remaining approved amount and available stock.</p>
            <label class="grid gap-2 text-sm font-semibold text-slate-700">Approved requisition item<select class="admin-form-input" name="requisition_item_id" required><option value="">Choose approved item</option>@foreach($issueItems as $item)<option value="{{ $item->id }}">{{ $item->project_name }} · {{ $item->requisition_number }} · {{ $item->name }} · {{ \Modules\Materials\Services\MaterialInventory::decimal(\Modules\Materials\Services\MaterialInventory::units($item->requested_qty) - \Modules\Materials\Services\MaterialInventory::units($item->issued_qty)) }} {{ $item->unit_code }} remaining</option>@endforeach</select></label>
            @include('materials::partials.movement-fields', ['reference'=>''])
        </fieldset>
    </form>
    <x-slot:footer><x-secondary-button data-dialog-close>Cancel</x-secondary-button><x-primary-button form="material-issue-form" data-material-submit>Record issue</x-primary-button></x-slot:footer>
</x-admin.drawer>
