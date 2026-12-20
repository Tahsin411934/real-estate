@props(['projects'=>[], 'id'=>'project-id', 'name'=>'project_id', 'label'=>'Project', 'selected'=>null, 'required'=>true,'placeholder'=>'Choose project'])
@php
    $fixed=request()->attributes->get('buildself.project_id');
    $selected=$fixed ?? old($name,$selected);
@endphp
<div @if($fixed) hidden @else class="grid min-w-0 content-start gap-2" @endif>
    <label for="{{ $id }}" class="text-sm font-semibold">{{ $label }}</label>
    <select id="{{ $id }}" name="{{ $name }}" {{ $attributes->class('admin-form-input') }} @required($required) @if($fixed) data-fixed-project="{{ $fixed }}" @endif>
        @if($fixed)<option value="{{ $fixed }}" selected>Current project</option>
        @else<option value="">{{ $placeholder }}</option>@foreach($projects as $project)<option value="{{ $project->id }}" @selected((string)$selected===(string)$project->id)>{{ $project->name }}</option>@endforeach
        @endif
    </select>
</div>
