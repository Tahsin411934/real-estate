@extends('website::layouts.app')

@section('title', 'About BuildSelf | Financial Transparency and Smart Technology')

@section('content')
<main class="about-page">
    <section class="about-banner" aria-labelledby="about-title">
        <div class="site-container">
            <nav class="about-breadcrumb" aria-label="Breadcrumb"><a href="{{ route('website.home') }}">Home</a><span aria-hidden="true">&rsaquo;</span><span aria-current="page">About Us</span></nav>
            <h1 id="about-title">About <span>Us</span></h1>
            <h2 class="mt-4 max-w-3xl text-xl font-semibold leading-relaxed">Building Dreams Together &mdash; Powered by 100% Financial Transparency &amp; Smart Technology</h2>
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

    <section class="site-container py-10 text-base leading-relaxed [&_h2]:mb-4 [&_h2]:text-2xl [&_h2]:font-bold [&_p]:mb-4" aria-label="Our mission, vision and core values">
        <div class="grid gap-8 lg:grid-cols-2">
            <article class="rounded-xl bg-white p-6">
                <h2>Our Mission</h2>
                <p class="font-semibold">To empower share-based real estate ventures with zero-error accounting precision, real-time financial transparency, and complete digital accountability.</p>
                <p>At BuildSelf, our mission is to simplify and automate the complex financial workflows of collaborative property development. We are dedicated to providing both management and shareholders with instant, audit-ready visibility into every land share contribution, construction expense, contractor bill, and installment ledger.</p>
                <p>Through our purpose-built Share-Based Real Estate Accounting ERP, we strive to eliminate manual discrepancies, enforce disciplined cost control, and build unwavering trust among co-owners—anywhere in the world.</p>
            </article>
            <article class="rounded-xl bg-white p-6">
                <h2>Our Vision</h2>
                <p class="font-semibold">To set the highest benchmark in share-based real estate accounting through zero-error precision, absolute financial transparency, and digital trust.</p>
                <p>At BuildSelf, our vision is to eliminate financial ambiguity from collaborative property development. We aspire to build an automated, audit-ready accounting ecosystem where every shareholder’s equity, land share cost, construction expenditure, contractor bill, and installment ledger is tracked in real time—empowering both management and co-owners with complete peace of mind.</p>
            </article>
        </div>
        <article class="mt-8 rounded-xl bg-[#12294b] p-6 text-white">
            <h2 class="text-[#ffc85c]">Core Values</h2>
            <ul class="list-disc space-y-4 pl-5">
                <li><strong>Zero-Error Accounting Precision:</strong> Maintaining accurate, transparent, and fully auditable digital ledgers for every shareholder deposit, voucher, and project cost allocation.</li>
                <li><strong>Real-Time Shareholder Accountability:</strong> Delivering instant clarity on every financial transaction through live ledgers, QR-verified PDF money receipts, and automated SMS/Email confirmations.</li>
                <li><strong>Integrity &amp; Bank-Grade Security:</strong> Safeguarding sensitive accounting records and shareholder data with strict approval workflows, audit logs, and role-based access control.</li>
                <li><strong>Disciplined Cost Control:</strong> Preventing material wastage and budget overruns through digital requisition approvals, live site stock tracking, and verified contractor billing.</li>
                <li><strong>Simplicity Through Automation:</strong> Transforming complex share-based real estate accounting into an effortless, one-click digital experience accessible anytime from anywhere in the world.</li>
            </ul>
        </article>
    </section>
</main>
@endsection
