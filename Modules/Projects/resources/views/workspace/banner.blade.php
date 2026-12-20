@if($platformWorkspace)
    <aside class="mb-6 flex flex-wrap items-center justify-between gap-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-amber-950" aria-label="Current project workspace">
        <div><p class="text-xs font-semibold uppercase tracking-wider text-amber-700">Project workspace · Super Admin</p><h2 class="mt-1 font-bold">{{ $platformWorkspace->name }}</h2><p class="mt-1 text-xs leading-relaxed">Records and actions on this page are limited to this project. You remain signed in as Super Admin.</p></div>
        <form method="POST" action="{{ route('platform.workspace.clear') }}">@csrf @method('DELETE')<button class="rounded-lg border border-amber-300 bg-white px-4 py-2 text-xs font-semibold" type="submit">Exit workspace</button></form>
    </aside>
@endif
