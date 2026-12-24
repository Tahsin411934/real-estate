@extends('website::layouts.app')
@section('title', $project->name.' | BuildSelf')
@section('content')
<main class="project-detail-page">
    @include('website::partials.page-banner', ['title' => $project->name])
    <div class="site-container">
        <nav class="project-detail-breadcrumb" aria-label="Breadcrumb"><a href="{{ route('website.home') }}">Home</a><span aria-hidden="true">/</span><a href="{{ route('website.projects.index') }}">Projects</a><span aria-hidden="true">/</span><span aria-current="page">{{ $project->name }}</span></nav>
        <header class="project-detail-header">
            <div>
                @include('website::projects.status')
                <h1>{{ $project->name }}</h1>
                <p><i class="fa-solid fa-location-dot" aria-hidden="true"></i> {{ implode(', ', array_filter([$project->address, $project->district])) ?: 'Contact us for location details' }}</p>
            </div>
            <span class="project-detail-code">Project reference <strong>{{ $project->code }}</strong></span>
        </header>
        <figure class="project-detail-cover">
            <img src="{{ route('website.projects.image', [$project->slug, $project->cover_id]) }}" alt="{{ $project->cover_alt ?: $project->name }}" width="1200" height="750" fetchpriority="high">
            @if (str_starts_with((string) $project->cover_alt, 'Architectural concept'))
                <figcaption>Architectural concept visualization. Actual project design and appearance may differ.</figcaption>
            @endif
        </figure>
        <div class="project-detail-layout">
            <div class="project-detail-main">
                <section class="project-detail-panel" aria-labelledby="project-overview">
                    <p class="about-eyebrow">PROJECT OVERVIEW</p>
                    <h2 id="project-overview">{{ $details['headline'] ?? 'Discover '.$project->name }}</h2>
                    @if (!empty($details['concept']))<span class="project-detail-sample">Sample project information</span>@endif
                    @if (!empty($details['overview']))
                        @foreach ($details['overview'] as $paragraph)<p>{{ $paragraph }}</p>@endforeach
                    @elseif ($project->description)
                        <p class="whitespace-pre-line">{{ $project->description }}</p>
                    @else
                        <p>Contact our team for the latest information about this project.</p>
                    @endif
                </section>
                <section class="project-detail-panel" aria-labelledby="project-specifications">
                    <h2 id="project-specifications">Project specifications</h2>
                    <p>Figures from the current project inventory.</p>
                    @include('website::projects.metrics')
                    @if ($project->min_sqft_rate !== null)
                        <div class="project-detail-rate">
                            <strong>{{ !empty($details['concept']) ? 'Illustrative demo rate' : 'Base asking rate' }}</strong>
                            <span>BDT {{ number_format($project->min_sqft_rate, 0) }}@if ($project->max_sqft_rate != $project->min_sqft_rate)–{{ number_format($project->max_sqft_rate, 0) }}@endif / sq ft</span>
                            <p>Flat base price = area × rate per sq ft. Parking, registration and other charges are excluded. Confirm final pricing with BuildSelf.</p>
                        </div>
                    @endif
                </section>
                @if (!empty($details['highlights']))
                    <section class="project-detail-panel" aria-labelledby="project-highlights">
                        <h2 id="project-highlights">{{ !empty($details['concept']) ? 'Concept highlights' : 'Project highlights' }}</h2>
                        <ul class="project-detail-highlights">@foreach ($details['highlights'] as $highlight)<li><i class="fa-solid fa-check" aria-hidden="true"></i><span>{{ $highlight }}</span></li>@endforeach</ul>
                    </section>
                @endif
                @if (!empty($details['considerations']))
                    <section class="project-detail-panel" aria-labelledby="project-amenities">
                        <h2 id="project-amenities">Amenities &amp; practical details</h2>
                        <p>Discuss these items with our team. Availability and specifications are subject to confirmation.</p>
                        <ul class="project-detail-considerations">@foreach ($details['considerations'] as $item)<li>{{ $item }}</li>@endforeach</ul>
                    </section>
                @endif
                <section class="project-detail-panel" aria-labelledby="project-location">
                    <h2 id="project-location">Location &amp; neighborhood</h2>
                    <address>{{ implode(', ', array_filter([$project->address, $project->district])) ?: 'Contact BuildSelf for the exact address.' }}</address>
                    @if (!empty($details['location_note']))<p>{{ $details['location_note'] }}</p>@endif
                    @if ($project->address || $project->district)
                        <a class="project-detail-text-link" href="https://www.google.com/maps/search/?api=1&amp;query={{ rawurlencode(implode(', ', array_filter([$project->address, $project->district]))) }}" target="_blank" rel="noopener noreferrer">Search this area on Maps <span aria-hidden="true">&nearr;</span></a>
                    @endif
                </section>
                @if ($images->count() > 1)
                    <section class="project-detail-panel" aria-labelledby="project-gallery-title">
                        <h2 id="project-gallery-title">Gallery</h2><p>Explore the project imagery. Concept images are illustrative.</p>
                        <div class="project-detail-gallery">
                            @foreach ($images as $image)
                                @php($url = route('website.projects.image', [$project->slug, $image->id]))
                                <a href="{{ $url }}" aria-label="View full image {{ $loop->iteration }}"><img src="{{ $url }}" alt="{{ $image->alt_text ?: $project->name.' image '.$loop->iteration }}" loading="lazy" decoding="async" width="640" height="400"></a>
                            @endforeach
                        </div>
                    </section>
                @endif
            </div>
            <aside class="project-detail-sidebar" aria-labelledby="project-enquiry">
                <div class="project-detail-enquiry">
                    <p class="about-eyebrow">LET'S TALK</p><h2 id="project-enquiry">Interested in this project?</h2><p>Ask about availability, approved plans, payment options and the next steps.</p>
                    <a class="btn-primary" href="{{ route('website.home', ['enquiry' => $project->name,'project'=>$project->id]) }}#contact">Send an enquiry <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
                    <a class="project-detail-call" href="tel:+8801711796046"><i class="fa-solid fa-phone" aria-hidden="true"></i> 01711-796046</a>
                    <a class="project-detail-text-link" href="https://wa.me/8801711796046?text={{ rawurlencode('Hello BuildSelf, I would like to know more about '.$project->name.'.') }}" target="_blank" rel="noopener noreferrer">Chat on WhatsApp &nearr;</a>
                    <p class="project-detail-office">Our team is available during office hours.</p>
                </div>
                <div class="project-detail-steps"><h3>What happens next?</h3><ol><li>Share your requirements</li><li>Discuss project details with our team</li><li>Review documents and arrange a visit</li></ol></div>
            </aside>
        </div>
    </div>
</main>
@endsection
