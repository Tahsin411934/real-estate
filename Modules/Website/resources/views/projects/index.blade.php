@extends('website::layouts.app')
@section('title', 'Our Projects | BuildSelf')
@section('content')
    <main class="projects-page">
        <section class="about-banner" aria-labelledby="projects-page-title">
            <div class="site-container">
                <nav class="about-breadcrumb" aria-label="Breadcrumb"><a href="{{ route('website.home') }}">Home</a><span aria-hidden="true">&rsaquo;</span><span aria-current="page">Projects</span></nav>
                <h1 id="projects-page-title">Our <span>Projects</span></h1>
                <p>Discover our ongoing, upcoming and completed real estate developments. Find a place to build your future together.</p>
            </div>
            <div class="masthead-edge" aria-hidden="true"></div>
        </section>

        @include('website::projects.section')

        <section class="about-intro site-container" aria-labelledby="development-heading">
            <div class="home-promo-media">
                <button class="home-promo-play" type="button" aria-label="Watch the BuildSelf project story" data-promo-video="lpzEd8gpWVM">
                    <img src="{{ asset('website/apartments-at-dusk-1600.webp') }}" alt="Modern residential apartments at dusk" decoding="async" loading="lazy" width="960" height="540">
                    <span class="home-promo-play-icon" aria-hidden="true"><svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5.75a.75.75 0 0 1 1.14-.64l10 6.25a.75.75 0 0 1 0 1.28l-10 6.25A.75.75 0 0 1 8 18.25z"/></svg></span>
                    <span class="home-promo-caption">Watch our story</span>
                </button>
            </div>
            <div class="about-intro-copy">
                <p class="about-eyebrow">OUR DEVELOPMENT</p>
                <h2 id="development-heading">Building communities through <span>real estate</span></h2>
                <p>Explore developments with people, communities and everyday living in mind. Review project locations, property details and status to find an opportunity that fits your plans.</p>
                <div class="projects-overview">
                    @foreach (['all' => ['fa-building', 'Projects'], 'ongoing' => ['fa-person-digging', 'Ongoing'], 'upcoming' => ['fa-calendar-days', 'Upcoming'], 'completed' => ['fa-circle-check', 'Completed']] as $key => [$icon, $label])
                        <div><i class="fa-solid {{ $icon }}" aria-hidden="true"></i><strong>{{ $counts[$key] }}</strong><span>{{ $label }}</span></div>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="projects-benefits site-container" aria-labelledby="benefits-heading">
            <header class="about-section-heading">
                <p class="about-eyebrow">WHY EXPLORE OUR PROJECTS</p>
                <h2 id="benefits-heading">Find the right place for <span>your next chapter</span></h2>
            </header>
            <div class="projects-benefit-grid">
                @foreach ([
                    ['fa-building', 'Project information', 'Review the details and specifications of each published development.'],
                    ['fa-location-dot', 'Explore locations', 'Compare project locations to find a place that suits your plans.'],
                    ['fa-people-group', 'Community living', 'Discover a cooperative approach to building your future together.'],
                    ['fa-comments', 'Personal guidance', 'Connect with our team to discuss your questions and next steps.'],
                ] as [$icon, $heading, $description])
                    <article><span class="about-icon"><i class="fa-solid {{ $icon }}" aria-hidden="true"></i></span><div><h3>{{ $heading }}</h3><p>{{ $description }}</p></div></article>
                @endforeach
            </div>
        </section>

    </main>
@endsection
