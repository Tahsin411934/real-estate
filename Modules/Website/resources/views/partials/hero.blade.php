<section class="relative mx-auto flex min-h-[inherit] w-[90%] max-w-[1460px] flex-col items-start justify-center pt-26 pb-20 sm:pt-28 sm:pb-24 lg:pt-27 lg:pb-26" aria-labelledby="hero-title">
    <p class="mb-4 flex items-center gap-3 text-xs leading-relaxed font-bold tracking-[.16em] text-[#eff5ff] uppercase after:h-[3px] after:w-10 after:shrink-0 after:rounded-full after:bg-[#ffc85c]">Build your property, yourself.</p>
    <h1 id="hero-title" class="max-w-[690px] text-[clamp(2.35rem,4.2vw,3.5rem)] leading-[1.06] font-extrabold tracking-[-.045em]">
        Manage, Build &amp; Own<br class="max-sm:hidden">
        Your <em class="text-[#ffc85c] not-italic">Real Estate Together</em>
    </h1>
    <p class="mt-4 max-w-[470px] text-base leading-relaxed text-[#ebf2fc] sm:text-lg" id="about">Plan, finance, construct and manage cooperative residential projects transparently with your community.</p>

    <div class="mt-6 flex flex-wrap items-center gap-3">
        <x-primary-button class="px-6" :href="auth()->check() ? route('dashboard') : route('login')">
            Get Started <span aria-hidden="true">→</span>
        </x-primary-button>
        <a class="site-button site-button-outline px-6" href="{{ route('website.projects.index') }}">Explore Projects</a>
    </div>
</section>
