@inject('adminAccess', 'Modules\AccessControl\Services\AdminAccess')

@php
    $user = auth()->user();
    $showPlannedPages = $adminAccess->hasGlobal($user, 'access.manage');
    $activeProject = $adminAccess->visibleProjects($user)
        ->where('status', 'active')
        ->orderBy('name')
        ->orderBy('id')
        ->first(['name', 'district']);
@endphp

<button type="button" aria-label="Close navigation" data-sidebar-overlay aria-hidden="true" tabindex="-1"
        class="fixed inset-0 z-30 hidden bg-slate-950/60 lg:!hidden"></button>

<aside id="admin-sidebar" aria-label="Admin sidebar"
       class="fixed inset-y-0 start-0 z-40 hidden h-full w-67 max-w-[88vw] shrink-0 flex-col bg-[#101727] text-white lg:relative lg:flex">
    <div class="flex min-h-23 shrink-0 items-center justify-between border-b border-white/8 px-5">
        <a href="{{ route('admin.dashboard') }}" class="flex min-w-0 items-center gap-3">
            <span class="grid size-8 shrink-0 place-items-center rounded-xl border border-amber-500/35 bg-amber-400/5 text-amber-400">
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M3 21h18M5 21V10l5-3v14m0 0V4l5-2v19m0 0V8l4 3v10M7.5 12v1m0 3v1m5-11v2m0 3v2m0 3v2m4.5-5v1m0 3v1" />
                </svg>
            </span>
            <span data-sidebar-label>
                <strong class="block text-lg leading-none font-extrabold tracking-tight">Build<span class="text-amber-400">Self</span></strong>
                <small class="mt-1.5 block text-[.58rem] leading-relaxed font-semibold tracking-[.16em] text-blue-200/80 uppercase">Build your property by yourself</small>
            </span>
        </a>
        <button type="button" data-sidebar-close class="rounded-md px-2 py-1 text-sm lg:hidden">Close</button>
    </div>

    <section aria-label="Active project" class="shrink-0 border-b border-white/8 px-4 py-3.5"
             data-sidebar-expanded>
        <p class="mb-1 text-[.65rem] font-bold tracking-wide text-amber-400 uppercase">Active Project</p>
        @if ($activeProject)
            <div class="flex items-center justify-between gap-2">
                <p class="truncate text-sm font-bold" title="{{ $activeProject->name }}">{{ $activeProject->name }}</p>
                <span class="shrink-0 rounded-full bg-emerald-400/15 px-2 py-0.5 text-[.65rem] font-bold text-emerald-300">Active</span>
            </div>
            @if ($activeProject->district)
                <p class="mt-0.5 truncate text-[.7rem] text-blue-200/80">{{ $activeProject->district }}</p>
            @endif
        @else
            <p class="text-xs text-blue-100/75">No active project</p>
        @endif
    </section>

    <div data-sidebar-scroll class="min-h-0 flex-1 overflow-y-auto overscroll-contain p-3 [scrollbar-color:#536279_transparent] [scrollbar-width:thin]">
        <div class="mb-3" data-sidebar-expanded>
            <label for="admin-menu-search" class="sr-only">Filter navigation</label>
            <input id="admin-menu-search"  type="search" placeholder="Find a page…"
                   class="w-full rounded-lg border border-white/10 bg-white/5 px-3 py-1.5 text-xs text-white placeholder:text-blue-100/65">
        </div>

        <nav aria-label="Admin navigation" class="space-y-4">
            @foreach (config('admin-navigation') as $group)
                @php
                    $items = collect($group['items'])->filter(
                        fn ($item) => isset($item['route'])
                            ? Route::has($item['route']) && Gate::allows($item['ability'])
                            : $showPlannedPages
                    );
                @endphp
                @if ($items->isNotEmpty())
                    <x-admin.sidebar-group :id="'admin-nav-group-'.$loop->index" :label="$group['label']" :items="$items">
                        @foreach ($items as $item)
                            <x-admin.sidebar-link
                                :href="isset($item['route']) ? route($item['route'], $item['parameters'] ?? []) : null"
                                :label="$item['label']"
                                :icon="$item['icon'] ?? $group['icon']"
                                :active="isset($item['active']) && request()->routeIs($item['active']) && (!isset($item['inventory_kind']) || request()->route('kind') === $item['inventory_kind'])"
                            />
                        @endforeach
                    </x-admin.sidebar-group>
                @endif
            @endforeach
        </nav>
    </div>

    <footer class="shrink-0 border-t border-white/8 bg-[#0a1120] px-3.5 py-3.5">
        <p class="mb-2 truncate text-[.7rem] text-blue-200/80" data-sidebar-label>
            Signed in as <strong class="text-white">{{ auth()->user()->name }}</strong>
        </p>
        <a href="{{ route('website.home') }}" title="Public Showcase"
           class="flex min-h-8 items-center justify-center gap-1.5 rounded-xl bg-slate-800 px-2 text-xs font-semibold text-slate-100 hover:bg-slate-700">
            <span aria-hidden="true">←</span>
            <span data-sidebar-label>Public Showcase</span>
        </a>
    </footer>
</aside>
