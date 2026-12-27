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
        <button type="button" data-sidebar-close aria-label="Close sidebar" title="Close sidebar"
                class="inline-flex size-11 shrink-0 cursor-pointer items-center justify-center rounded-lg border border-white/15 text-slate-300 transition-colors hover:bg-white/10 hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-400 lg:hidden">
            <x-admin.sidebar-icon name="close" />
        </button>
    </div>

    <div data-sidebar-scroll class="min-h-0 flex-1 overflow-y-auto overscroll-contain p-3 [scrollbar-color:#536279_transparent] [scrollbar-width:thin]">

        @isset($platformProjects) @include('projects::workspace.switcher') @endisset
        @if($activeDashboardProject ?? null)
            <section data-sidebar-expanded class="mb-3 rounded-lg border border-white/10 bg-white/5 p-2.5" aria-label="Active project">
                @if($sidebarProjectPhoto ?? null)<img src="{{ route('admin.projects.image',[$activeDashboardProject->id,$sidebarProjectPhoto]) }}" alt="{{ $activeDashboardProject->name }}" class="mb-2 aspect-[16/6] w-full rounded-md object-cover" loading="lazy">@endif
                <div class="mb-1.5 flex items-center justify-between gap-1.5"><span class="text-[10px] leading-4 font-medium text-slate-400">Project status</span><span @class(['rounded-full px-1.5 py-0.5 text-[9px] font-semibold','bg-emerald-400/10 text-emerald-300'=>$activeDashboardProject->status==='active','bg-amber-400/10 text-amber-300'=>$activeDashboardProject->status!=='active'])>{{ ucfirst($activeDashboardProject->status) }}</span></div>
                <div class="flex min-w-0 items-center justify-between gap-1.5">
                    <p class="min-w-0 truncate text-xs leading-5 font-bold text-white" title="{{ $activeDashboardProject->name }}">{{ $activeDashboardProject->name }}</p>
                    <span class="shrink-0 whitespace-nowrap rounded bg-white/5 px-1.5 py-0.5 text-[9px] font-semibold text-slate-300">{{ $activeDashboardProject->code }}</span>
                </div>
                <div class="mt-1.5 flex min-w-0 items-center justify-between gap-1.5 border-t border-white/10 pt-1.5">
                    <p class="min-w-0 truncate text-[11px] leading-4 font-semibold text-amber-300" title="{{ auth()->user()->name }}">{{ auth()->user()->name }}</p>
                    <span class="shrink-0 whitespace-nowrap text-[10px] text-slate-400">{{ $activeDashboardRole==='Project Administrator' ? 'Admin' : $activeDashboardRole }}</span>
                </div>
            </section>
        @endif
        <nav aria-label="Admin navigation" class="space-y-4">
            @if($activeDashboardProject ?? null)
                <div class="space-y-1" aria-label="Primary project navigation">
                    <x-admin.sidebar-link :href="route('admin.dashboard')" label="Project Dashboard" icon="chart" :active="request()->routeIs('admin.dashboard')" />
                    @can('view-project-finance')<x-admin.sidebar-link :href="route('admin.workspace.section','finance')" label="Finance" icon="wallet" :active="request()->routeIs('admin.workspace.section') && request()->route('section')==='finance'" />@endcan
                    @if(Gate::allows('view-project-finance') || Gate::allows('view-materials') || Gate::allows('view-ownership'))<x-admin.sidebar-link :href="route('admin.workspace.section','reports')" label="Reports" icon="chart" :active="request()->routeIs('admin.workspace.section') && request()->route('section')==='reports'" />@endif
                </div>
            @endif
            <div data-sidebar-expanded><label for="admin-menu-search" class="sr-only">Filter navigation</label><input id="admin-menu-search" type="search" placeholder="Find a page…" class="w-full rounded-lg border border-white/10 bg-white/5 px-3 py-1.5 text-xs text-white placeholder:text-blue-100/65"></div>
            @if (app(\Modules\AccessControl\Services\AdminAccess::class)->hasGlobal(auth()->user(), 'access.manage'))
                @php
                $platformLinks = [
                    ['route'=>'platform.dashboard','label'=>'Dashboard','icon'=>'chart','active'=>'platform.dashboard*'],
                    ['route'=>'platform.projects.index','label'=>'Projects & Subscriptions','icon'=>'building','active'=>'platform.projects.*'],
                    ['route'=>'platform.plans.index','label'=>'Subscription plans','icon'=>'wallet','active'=>'platform.plans.*'],
                    ['route'=>'platform.subscription-report','label'=>'Subscription Report','icon'=>'chart','active'=>'platform.subscription-report*'],
                ];
                @endphp
                <x-admin.sidebar-group id="platform-super-admin-menu" label="Super Admin" :items="$platformLinks" :collapsed="true">
                    @foreach($platformLinks as $item)
                        <x-admin.sidebar-link :href="route($item['route'])" :label="$item['label']" :icon="$item['icon']" :active="request()->routeIs($item['active'])" />
                    @endforeach
                </x-admin.sidebar-group>
            @endif
            @if(!app(\Modules\AccessControl\Services\AdminAccess::class)->hasGlobal(auth()->user(), 'access.manage') || ($platformWorkspace ?? null))
            @foreach (config('admin-navigation') as $group)
                @php
                    $items = collect($group['items'])->filter(
                        fn ($item) => isset($item['route'])
                            ? Route::has($item['route']) && Gate::allows($item['ability'])
                            : (($item['planned'] ?? false) && Gate::allows($item['ability'] ?? 'access-admin'))
                    );
                @endphp
                @if ($items->isNotEmpty())
                    <x-admin.sidebar-group :id="'admin-nav-group-'.$loop->index" :label="$group['label']" :items="$items">
                        @foreach ($items as $item)
                            <x-admin.sidebar-link
                                :href="isset($item['route']) ? route($item['route'], $item['parameters'] ?? []) : null"
                                :label="$item['label']"
                                :planned="$item['planned'] ?? false"
                                :icon="$item['icon'] ?? $group['icon']"
                                :active="isset($item['active']) && request()->routeIs($item['active']) && (!isset($item['inventory_kind']) || request()->route('kind') === $item['inventory_kind']) && (!isset($item['section_key']) || request()->route('section') === $item['section_key'])"
                            />
                        @endforeach
                    </x-admin.sidebar-group>
                @endif
            @endforeach
            @endif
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
        @if($activeDashboardProject ?? null)
            @can('update-admin-project',$activeDashboardProject->id)
                <a href="{{ route('admin.projects.index',['edit'=>1,'focus'=>'photo']) }}#project-images" aria-label="{{ ($sidebarProjectPhoto ?? null) ? 'Change project photo' : 'Attach project photo' }}" title="{{ ($sidebarProjectPhoto ?? null) ? 'Change project photo' : 'Attach project photo' }}" class="mt-2 flex min-h-9 items-center justify-center gap-2 rounded-xl px-2 text-xs font-semibold text-sky-300 hover:bg-white/5 hover:text-white">
                    <i class="fa-solid fa-camera" aria-hidden="true"></i><span data-sidebar-label>{{ ($sidebarProjectPhoto ?? null) ? 'Change project photo' : 'Attach project photo' }}</span>
                </a>
            @endcan
        @endif
    </footer>
</aside>
