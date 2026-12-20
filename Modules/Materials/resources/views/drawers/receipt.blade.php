<x-admin.drawer id="material-receipt-drawer">
    <x-slot:heading>Record stock receipt</x-slot:heading>
    @include('materials::drawers.feedback')
    <form id="material-receipt-form" method="post" action="{{ route('admin.materials.receipts.store') }}" data-material-form="receipt">
        @csrf
        <fieldset class="grid gap-5">
            <p class="text-sm leading-6 text-slate-500">Record a delivery into the selected project's store. Stock movements are retained as history.</p>
            <x-admin.project-select id="receipt-project" :projects="$receiptProjects" :selected="request('project')" />
            <label class="grid gap-2 text-sm font-semibold text-slate-700">Material<select class="admin-form-input" name="material_id" required><option value="">Choose material</option>@foreach($materials as $material)<option value="{{ $material->id }}" data-material-project="{{ $material->project_id }}">{{ $material->name }} ({{ $material->unit_code }})</option>@endforeach</select></label>
            @include('materials::partials.movement-fields', ['reference'=>''])
        </fieldset>
    </form>
    <x-slot:footer><x-secondary-button data-dialog-close>Cancel</x-secondary-button><x-primary-button form="material-receipt-form" data-material-submit>Record receipt</x-primary-button></x-slot:footer>
</x-admin.drawer>
