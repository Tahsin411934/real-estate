<x-admin.drawer id="material-requisition-drawer">
    <x-slot:heading><span data-material-title>Add requisition</span></x-slot:heading>
    @include('materials::drawers.feedback')
    <form id="material-requisition-form" method="post" action="{{ route('admin.materials.requisitions.store') }}" data-material-form="requisition">
        @csrf
        <fieldset class="grid gap-5">
            <label class="grid gap-2 text-sm font-semibold text-slate-700">Project<select class="admin-form-input" name="project_id" required><option value="">Choose project</option>@foreach($requestProjects as $project)<option value="{{ $project->id }}" @selected((string)request('project', $header->project_id ?? '') === (string)$project->id)>{{ $project->name }}</option>@endforeach</select></label>
            <label class="grid gap-2 text-sm font-semibold text-slate-700">Requisition number<input class="admin-form-input" name="requisition_number" maxlength="40" required></label>
            <label class="grid gap-2 text-sm font-semibold text-slate-700">Needed on<input class="admin-form-input" name="needed_on" type="date"></label>
            <div><h3 class="mb-3 text-sm font-bold text-slate-700">Requested materials</h3><div data-material-items class="space-y-3"></div></div>
            <template data-material-item-template>@include('materials::partials.requisition-row', ['index'=>'__INDEX__', 'item'=>['material_id'=>'','quantity'=>'']])</template>
            <div><x-secondary-button type="button" data-add-material-item>Add another material</x-secondary-button></div>
            <label class="grid gap-2 text-sm font-semibold text-slate-700">Purpose / work location<textarea class="admin-form-input" name="notes" maxlength="500" rows="3" placeholder="Describe the work these materials are needed for"></textarea></label>
            <p class="text-xs leading-6 text-slate-500">Save a draft, then review its details and submit it for approval. Submitted requisitions cannot be edited.</p>
        </fieldset>
    </form>
    <x-slot:footer><x-secondary-button data-dialog-close>Cancel</x-secondary-button><x-primary-button form="material-requisition-form" data-material-submit>Save draft</x-primary-button></x-slot:footer>
</x-admin.drawer>
