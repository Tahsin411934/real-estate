@extends('website::layouts.app')

@section('title', $project->name.' | BuildSelf')

@section('content')
    <main class="mx-auto w-[90%] max-w-[1280px] py-8 sm:py-12">
        <a href="{{ route('website.projects.index') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-[#102b50] underline-offset-4 hover:underline">
            <span aria-hidden="true">←</span> All projects
        </a>
        <header class="my-5 sm:my-7">
            <h1 class="text-4xl font-extrabold tracking-tight text-[#102b50] sm:text-5xl">{{ $project->name }}</h1>
            @if ($project->address || $project->district)
                <p class="mt-2 text-slate-600">{{ implode(', ', array_filter([$project->address, $project->district])) }}</p>
            @endif
        </header>
        <img src="{{ route('website.projects.image', [$project->slug, $project->cover_id]) }}"
             alt="{{ $project->cover_alt ?: $project->name }}"
             width="1200" height="600" fetchpriority="high" class="aspect-[16/9] w-full rounded-2xl object-cover sm:aspect-[2/1]">
        @if (str_starts_with((string) $project->cover_alt, 'Architectural concept'))
            <p class="mt-3 text-sm text-slate-500">Architectural concept visualization. Actual project design and appearance may differ.</p>
        @endif

        @if ($project->description)
            <section aria-label="Project overview" class="mt-8 max-w-3xl">
                <p class="leading-relaxed whitespace-pre-line text-slate-700">{{ $project->description }}</p>
            </section>
        @endif

        @if ($images->count() > 1)
            <section class="mt-10" aria-labelledby="project-gallery-title">
                <h2 id="project-gallery-title" class="mb-4 text-2xl font-bold text-[#102b50]">Gallery</h2>
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($images as $image)
                        @php($url = route('website.projects.image', [$project->slug, $image->id]))
                        <a href="{{ $url }}" class="block overflow-hidden rounded-xl" aria-label="View full image {{ $loop->iteration }}">
                            <img src="{{ $url }}" alt="{{ $image->alt_text ?: $project->name.' photo '.$loop->iteration }}"
                                 loading="lazy" width="640" height="400" class="aspect-[16/10] w-full object-cover">
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
    </main>
@endsection
