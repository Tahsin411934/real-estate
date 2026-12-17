@extends('website::layouts.app')

@section('title', 'About BuildSelf | Building Better Communities')

@section('content')
<main class="about-page">
    <section class="about-banner" aria-labelledby="about-title">
        <div class="site-container">
            <nav class="about-breadcrumb" aria-label="Breadcrumb"><a href="{{ route('website.home') }}">Home</a><span aria-hidden="true">&rsaquo;</span><span aria-current="page">About Us</span></nav>
            <h1 id="about-title">About <span>BuildSelf</span></h1>
            <p>A shared vision for modern, community-driven real estate.</p>
        </div>
        <div class="masthead-edge" aria-hidden="true"></div>
    </section>

    <section class="about-intro site-container" aria-labelledby="who-heading">
        <div class="home-promo-media">
            <button class="home-promo-play" type="button" aria-label="Play the BuildSelf story" data-promo-video="lpzEd8gpWVM">
                <img src="{{ asset('website/apartments-at-dusk-1600.webp') }}" alt="Modern residential apartments surrounded by greenery" width="960" height="540" decoding="async" loading="lazy">
                <span class="home-promo-play-icon" aria-hidden="true"><svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5.75a.75.75 0 0 1 1.14-.64l10 6.25a.75.75 0 0 1 0 1.28l-10 6.25A.75.75 0 0 1 8 18.25z"/></svg></span>
                <span class="home-promo-caption">Watch our story</span>
            </button>
        </div>
        <div class="about-intro-copy">
            <p class="about-eyebrow">WHO WE ARE</p>
            <h2 id="who-heading">Building better <span>communities</span></h2>
            <p>BuildSelf brings people together around a shared vision for real estate. We connect planning, financing, construction and property management to help communities follow their projects from the first idea to a place they can call home.</p>
            <p>Our approach puts clear communication, shared participation and visibility at the heart of the property journey.</p>
            <div class="about-principles">
                @foreach (['fa-building' => 'Thoughtful planning', 'fa-people-group' => 'Community first', 'fa-eye' => 'Clear communication'] as $icon => $label)
                    <div><i class="fa-solid {{ $icon }}" aria-hidden="true"></i><span>{{ $label }}</span></div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="site-container about-purpose" aria-label="Our mission, vision and values">
        <div class="about-purpose-grid">
            <article><span class="about-icon"><i class="fa-solid fa-bullseye" aria-hidden="true"></i></span><div><h2>Our mission</h2><p>To bring people together to plan and build thoughtful real estate projects that support comfortable living and stronger communities.</p></div></article>
            <article><span class="about-icon"><i class="fa-regular fa-eye" aria-hidden="true"></i></span><div><h2>Our vision</h2><p>To make cooperative property development easier to understand, participate in and follow, from planning to long-term ownership.</p></div></article>
            <article><span class="about-icon"><i class="fa-regular fa-gem" aria-hidden="true"></i></span><div><h2>Our values</h2><ul><li>Transparency and trust</li><li>Quality and care</li><li>Community first</li><li>Long-term commitment</li></ul></div></article>
        </div>
    </section>

    <section class="about-journey site-container" id="how-it-works" aria-labelledby="journey-heading">
        <header class="about-section-heading"><p class="about-eyebrow">THE PROPERTY JOURNEY</p><h2 id="journey-heading">From shared vision to <span>your future home</span></h2><p>A clear path through each stage of a cooperative real estate project.</p></header>
        <ol class="about-steps">
            @foreach ([
                ['fa-compass', 'Explore', 'Discover projects, locations and property details that match your plans.'],
                ['fa-comments', 'Connect', 'Talk with our team about the project and the participation process.'],
                ['fa-map', 'Plan', 'Understand your booking, payment schedule and project milestones.'],
                ['fa-building', 'Follow progress', 'Stay connected with the team as your project moves forward.'],
                ['fa-house', 'Build together', 'Work towards shared ownership and a community to call home.'],
            ] as [$icon, $heading, $description])
                <li><span class="about-step-icon"><i class="fa-solid {{ $icon }}" aria-hidden="true"></i></span><span class="about-step-number">0{{ $loop->iteration }}</span><h3>{{ $heading }}</h3><p>{{ $description }}</p></li>
            @endforeach
        </ol>
    </section>

    <section class="about-team site-container" aria-labelledby="team-heading">
        <header class="about-section-heading"><p class="about-eyebrow">PEOPLE &amp; COMMUNITY</p><h2 id="team-heading">Here for every step of <span>your journey</span></h2><p>Connect with BuildSelf for project information, member assistance and support.</p></header>
        <div class="about-support-grid">
            <article><i class="fa-solid fa-building" aria-hidden="true"></i><h3>Project enquiries</h3><p>Explore the details and discuss the next steps for your preferred project.</p><a href="{{ route('website.projects.index') }}">Explore projects <span aria-hidden="true">&rarr;</span></a></article>
            <article><i class="fa-solid fa-users" aria-hidden="true"></i><h3>Member assistance</h3><p>Sign in to your Customer Portal or contact our team for help with your account.</p><a href="{{ route('login') }}">Customer Portal <span aria-hidden="true">&rarr;</span></a></article>
            <article><i class="fa-solid fa-headset" aria-hidden="true"></i><h3>Talk to our team</h3><p>Have a question about BuildSelf? Reach us during office hours.</p><a href="tel:+8801711796046">01711-796046 <span aria-hidden="true">&rarr;</span></a></article>
        </div>
    </section>

    <section class="site-container about-contact" aria-labelledby="contact-heading">
        <div class="about-contact-panel">
            <div class="about-contact-image" role="img" aria-label="Residential architecture at dusk"></div>
            <div><h2 id="contact-heading">Be part of our growing <span>community</span></h2><p>Explore our projects and take the next step towards your future with BuildSelf.</p><div class="about-contact-actions"><x-primary-button :href="route('website.projects.index')">Explore projects &rarr;</x-primary-button><a class="site-button site-button-outline" href="mailto:buildselfbd@gmail.com">Contact us</a></div></div>
        </div>
    </section>
</main>
@endsection
