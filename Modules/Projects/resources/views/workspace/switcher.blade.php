<form method="POST" action="{{ route('platform.workspace.select') }}" class="mb-5 rounded-xl border border-white/10 bg-white/5 p-3" data-sidebar-expanded>
    @csrf
    <label for="platform-project-selector" class="mb-2 block text-xs font-semibold text-blue-100">Project workspace</label>
    <select id="platform-project-selector" name="project_id" data-platform-project-select class="min-h-11 w-full rounded-lg border border-white/15 bg-[#14233a] px-2 py-2 text-xs text-white">
        <option value="">Platform overview</option>
        @foreach($platformProjects as $project)<option value="{{ $project->id }}" @selected((int)($platformWorkspace->id ?? 0)===(int)$project->id)>{{ $project->name }} · {{ $project->code }}</option>@endforeach
    </select>
    @error('project_id')<p role="alert" class="mt-2 text-xs text-amber-300">{{ $message }}</p>@enderror
    <button type="submit" class="mt-2 min-h-11 w-full rounded-lg bg-slate-700 px-2 text-xs font-semibold text-white hover:bg-slate-600">Open workspace</button>
</form>
