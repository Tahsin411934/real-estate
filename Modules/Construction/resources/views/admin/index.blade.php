@php
    $title = $kind === 'milestones' ? 'Construction Milestones' : 'Site Updates';
    $columns = [['label'=>'Project','data'=>'project_name','name'=>'p.name'], ['label'=>'Title','data'=>'title','name'=>'record.title']];
    $columns = array_merge($columns, $kind === 'milestones' ? [
        ['label'=>'Stage','data'=>'stage','name'=>'record.stage'], ['label'=>'Progress','data'=>'progress','name'=>'record.progress'],
        ['label'=>'Status','data'=>'status','name'=>'record.status'], ['label'=>'Target date','data'=>'target_on','name'=>'record.target_on'],
    ] : [['label'=>'Site date','data'=>'observed_on','name'=>'record.observed_on']]);
    $columns[] = ['label'=>'Visibility','data'=>'visibility','searchable'=>false,'orderable'=>false];
    $columns[] = ['label'=>'Updated','data'=>'updated_at','name'=>'record.updated_at'];
    $columns[] = ['label'=>'Actions','data'=>'actions','searchable'=>false,'orderable'=>false,'className'=>'no-export whitespace-nowrap'];
@endphp
<x-admin.layout :title="$title" loading-table="construction-table">
    <div data-construction-page data-kind="{{ $kind }}" data-project-filter="{{ request('project') }}">
    <p hidden data-construction-notice role="status" class="mb-5 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800"></p>
    <div class="mb-5 grid grid-cols-2 gap-3 xl:grid-cols-4">
        @foreach (['milestones'=>'Milestones','completed'=>'Completed','overdue'=>'Past target date','updates'=>'Published updates'] as $key=>$label)
            <div class="rounded-xl border border-slate-200 bg-white px-5 py-4"><p class="text-xs text-slate-500">{{ $label }}</p><p data-construction-stat="{{ $key }}" class="mt-2 text-2xl font-bold {{ $key === 'overdue' && $stats[$key] ? 'text-amber-700' : 'text-[#102b50]' }}">{{ number_format($stats[$key]) }}</p></div>
        @endforeach
    </div>
    <div class="mb-5 flex flex-wrap items-center justify-between gap-4">
        <p class="max-w-2xl text-sm leading-6 text-slate-500">{{ $kind === 'milestones' ? 'Plan construction stages and keep each milestone’s progress and target date up to date.' : 'Record site observations and photos. Publish an update when it is ready for members to see.' }}</p>
        @unless(request()->attributes->get('buildself.project_id'))<form method="get" class="flex items-end gap-2"><label class="text-xs font-semibold text-slate-600">Project<select name="project" class="admin-form-input mt-1"><option value="">All permitted projects</option>@foreach($projects as $project)<option value="{{ $project->id }}" @selected((string)request('project') === (string)$project->id)>{{ $project->name }}</option>@endforeach</select></label><x-secondary-button type="submit">Filter</x-secondary-button></form>@endunless
    </div>
    <x-admin.data-table id="construction-table" :title="$title" :columns="$columns" :source="route('admin.construction.data', ['kind'=>$kind,'project'=>request('project')])" :export-buttons="true">
        <x-slot:actions>@if($canCreate)<x-primary-button type="button" data-construction-add="{{ route('admin.construction.create', ['kind'=>$kind,'project'=>request('project')]) }}" aria-haspopup="dialog" aria-controls="construction-drawer">{{ $kind === 'milestones' ? 'Add milestone' : 'Add site update' }}</x-primary-button>@endif</x-slot:actions>
    </x-admin.data-table>
    @if($canCreate) @include('construction::admin.drawer') @endif
    </div>
</x-admin.layout>
