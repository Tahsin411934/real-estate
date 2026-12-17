@php
    $metrics = [
        ['fa-building', 'Units', $project->unit_count ?: '—'],
        ['fa-layer-group', 'Floors', $project->floor_count ?: '—'],
        ['fa-bed', 'Unit type', $project->min_beds !== null ? ($project->min_beds == $project->max_beds ? $project->min_beds : $project->min_beds.'–'.$project->max_beds).' Bed' : '—'],
        ['fa-expand', 'Land (sq ft)', $project->land_sqft ? number_format($project->land_sqft) : '—'],
    ];
@endphp
<dl class="project-metrics grid grid-cols-2 gap-3 text-[#102b50]">
    @foreach ($metrics as [$icon, $label, $value])
        <div class="min-w-0 px-2 first:pl-0 last:pr-0">
            <dt class="text-xs font-medium sm:text-xs"><i class="fa-solid {{ $icon }} mr-1" aria-hidden="true"></i>{{ $label }}</dt>
            <dd class="mt-1 text-sm font-bold">{{ $value }}</dd>
        </div>
    @endforeach
</dl>
