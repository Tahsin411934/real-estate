@extends('website::layouts.app')

@section('title', 'About BuildSelf | Financial Transparency and Smart Technology')

@section('content')
<main class="about-page about-refined">
    <section class="about-banner" aria-labelledby="about-title">
        <div class="site-container">
            <nav class="about-breadcrumb" aria-label="Breadcrumb"><a href="{{ route('website.home') }}">Home</a><span aria-hidden="true">&rsaquo;</span><span aria-current="page">About Us</span></nav>
            <h1 id="about-title">About <span>Us</span></h1>
            <h2 class="mt-2 max-w-3xl text-xl font-base leading-relaxed">Building Dreams Together &mdash; Powered by 100% Financial Transparency &amp; Smart Technology</h2>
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
            <p class="about-eyebrow">WHO WE ARE</p>
            <h2>Building Together.<br><span>Growing with Trust.</span></h2>
            <p>Welcome to BuildSelf, a pioneer in modern, community-driven Share-Based Property Development Accounts System.</p>
            <p>In a share-based project, trust is built on absolute financial clarity. To ensure every shareholder has complete visibility into their investment, we have engineered our dedicated Real Estate ERP &amp; Shareholder Portal.</p>
            <p>Whether you are residing locally or abroad, our platform gives you 24/7 access to your share ledger, construction expenditure tracking, instant QR-verified PDF money receipts, automated SMS alerts, and live site progress updates using the web portal as well as your Android &amp; iOS app.</p>
        </div>
    </section>

    <section class="site-container about-purpose" id="how-it-works" aria-labelledby="shareholder-trust-heading">
        <header class="about-section-heading about-trust-heading"><p class="about-eyebrow">BUILT ON TRANSPARENCY</p><h2 id="shareholder-trust-heading">Why Shareholders Trust Us</h2><p>Technology that brings clarity, confidence and control.</p></header>
        <div class="about-purpose-grid about-trust-grid">
            <article><span class="about-icon"><i class="fa-solid fa-chart-line" aria-hidden="true"></i></span><div><h3>Complete Cost Transparency</h3><p>Real-time digital tracking of land share registration, material procurement, and construction expenses.</p></div></article>
            <article><span class="about-icon"><i class="fa-solid fa-folder-open" aria-hidden="true"></i></span><div><h3>Dedicated Shareholder Ecosystem</h3><p>Instant PDF receipts, automated payment reminders, and a secure digital document vault at your fingertips.</p></div></article>
            <article class="about-commitment"><span class="about-icon"><i class="fa-solid fa-handshake" aria-hidden="true"></i></span><div><h3>Our Commitment</h3><p>To redefine share-based real estate in Bangladesh by combining collaborative ownership with enterprise-grade digital transparency—ensuring complete peace of mind for every shareholder.</p></div></article>
        </div>
    </section>

    <section class="site-container about-beliefs" aria-label="Our mission, vision and core values">
        <div class="about-beliefs-grid">
            <article class="about-belief">
                <span class="about-belief-number" aria-hidden="true">01.</span>
                <h2>Our Mission</h2>
                <p class="font-semibold">To empower share-based real estate ventures with zero-error accounting precision, real-time financial transparency, and complete digital accountability.</p>
                <p>At BuildSelf, our mission is to simplify and automate the complex financial workflows of collaborative property development. We are dedicated to providing both management and shareholders with instant, audit-ready visibility into every land share contribution, construction expense, contractor bill, and installment ledger.</p>
                <p>Through our purpose-built Share-Based Real Estate Accounting ERP, we strive to eliminate manual discrepancies, enforce disciplined cost control, and build unwavering trust among co-owners—anywhere in the world.</p>
            </article>
            <article class="about-belief">
                <span class="about-belief-number" aria-hidden="true">02.</span>
                <h2>Our Vision</h2>
                <p class="font-semibold">To set the highest benchmark in share-based real estate accounting through zero-error precision, absolute financial transparency, and digital trust.</p>
                <p>At BuildSelf, our vision is to eliminate financial ambiguity from collaborative property development. We aspire to build an automated, audit-ready accounting ecosystem where every shareholder’s equity, land share cost, construction expenditure, contractor bill, and installment ledger is tracked in real time—empowering both management and co-owners with complete peace of mind.</p>
            </article>
        </div>
        <article class="about-values">
            <header><div><p class="about-eyebrow">WHAT DRIVES US</p><h2>Our Core Values</h2></div><p>The principles that guide our technology, our team, and our commitment to every shareholder.</p></header>
            <ul>
                <li><i class="fa-solid fa-calculator" aria-hidden="true"></i><h3>Zero-Error Accounting Precision</h3><p>Maintaining accurate, transparent, and fully auditable digital ledgers for every shareholder deposit, voucher, and project cost allocation.</p></li>
                <li><i class="fa-solid fa-chart-column" aria-hidden="true"></i><h3>Real-Time Shareholder Accountability</h3><p>Delivering instant clarity on every financial transaction through live ledgers, QR-verified PDF money receipts, and automated SMS/Email confirmations.</p></li>
                <li><i class="fa-solid fa-shield-halved" aria-hidden="true"></i><h3>Integrity &amp; Bank-Grade Security</h3><p>Safeguarding sensitive accounting records and shareholder data with strict approval workflows, audit logs, and role-based access control.</p></li>
                <li><i class="fa-solid fa-coins" aria-hidden="true"></i><h3>Disciplined Cost Control</h3><p>Preventing material wastage and budget overruns through digital requisition approvals, live site stock tracking, and verified contractor billing.</p></li>
                <li><i class="fa-solid fa-gears" aria-hidden="true"></i><h3>Simplicity Through Automation</h3><p>Transforming complex share-based real estate accounting into an effortless, one-click digital experience accessible anytime from anywhere in the world.</p></li>
            </ul>
        </article>
    </section>
    <section class="site-container about-final-cta" aria-labelledby="about-cta-title">
        <div class="about-final-panel"><div class="about-final-image" role="img" aria-label="BuildSelf residential architecture"></div><div class="about-final-copy"><p class="about-eyebrow">YOUR NEXT CHAPTER STARTS HERE</p><h2 id="about-cta-title">A Shared Vision. A Place to Call Home.</h2><p>Discover a smarter, more transparent approach to property ownership with BuildSelf.</p></div><div class="about-final-actions"><a class="btn-primary" href="{{ route('website.projects.index') }}">Explore Projects <span aria-hidden="true">&rarr;</span></a><a class="site-button" href="{{ route('members.join') }}">Become a Member</a></div></div>
    </section>
</main>
@endsection
