<x-admin.drawer id="material-catalog-drawer">
    <x-slot:heading><span data-material-title>Add material</span></x-slot:heading>
    @include('materials::drawers.feedback')
    <form id="material-catalog-form" method="post" action="{{ route('admin.materials.catalog.store') }}" data-material-form="catalog">
        @csrf
        <fieldset class="grid gap-5">
            <x-admin.project-select id="catalog-project" :projects="$catalogProjects" :selected="request('project')" />
            <label class="grid gap-2 text-sm font-semibold text-slate-700">Material code<input class="admin-form-input" name="code" maxlength="40" placeholder="CEM-OPC" required></label>
            <label class="grid gap-2 text-sm font-semibold text-slate-700">Material name<input class="admin-form-input" name="name" maxlength="160" placeholder="OPC Cement" required></label>
            <label class="grid gap-2 text-sm font-semibold text-slate-700">Base unit<select class="admin-form-input" name="unit_code" required>@foreach(['bag','kg','ton','cft','sqft','pcs','litre','m','m3'] as $unit)<option value="{{ $unit }}">{{ $unit }}</option>@endforeach</select></label>
            <p hidden data-material-unit-note class="text-xs leading-6 text-slate-500">The base unit is locked because this material is already used in stock or a requisition.</p>
            <label class="grid gap-2 text-sm font-semibold text-slate-700">Estimated unit rate (BDT)<input class="admin-form-input" name="valuation_rate" type="number" min="0" max="9999999.99" step="0.01" placeholder="Not configured"></label>
            <label class="grid gap-2 text-sm font-semibold text-slate-700">Reorder level<input class="admin-form-input" name="reorder_level" type="number" min="0" max="9999999999999.999" step="0.001" placeholder="Not configured"></label>
            <p class="text-xs leading-5 text-slate-500">Optional dashboard estimates. Alerts include stock at or below the reorder level. Unit rates are estimates, not purchase-cost accounting.</p>
            <label class="grid gap-2 text-sm font-semibold text-slate-700">Status<select class="admin-form-input" name="is_active"><option value="1">Active</option><option value="0">Inactive</option></select></label>
        </fieldset>
    </form>
    <x-slot:footer><x-secondary-button data-dialog-close>Cancel</x-secondary-button><x-primary-button form="material-catalog-form" data-material-submit>Save material</x-primary-button></x-slot:footer>
</x-admin.drawer>
