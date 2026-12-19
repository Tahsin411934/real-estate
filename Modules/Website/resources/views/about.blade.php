@extends('website::layouts.app')

@section('title', 'About BuildSelf | Financial Transparency and Smart Technology')

@section('content')
<main class="about-page">
    <section class="about-banner" aria-labelledby="about-title">
        <div class="site-container">
            <nav class="about-breadcrumb" aria-label="Breadcrumb"><a href="{{ route('website.home') }}">Home</a><span aria-hidden="true">&rsaquo;</span><span aria-current="page">About Us</span></nav>
            <h1 id="about-title">About <span>Us</span></h1>
            <p>Building Dreams Together &mdash; Powered by 100% Financial Transparency &amp; Smart Technology</p>
        </div>
        <div class="masthead-edge" aria-hidden="true"></div>
    </section>

    <section class="about-intro site-container" aria-label="Welcome to BuildSelf">
        <div class="home-promo-media">
            <button class="home-promo-play" type="button" aria-label="Play the BuildSelf story" data-promo-video="lpzEd8gpWVM">
                <img src="{{ asset('website/apartments-at-dusk-1600.webp') }}" alt="Modern residential apartments surrounded by greenery" width="960" height="540" decoding="async" loading="lazy">
                <span class="home-promo-play-icon" aria-hidden="true"><svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5.75a.75.75 0 0 1 1.14-.64l10 6.25a.75.75 0 0 1 0 1.28l-10 6.25A.75.75 0 0 1 8 18.25z"/></svg></span>
                <span class="home-promo-caption">Watch our story</span>
            </button>
        </div>
        <div class="about-intro-copy">
            <p>Welcome to BuildSelf, a pioneer in modern, community-driven Share-Based Property Development Accounts System.</p>
            <p>In a share-based project, trust is built on absolute financial clarity. To ensure every shareholder has complete visibility into their investment, we have engineered our dedicated Real Estate ERP &amp; Shareholder Portal.</p>
            <p>Whether you are residing locally or abroad, our platform gives you 24/7 access to your share ledger, construction expenditure tracking, instant QR-verified PDF money receipts, automated SMS alerts, and live site progress updates using the web portal as well as your Android &amp; iOS app.</p>
        </div>
    </section>

    <section class="site-container about-purpose" id="how-it-works" aria-labelledby="shareholder-trust-heading">
        <header class="about-section-heading about-trust-heading"><h2 id="shareholder-trust-heading">Why Shareholders Trust <span>our Software/App</span></h2></header>
        <div class="about-purpose-grid about-trust-grid">
            <article><span class="about-icon"><i class="fa-solid fa-chart-line" aria-hidden="true"></i></span><div><h3>Complete Cost Transparency</h3><p>Real-time digital tracking of land share registration, material procurement, and construction expenses.</p></div></article>
            <article><span class="about-icon"><i class="fa-solid fa-folder-open" aria-hidden="true"></i></span><div><h3>Dedicated Shareholder Ecosystem</h3><p>Instant PDF receipts, automated payment reminders, and a secure digital document vault at your fingertips.</p></div></article>
            <article class="about-commitment"><span class="about-icon"><i class="fa-solid fa-handshake" aria-hidden="true"></i></span><div><h3>Our Commitment</h3><p>To redefine share-based real estate in Bangladesh by combining collaborative ownership with enterprise-grade digital transparency—ensuring complete peace of mind for every shareholder.</p></div></article>
        </div>
    </section>

</main>
@endsection
