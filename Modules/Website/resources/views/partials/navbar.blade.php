<header class="site-header z-20 w-full text-white {{ request()->routeIs('website.home', 'website.about', 'website.projects.*', 'website.privacy', 'website.terms', 'members.join') ? 'absolute inset-x-0 top-0 bg-transparent' : 'relative bg-[#102b50]' }}" data-menu-root>
    <div class="site-container flex min-h-[76px] items-center justify-between gap-7.5">
        <a class="inline-flex items-center gap-2.5 whitespace-nowrap" href="{{ route('website.home') }}">
            <span class="brand-mark" aria-hidden="true"><i></i><i></i><i></i></span>
            <span>
                <strong class="block text-[clamp(1.65rem,2.5vw,2.15rem)] leading-none font-extrabold tracking-[-.055em]">Build<span class="text-[#ffc85c]">Self</span></strong>
                <small class="mt-1.5 block text-[.72rem] max-[630px]:hidden"> Share based Project's Account Management System</small>
            </span>
        </a>

        <button type="button" class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg border border-white bg-[#102d54] px-3 py-2 min-[1281px]:hidden" data-menu-toggle
                aria-label="Open navigation menu" aria-controls="public-navigation" aria-expanded="false">
            <svg aria-hidden="true" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>

        <nav class="items-center gap-5 min-[1281px]:flex max-[1280px]:absolute max-[1280px]:inset-x-[5%] max-[1280px]:top-full max-[1280px]:grid max-[1280px]:gap-4 max-[1280px]:rounded-xl max-[1280px]:bg-[#132f53] max-[1280px]:p-4 max-[1280px]:shadow-xl max-[1280px]:[&:not(.is-open)]:hidden" id="public-navigation" aria-label="Main navigation" data-menu-panel>
            <div class="flex gap-4 text-[.875rem] font-semibold whitespace-nowrap max-[1280px]:flex-col max-[1280px]:gap-0 [&>a]:relative [&>a]:hover:text-[#ffcf68] max-[1280px]:[&>a]:px-1 max-[1280px]:[&>a]:py-2.5">
                <a href="{{ route('website.home') }}" @if (request()->routeIs('website.home')) aria-current="page" @endif>Home</a>
                <a href="{{ route('website.about') }}" @if (request()->routeIs('website.about')) aria-current="page" @endif>About Us</a>
                <a href="{{ route('website.projects.index') }}" @if (request()->routeIs('website.projects.index')) aria-current="page" @endif
                   class="{{ request()->routeIs('website.projects.*') ? 'text-[#ffcf68]' : '' }}">Projects</a>
                <a href="{{ route('website.about') }}#how-it-works">How It Works</a>
                <a href="{{ route('website.terms') }}" @if (request()->routeIs('website.terms')) aria-current="page" @endif>Terms &amp; Conditions</a>
                <a href="{{ route('website.home') }}#contact">Contact Us</a>
            </div>
            <div class="flex items-center gap-3">
                @auth
                    <x-primary-button :href="route('dashboard')">Dashboard</x-primary-button>
                @else
                    <a class="site-button site-button-outline" href="{{ route('login') }}" @if (request()->routeIs('login')) aria-current="page" @endif>Login</a>
                @endauth
                <a class="btn-primary" href="{{ route('members.join') }}" @if(request()->routeIs('members.join')) aria-current="page" @endif>Become a Member</a>
            </div>
        </nav>
    </div>
</header>
