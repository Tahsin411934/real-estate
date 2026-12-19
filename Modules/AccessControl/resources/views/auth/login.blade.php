@extends('website::layouts.app')

@section('title', 'Sign In | BuildSelf')
@section('body-class', 'bg-[#12294b] text-[#142238]')

@push('styles')
@endpush

@section('content')
    <main class="grid flex-1 grid-cols-1 min-[641px]:grid-cols-[minmax(0,1.1fr)_minmax(0,1fr)] min-[881px]:grid-cols-[minmax(0,1.8fr)_minmax(0,1fr)]">
        <section class="sign-in-hero relative isolate flex min-w-0 flex-col items-start overflow-hidden px-5.5 py-7 text-white min-[641px]:px-6 min-[641px]:py-8 min-[881px]:p-[clamp(2rem,4.2vw,4.5rem)] [&>a]:max-[640px]:hidden" aria-labelledby="sign-in-hero-title">


            <div class="max-w-[530px] py-2 min-[641px]:my-auto min-[641px]:pt-[clamp(2rem,5vh,4rem)] min-[641px]:pb-11">
                <h2 id="sign-in-hero-title" class="text-[clamp(2.35rem,3.65vw,4.2rem)] leading-[1.04] font-extrabold tracking-[-.055em] text-balance">Manage Your<br>Real Estate Business<br><em class="text-[#f0bf64] not-italic">End-to-End</em></h2>
                <p class="mt-5 mb-4 max-w-[440px] text-[clamp(1rem,1.4vw,1.23rem)] leading-relaxed text-[#f0f5fe] after:mt-4 after:block after:h-1 after:w-14 after:rounded-full after:bg-[#f0bf64]">Plan projects, manage flat sales, track payments and coordinate construction in one workspace.</p>
                <ul class="grid max-w-[450px] grid-cols-3 gap-2.5 min-[881px]:grid-cols-4 [&>li]:grid [&>li]:min-h-[84px] [&>li]:content-center [&>li]:gap-1.5 [&>li]:rounded-xl [&>li]:border [&>li]:border-white/10 [&>li]:bg-[#7190ba35] [&>li]:px-1 [&>li]:py-2 [&>li]:text-center [&>li]:text-xs [&>li]:leading-tight [&>li]:font-semibold [&>li>span]:text-[1.6rem] [&>li>span]:leading-none" aria-label="BuildSelf platform features">
                    <li><span aria-hidden="true">▤</span>Project<br> Management</li>
                    <li><span aria-hidden="true">▥</span>Flat Booking<br> &amp; Sales</li>
                    <li><span aria-hidden="true">৳</span>Accounting<br> &amp; Finance</li>
                    <li><span aria-hidden="true">□</span>Inventory<br> Management</li>
                    <li><span aria-hidden="true">↗</span>Construction<br> Updates</li>
                    <li><span aria-hidden="true">▦</span>Reports<br> &amp; Analytics</li>
                </ul>
            </div>
        </section>

        <section class="z-10 row-start-1 grid place-items-center bg-linear-to-br from-white to-[#f5f7fb] px-5.5 pt-8 pb-10 min-[641px]:row-auto min-[641px]:-ml-[22px] min-[641px]:rounded-l-[36px] min-[641px]:px-6 min-[641px]:py-[clamp(1.5rem,4vw,4rem)] min-[881px]:p-[clamp(1.5rem,4vw,4rem)]" aria-labelledby="sign-in-title">
            <div class="w-full max-w-[420px] [&>a:first-child]:mb-[clamp(2rem,5vh,3.6rem)] [&>a:first-child]:text-[#152f54] [&>a:first-child]:[--brand-gold:#a86b0f]">
                @include('accesscontrol::auth.partials.buildself-brand')

                <header class="mb-7">
                    <h1 id="sign-in-title" class="mb-1 text-[clamp(2rem,3.1vw,2.8rem)] leading-[1.1] font-extrabold tracking-[-.05em]">Sign In</h1>
                    <p class="text-[#526075]">Access your BuildSelf account.</p>
                </header>

                <x-auth-session-status class="mb-4" :status="session('status')" />

                <form method="POST" action="{{ route('login') }}" class="grid gap-4">
                    @csrf

                    <div class="grid gap-1.5 text-sm font-semibold">
                        <label for="email">Email address</label>
                        <div class="relative">
                            <svg class="pointer-events-none absolute top-1/2 left-3.5 size-5 -translate-y-1/2 text-[#152f54]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                                <rect x="2.5" y="5" width="19" height="14" rx="2" />
                                <path d="m3.5 6.5 8.5 6.5 8.5-6.5" />
                            </svg>
                            <input id="email" class="sign-in-input pl-11" type="email" name="email" value="{{ old('email') }}"
                                   placeholder="you@example.com" autocomplete="username" required
                                   @if ($errors->has('email')) aria-invalid="true" aria-describedby="email-error" @endif>
                        </div>
                        <x-input-error id="email-error" :messages="$errors->get('email')" />
                    </div>

                    <div class="grid gap-1.5 text-sm font-semibold">
                        <label for="password">Password</label>
                        <div class="relative">
                            <svg class="pointer-events-none absolute top-1/2 left-3.5 size-5 -translate-y-1/2 text-[#152f54]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                                <rect x="4.5" y="10" width="15" height="11" rx="2" />
                                <path d="M8 10V7a4 4 0 1 1 8 0v3m-4 4.5v2" />
                            </svg>
                            <input id="password" class="sign-in-input pr-[4.3rem] pl-11" type="password"
                                   name="password" placeholder="Enter your password" autocomplete="current-password" required
                                   @if ($errors->has('password')) aria-invalid="true" aria-describedby="password-error" @endif>
                            <button type="button" class="absolute top-1/2 right-2 min-h-9 -translate-y-1/2 cursor-pointer rounded-md px-2 text-sm font-semibold text-[#152f54]"
                                    data-password-toggle aria-controls="password" aria-pressed="false">Show</button>
                        </div>
                        <x-input-error id="password-error" :messages="$errors->get('password')" />
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 text-sm">
                        <label for="remember_me" class="inline-flex items-center gap-2">
                            <input id="remember_me" class="size-4 rounded-sm text-[#152f54] accent-[#152f54]" type="checkbox" name="remember" @checked(old('remember'))>
                            <span>Remember me</span>
                        </label>
                        @if (Route::has('password.request'))
                            <a class="text-[#204c7e] underline underline-offset-2" href="{{ route('password.request') }}">Forgot password?</a>
                        @endif
                    </div>

                    <x-primary-button class="min-h-[49px] w-full">Sign In</x-primary-button>
                </form>
                <p class="mt-5 text-left text-sm"><a class="inline-flex min-h-11 items-center rounded-sm px-4 font-semibold text-[#c92a36] hover:underline hover:underline-offset-4 focus-visible:outline-2 focus-visible:outline-offset-4" href="{{ route('website.privacy') }}">Privacy Policy</a></p>

                @if (Route::has('register'))
                    <div class="mt-5.5 mb-3.5 flex items-center gap-3 text-xs text-[#526075] before:h-px before:flex-1 before:bg-[#d3dce8] after:h-px after:flex-1 after:bg-[#d3dce8]"><span>New to BuildSelf?</span></div>
                    <a class="flex min-h-[49px] w-full items-center justify-center rounded-[10px] border border-[#cbd4e0] px-4 py-2.5 font-bold text-[#152f54] hover:bg-[#edf2f8]" href="{{ route('register') }}">Create an account</a>
                @endif
            </div>
        </section>
    </main>
@endsection
