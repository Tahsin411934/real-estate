@extends('website::layouts.app')

@section('title', 'About BuildSelf | Financial Transparency and Smart Technology')

@section('content')
<main class="about-page">
    <section class="about-banner" aria-labelledby="about-title">
        <div class="site-container">
            <nav class="about-breadcrumb" aria-label="Breadcrumb"><a href="{{ route('website.home') }}">Home</a><span aria-hidden="true">&rsaquo;</span><span aria-current="page">About Us</span></nav>
            <h1 id="about-title">About <span>BuildSelf</span></h1>
            <p>Community-driven, share-based property development powered by financial transparency and smart technology.</p>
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
            <h2 id="who-heading">Building Dreams <span>Together</span></h2>
            <p class="about-intro-lead">Powered by 100% Financial Transparency &amp; Smart Technology</p>
            <p>Welcome to BuildSelf, a pioneer in modern, community-driven Share-Based Property Development Accounts System.</p>
            <p>In a share-based project, trust is built on absolute financial clarity. To ensure every shareholder has complete visibility into their investment, we have engineered our dedicated Real Estate ERP &amp; Shareholder Portal.</p>
            <p>Whether you are residing locally or abroad, our platform gives you 24/7 access to your share ledger, construction expenditure tracking, instant QR-verified PDF money receipts, automated SMS alerts, and live site progress updates using the web portal as well as your Android &amp; iOS app.</p>
            <div class="about-principles">
                @foreach (['fa-chart-line' => 'Financial transparency', 'fa-file-invoice' => 'QR-verified receipts', 'fa-mobile-screen-button' => 'Connected access'] as $icon => $label)
                    <div><i class="fa-solid {{ $icon }}" aria-hidden="true"></i><span>{{ $label }}</span></div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="site-container about-purpose" aria-labelledby="shareholder-trust-heading">
        <header class="about-section-heading about-trust-heading"><p class="about-eyebrow">SHAREHOLDER CONFIDENCE</p><h2 id="shareholder-trust-heading">Why Shareholders Trust <span>Our Software/App</span></h2></header>
        <div class="about-purpose-grid about-trust-grid">
            <article><span class="about-icon"><i class="fa-solid fa-chart-line" aria-hidden="true"></i></span><div><h3>Complete Cost Transparency</h3><p>Real-time digital tracking of land share registration, material procurement, and construction expenses.</p></div></article>
            <article><span class="about-icon"><i class="fa-solid fa-folder-open" aria-hidden="true"></i></span><div><h3>Dedicated Shareholder Ecosystem</h3><p>Instant PDF receipts, automated payment reminders, and a secure digital document vault at your fingertips.</p></div></article>
            <article class="about-commitment"><span class="about-icon"><i class="fa-solid fa-handshake" aria-hidden="true"></i></span><div><h3>Our Commitment</h3><p>To redefine share-based real estate in Bangladesh by combining collaborative ownership with enterprise-grade digital transparency—ensuring complete peace of mind for every shareholder.</p></div></article>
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
            <article><i class="fa-solid fa-users" aria-hidden="true"></i><h3>Shareholder assistance</h3><p>Sign in to your Shareholder Portal or contact our team for help with your account.</p><a href="{{ route('login') }}">Shareholder Portal <span aria-hidden="true">&rarr;</span></a></article>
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
