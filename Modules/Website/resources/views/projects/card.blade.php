<article class="project-card group overflow-hidden rounded-2xl border border-blue-100 bg-white shadow-lg shadow-blue-950/10 transition-shadow hover:shadow-xl">
    <a href="{{ route('website.projects.show', $project->slug) }}" class="project-card-link flex h-full flex-col focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-amber-500">
        <div class="relative">
            <img src="{{ route('website.projects.image', [$project->slug, $project->cover_id]) }}" alt="{{ $project->cover_alt ?: $project->name }}"
                 loading="lazy" width="640" height="400" class="aspect-[16/10] w-full bg-slate-100 object-cover">
            <div class="absolute top-3 left-3">@include('website::projects.status')</div>
        </div>
        <div class="project-card-body flex flex-1 flex-col p-4 sm:p-5">
            <div class="mb-4 flex items-start justify-between gap-3">
                <div>
                    <h3 class="text-xl font-extrabold tracking-tight text-[#081f48]">{{ $project->name }}</h3>
                    <p class="mt-1 text-xs font-medium text-[#244570]"><i class="fa-solid fa-location-dot mr-1" aria-hidden="true"></i>{{ implode(', ', array_filter([$project->address, $project->district])) }}</p>
                </div>
                <span class="btn-primary size-9 min-h-9 shrink-0 rounded-lg px-0" aria-hidden="true"><i class="fa-solid fa-arrow-right"></i></span>
            </div>
            @include('website::projects.metrics')
        </div>
    </a>
</article>
