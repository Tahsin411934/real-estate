<section class="project-section relative isolate overflow-hidden bg-linear-to-b from-[#f3f7ff] via-white to-[#edf4ff] py-12 sm:py-16" id="projects" aria-labelledby="projects-title">
    <div aria-hidden="true" class="pointer-events-none absolute inset-x-0 top-0 -z-10 h-72 bg-[radial-gradient(ellipse_at_top_right,#cbdfff,transparent_65%)]"></div>
    <div class="site-container">
        <header class="mx-auto mb-7 max-w-3xl text-center">
            <p class="mb-2 flex items-center justify-center gap-3 text-xs font-extrabold tracking-[.2em] text-[#102b50] uppercase before:h-0.5 before:w-8 before:bg-amber-500 after:h-0.5 after:w-8 after:bg-amber-500">Our projects</p>
            <h2 id="projects-title" class="text-4xl font-extrabold tracking-tight text-[#081f48] sm:text-5xl">Explore Our <span class="text-[#dfa019]">Projects</span></h2>
            <p class="mt-3 text-sm leading-relaxed text-[#244570] sm:text-base">Discover ongoing, upcoming and completed developments. Find a place to build your future together.</p>
        </header>
        <nav aria-label="Filter projects by status" class="project-filters mb-7 grid grid-cols-2 gap-3 lg:grid-cols-4">
            @foreach (['all' => ['All Projects', 'fa-border-all'], 'ongoing' => ['Ongoing', 'fa-play'], 'upcoming' => ['Upcoming', 'fa-calendar-days'], 'completed' => ['Completed', 'fa-circle-check']] as $key => [$label, $icon])
                <a href="{{ (request()->routeIs('website.home') ? route('website.home', ['status' => $key]) : route('website.projects.index', ['status' => $key])).'#projects' }}"
                   @if ($filter === $key) aria-current="true" @endif
                   @class(['flex min-h-12 items-center justify-center gap-2 rounded-2xl border px-3 py-3 text-sm font-bold shadow-sm sm:text-base',
                       'border-[#133f77] bg-linear-to-b from-[#103e7c] to-[#082955] text-white shadow-blue-900/20' => $filter === $key,
                       'border-blue-100 bg-white/85 text-[#102b50] hover:bg-blue-50' => $filter !== $key])>
                    <i class="fa-solid {{ $icon }}" aria-hidden="true"></i>{{ $label }} ({{ $counts[$key] }})
                </a>
            @endforeach
        </nav>
        @if ($featuredProject && (!method_exists($projects, 'currentPage') || $projects->currentPage() === 1))
            @php($project = $featuredProject)
            <article class="featured-project mb-7 grid overflow-hidden rounded-3xl border border-blue-100 bg-white shadow-xl shadow-blue-950/10 lg:grid-cols-[1.35fr_1fr]">
                <a href="{{ route('website.projects.show', $project->slug) }}" class="relative block">
                    <img src="{{ route('website.projects.image', [$project->slug, $project->cover_id]) }}" alt="{{ $project->cover_alt ?: $project->name }}" loading="lazy" width="960" height="600" class="aspect-[16/10] h-full w-full object-cover">
                    <div class="absolute top-5 left-5">@include('website::projects.status')</div>
                    @include('website::projects.concept-label')
                </a>
                <div class="featured-project-body flex flex-col justify-center p-6 sm:p-8 lg:p-10">
                    <p class="mb-3 text-xs font-extrabold tracking-[.16em] text-[#9a6509] uppercase">Featured project</p>
                    <h3 class="text-3xl font-extrabold tracking-tight text-[#081f48] sm:text-4xl">{{ $project->name }}</h3>
                    <p class="mt-2 text-sm text-[#244570]"><i class="fa-solid fa-location-dot mr-1" aria-hidden="true"></i>{{ implode(', ', array_filter([$project->address, $project->district])) }}</p>
                    @if ($project->description)<p class="featured-project-description mt-4 mb-5 leading-relaxed text-slate-600">{{ Str::limit($project->description, 190) }}</p>@endif
                    <div class="mt-3 border-y border-blue-100 py-4">@include('website::projects.metrics')</div>
                    <x-primary-button class="mt-6 self-start" :href="route('website.projects.show', $project->slug)">View project <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></x-primary-button>
                </div>
            </article>
        @endif
        @if ($projects->isNotEmpty())
            <div class="project-grid grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($projects as $project) @include('website::projects.card') @endforeach
            </div>
        @elseif (!$featuredProject)
            <p role="status" class="rounded-2xl border border-blue-100 bg-white p-8 text-center text-slate-600">No published {{ $filter === 'all' ? '' : $filter }} projects yet.</p>
        @endif
        @if (request()->routeIs('website.home'))
            <div class="mt-9 text-center"><x-primary-button :href="route('website.projects.index', ['status' => $filter])">View all projects <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></x-primary-button></div>
        @elseif ($projects->hasPages())
            <div class="mt-8">{{ $projects->links() }}</div>
        @endif
    </div>
</section>
