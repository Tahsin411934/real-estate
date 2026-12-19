<x-admin.drawer id="construction-drawer" max-width="2xl">
    <x-slot:heading><span data-construction-title>{{ $kind === 'milestones' ? 'Add milestone' : 'Add site update' }}</span></x-slot:heading>
    <p hidden data-construction-loading role="status" class="mb-4 text-sm text-slate-500">Loading construction details…</p>
    <div hidden data-construction-errors role="alert" tabindex="-1" class="mb-4 rounded-lg border border-red-200 bg-red-50 p-4 text-sm leading-6 text-red-800"></div>
    <form id="construction-form" method="post" enctype="multipart/form-data" action="{{ route('admin.construction.store',$kind) }}" data-construction-editor>
        @csrf<input type="hidden" name="_method" value="POST"><input type="hidden" name="lock_version" value="">
        <fieldset class="grid gap-5 sm:grid-cols-2">
            <p class="text-xs leading-6 text-slate-500 sm:col-span-2">Required fields are marked with an asterisk (*). Records remain internal until published.</p>
            <label class="grid gap-2 text-sm font-semibold text-slate-700">Project *<select class="admin-form-input" name="project_id" required data-construction-project><option value="">Choose project</option>@foreach($editorProjects as $project)<option value="{{ $project->id }}">{{ $project->name }}</option>@endforeach</select></label>
            <label class="grid gap-2 text-sm font-semibold text-slate-700">Visibility *<select class="admin-form-input" name="is_published" data-construction-visibility><option value="0">Internal draft</option><option value="1">Published to project members</option></select></label>
            <label class="grid gap-2 text-sm font-semibold text-slate-700 sm:col-span-2">Title *<input class="admin-form-input" name="title" maxlength="180" required placeholder="{{ $kind === 'milestones' ? 'e.g. Tower A — foundation works' : 'e.g. Ground floor slab casting completed' }}"></label>
            @if($kind === 'milestones')
                <label class="grid gap-2 text-sm font-semibold text-slate-700">Construction stage *<select class="admin-form-input" name="stage" required>@foreach(\Modules\Construction\Services\ConstructionProgress::STAGES as $key=>$label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select></label>
                <label class="grid gap-2 text-sm font-semibold text-slate-700">Status *<select class="admin-form-input" name="status" required>@foreach(\Modules\Construction\Services\ConstructionProgress::STATUSES as $key=>$label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select></label>
                <label class="grid gap-2 text-sm font-semibold text-slate-700">Start date<input class="admin-form-input" name="starts_on" type="date"></label>
                <label class="grid gap-2 text-sm font-semibold text-slate-700">Target completion date *<input class="admin-form-input" name="target_on" type="date" required></label>
                <label class="grid gap-2 text-sm font-semibold text-slate-700">Progress (%) *<input class="admin-form-input" name="progress" type="number" min="0" max="100" step="1" required></label>
                <label class="grid gap-2 text-sm font-semibold text-slate-700">Actual completion date<input class="admin-form-input" name="completed_on" type="date" max="{{ now('Asia/Dhaka')->toDateString() }}"></label>
                <label class="grid gap-2 text-sm font-semibold text-slate-700 sm:col-span-2">Scope / notes<textarea class="admin-form-input" name="description" maxlength="3000" rows="3"></textarea></label>
                <p class="rounded-lg bg-slate-50 p-3 text-xs leading-6 text-slate-500 sm:col-span-2">Planned work starts at 0%. Choose Completed with 100% progress and an actual completion date when work is finished.</p>
            @else
                <label class="grid gap-2 text-sm font-semibold text-slate-700">Site observation date *<input class="admin-form-input" name="observed_on" type="date" max="{{ now('Asia/Dhaka')->toDateString() }}" required></label>
                <label class="grid gap-2 text-sm font-semibold text-slate-700">Related milestone<select class="admin-form-input" name="milestone_id" data-construction-milestone><option value="">General project update</option>@foreach($milestoneOptions as $milestone)<option value="{{ $milestone->id }}" data-project="{{ $milestone->project_id }}">{{ $milestone->title }}{{ $milestone->published_at ? '' : ' (draft)' }}</option>@endforeach</select></label>
                <label class="grid gap-2 text-sm font-semibold text-slate-700 sm:col-span-2">Site update *<textarea class="admin-form-input" name="body" rows="5" maxlength="4000" required placeholder="What work was completed? What happens next?"></textarea></label>
                <section class="border-t border-slate-100 pt-4 sm:col-span-2"><h3 class="text-sm font-bold text-slate-700">Site photos</h3><p class="mt-1 text-xs leading-6 text-slate-500">Up to 8 photos per update. JPEG, PNG or WebP, 3 MB each. Large photos are resized before upload when supported.</p>
                    <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-4" data-construction-existing-photos></div>
                    <input class="admin-form-input mt-4" type="file" name="images[]" multiple accept="image/jpeg,image/png,image/webp" data-construction-photos aria-label="Add site photos">
                    <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-4" data-construction-preview></div>
                </section>
            @endif
            <p class="text-xs leading-6 text-slate-500 sm:col-span-2">Publishing permission is required to publish or edit published records. Only the project's eligible members can view published content.</p>
        </fieldset>
    </form>
    <x-slot:footer><x-secondary-button data-dialog-close>Cancel</x-secondary-button><x-primary-button form="construction-form" data-construction-submit>Save {{ $kind === 'milestones' ? 'milestone' : 'site update' }}</x-primary-button></x-slot:footer>
</x-admin.drawer>
