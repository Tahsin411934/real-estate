@php($title = ($record ? 'Edit ' : 'Add ').($kind === 'milestones' ? 'milestone' : 'site update'))
<x-admin.layout :title="$title">
    <div data-construction-page data-kind="{{ $kind }}" data-project-filter="{{ request('project') }}" data-construction-standalone
         data-construction-auto-open="{{ $record ? route('admin.construction.edit',[$kind,$record->id]) : route('admin.construction.create',['kind'=>$kind,'project'=>request('project')]) }}"
         data-construction-auto-edit="{{ $record ? '1' : '0' }}">
        <a href="{{ route('admin.construction.index',$kind) }}" class="text-sm font-semibold text-[#102b50] underline">Back to {{ $kind === 'milestones' ? 'milestones' : 'site updates' }}</a>
        @include('construction::admin.drawer')
    </div>
</x-admin.layout>
