@php
    $title = ($record ? 'Edit ' : 'Add ').($kind === 'milestones' ? 'milestone' : 'site update');
    $value = fn ($key, $default = '') => old($key, $record->$key ?? $default);
@endphp
<x-admin.layout :title="$title">
    <div class="mx-auto max-w-4xl">
        <div class="mb-5 flex items-center justify-between gap-4"><p class="text-sm text-slate-500">{{ $kind === 'milestones' ? 'Keep planned dates, actual completion and progress consistent.' : 'A clear site update helps members follow the work on their project.' }}</p><a class="text-sm font-semibold text-[#102b50] underline" href="{{ route('admin.construction.index', $kind) }}">Back to list</a></div>
        <form method="post" enctype="multipart/form-data" action="{{ $record ? route('admin.construction.update', [$kind, $record->id]) : route('admin.construction.store', $kind) }}"
              class="overflow-hidden rounded-xl border border-slate-200 bg-white" data-construction-editor data-publish-projects="{{ $publishIds->toJson() }}" data-existing-images="{{ $images->count() }}">
            @csrf @if($record) @method('PATCH')<input type="hidden" name="lock_version" value="{{ $value('lock_version') }}"> @endif
            <div class="border-b border-slate-100 px-5 py-5 sm:px-7"><h2 class="font-bold text-[#102b50]">{{ ucfirst($kind === 'milestones' ? 'Milestone details' : 'Site update details') }}</h2><p class="mt-1 text-xs text-slate-500">Required fields are marked with an asterisk (*).</p></div>
            <div class="space-y-5 p-5 sm:p-7">
                <div data-construction-errors role="alert" tabindex="-1" class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm leading-6 text-red-800" @if(!$errors->any()) hidden @endif>@if($errors->any()){{ implode(' ', $errors->all()) }}@endif</div>
                <div class="grid gap-5 sm:grid-cols-2">
                    <label class="text-sm font-semibold text-slate-700">Project *
                        @if($record)<input type="hidden" name="project_id" value="{{ $record->project_id }}" data-construction-project><input class="admin-form-input mt-2 bg-slate-50" value="{{ $record->project_name }}" readonly>
                        @else<select name="project_id" class="admin-form-input mt-2" required data-construction-project><option value="">Choose project</option>@foreach($projects as $project)<option value="{{ $project->id }}" @selected((string)$value('project_id', request('project')) === (string)$project->id)>{{ $project->name }}</option>@endforeach</select>@endif
                    </label>
                    <label class="text-sm font-semibold text-slate-700">Visibility *<select name="is_published" class="admin-form-input mt-2" data-construction-visibility><option value="0" @selected(!(int)old('is_published', $record?->published_at ? 1 : 0))>Internal draft</option><option value="1" @selected((int)old('is_published', $record?->published_at ? 1 : 0))>Published to project members</option></select></label>
                    <label class="text-sm font-semibold text-slate-700 sm:col-span-2">Title *<input name="title" class="admin-form-input mt-2" maxlength="180" value="{{ $value('title') }}" required placeholder="{{ $kind === 'milestones' ? 'e.g. Tower A — foundation works' : 'e.g. Ground floor slab casting completed' }}"></label>
                    @if($kind === 'milestones')
                        <label class="text-sm font-semibold text-slate-700">Construction stage *<select name="stage" class="admin-form-input mt-2" required>@foreach(\Modules\Construction\Services\ConstructionProgress::STAGES as $key=>$label)<option value="{{ $key }}" @selected($value('stage') === $key)>{{ $label }}</option>@endforeach</select></label>
                        <label class="text-sm font-semibold text-slate-700">Status *<select name="status" class="admin-form-input mt-2" required>@foreach(\Modules\Construction\Services\ConstructionProgress::STATUSES as $key=>$label)<option value="{{ $key }}" @selected($value('status','planned') === $key)>{{ $label }}</option>@endforeach</select></label>
                        <label class="text-sm font-semibold text-slate-700">Start date<input type="date" name="starts_on" class="admin-form-input mt-2" value="{{ $value('starts_on') }}"></label>
                        <label class="text-sm font-semibold text-slate-700">Target completion date *<input type="date" name="target_on" class="admin-form-input mt-2" value="{{ $value('target_on') }}" required></label>
                        <label class="text-sm font-semibold text-slate-700">Progress (%) *<input type="number" name="progress" min="0" max="100" step="1" class="admin-form-input mt-2" value="{{ $value('progress',0) }}" required></label>
                        <label class="text-sm font-semibold text-slate-700">Actual completion date<input type="date" name="completed_on" max="{{ now('Asia/Dhaka')->toDateString() }}" class="admin-form-input mt-2" value="{{ $value('completed_on') }}"></label>
                        <label class="text-sm font-semibold text-slate-700 sm:col-span-2">Scope / notes<textarea name="description" rows="4" maxlength="3000" class="admin-form-input mt-2" placeholder="Describe the work covered by this milestone.">{{ $value('description') }}</textarea></label>
                    @else
                        <label class="text-sm font-semibold text-slate-700">Site observation date *<input type="date" name="observed_on" class="admin-form-input mt-2" max="{{ now('Asia/Dhaka')->toDateString() }}" value="{{ $value('observed_on', now('Asia/Dhaka')->toDateString()) }}" required></label>
                        <label class="text-sm font-semibold text-slate-700">Related milestone<select name="milestone_id" class="admin-form-input mt-2" data-construction-milestone><option value="">General project update</option>@foreach($milestones as $milestone)<option value="{{ $milestone->id }}" data-project="{{ $milestone->project_id }}" @selected((string)$value('milestone_id') === (string)$milestone->id)>{{ $milestone->title }}{{ $milestone->published_at ? '' : ' (draft)' }}</option>@endforeach</select></label>
                        <label class="text-sm font-semibold text-slate-700 sm:col-span-2">Site update *<textarea name="body" rows="6" maxlength="4000" class="admin-form-input mt-2" required placeholder="What work was completed? What is happening next?">{{ $value('body') }}</textarea></label>
                    @endif
                </div>
                @if($kind === 'milestones')<p class="rounded-lg bg-slate-50 px-4 py-3 text-xs leading-6 text-slate-500">Planned work starts at 0%. Set progress to 100% and provide the actual completion date when choosing Completed.</p>@endif
                @if($kind === 'updates')
                    <section class="border-t border-slate-100 pt-5"><h3 class="text-sm font-bold text-slate-700">Site photos</h3><p class="mt-1 text-xs leading-6 text-slate-500">Up to 8 photos per update. JPEG, PNG or WebP, 3 MB each. Large photos are resized before upload when supported.</p>
                        @if($images->isNotEmpty())<div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">@foreach($images as $image)<label class="overflow-hidden rounded-lg border border-slate-200"><img src="{{ route('admin.construction.image', $image->id) }}" class="aspect-4/3 w-full object-cover" alt="Existing site photo {{ $loop->iteration }}" loading="lazy"><span class="flex items-center gap-2 px-3 py-2 text-xs"><input type="checkbox" name="remove_images[]" value="{{ $image->id }}" @checked(in_array($image->id, old('remove_images', [])))>Remove photo</span></label>@endforeach</div>@endif
                        <input type="file" name="images[]" multiple accept="image/jpeg,image/png,image/webp" class="admin-form-input mt-4" data-construction-photos aria-label="Add site photos">
                        <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-4" data-construction-preview></div>
                    </section>
                @endif
                <p class="text-xs leading-6 text-slate-500" data-construction-publish-note>Only published records are visible in the member portal. Publishing permission is required to publish or edit published records.</p>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-4 border-t border-slate-100 bg-slate-50 px-5 py-4 sm:px-7"><a href="{{ route('admin.construction.index', $kind) }}" class="text-sm text-slate-500">Cancel</a><x-primary-button data-construction-submit>Save {{ $kind === 'milestones' ? 'milestone' : 'site update' }}</x-primary-button></div>
        </form>
    </div>
</x-admin.layout>
