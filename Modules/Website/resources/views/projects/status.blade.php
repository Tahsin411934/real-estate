<span @class(['inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-bold shadow-sm',
'border-lime-200 bg-lime-100 text-green-950' => $project->status === 'active',
'border-amber-200 bg-amber-50 text-amber-950' => $project->status === 'upcoming',
'border-sky-200 bg-sky-100 text-blue-950' => $project->status === 'completed'])>
<span aria-hidden="true" class="size-1.5 rounded-full bg-current"></span>
{{ match ($project->status) { 'active' => 'Ongoing', 'upcoming' => 'Upcoming', default => 'Completed' } }}
</span>
