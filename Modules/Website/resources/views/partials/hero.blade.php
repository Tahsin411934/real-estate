<section class="site-container hero-content relative flex min-h-[inherit] flex-col items-start justify-center pt-26 pb-20 sm:pt-28 sm:pb-24 lg:pt-27 lg:pb-26" aria-labelledby="hero-title">
    <p class="mb-4 flex items-center gap-3 text-xs leading-relaxed font-bold tracking-[.16em] text-[#eff5ff] uppercase after:h-[3px] after:w-10 after:shrink-0 after:rounded-full after:bg-[#ffc85c]">Build your property, yourself.</p>
    <h1 id="hero-title" class="hero-heading max-w-[640px] font-extrabold">
        <span class="hero-heading-line">Every share, every brick,</span>
        <span class="hero-heading-line">every floor &mdash;</span>
        <span class="hero-heading-line text-[#ffc85c]">transparently accounted for.</span>
    </h1>
    <p class="mt-4 max-w-[570px] text-base leading-relaxed text-[#ebf2fc]">Enterprise Land-Share Real Estate ERP &amp; Member Transparency Portal engineered by <strong>Build Self</strong> under the leadership of CEO <strong>Md. Iqbal Hasan.</strong> Complete control from share installments and flat allocation to site inventory and material requisitions.</p>

    <div class="mt-6 flex flex-wrap items-center gap-3">
        <x-primary-button class="px-6" :href="auth()->check() ? route('dashboard') : route('login')">
            Get Started <span aria-hidden="true">→</span>
        </x-primary-button>
        <a class="site-button site-button-outline px-6" href="{{ route('website.projects.index') }}">Explore Projects</a>
    </div>
    <button class="hero-video-trigger" type="button" data-dialog-open="hero-video-dialog" aria-label="Watch Our Story" aria-haspopup="dialog" aria-controls="hero-video-dialog">
        <span class="hero-story-icon" aria-hidden="true"><svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5.75a.75.75 0 0 1 1.14-.64l10 6.25a.75.75 0 0 1 0 1.28l-10 6.25A.75.75 0 0 1 8 18.25z"/></svg></span>
        <span class="hero-story-label"><strong>Watch Our Story</strong><span>Play video</span></span>
    </button>
</section>
