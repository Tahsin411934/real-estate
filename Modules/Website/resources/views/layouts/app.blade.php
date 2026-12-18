<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.favicon')
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Plan, finance and build cooperative residential projects with BuildSelf.">
    <title>@yield('title', 'BuildSelf | Cooperative Real Estate')</title>
    @if (request()->routeIs('website.home', 'website.about', 'website.projects.index'))
        <link rel="preload" as="image" type="image/webp" href="{{ asset('website/apartments-at-dusk-1600.webp') }}" media="(min-width: 768px)" fetchpriority="high">
        <link rel="preload" as="image" type="image/webp" href="{{ asset('website/apartments-at-dusk-800.webp') }}" media="(max-width: 767px)" fetchpriority="high">
    @endif
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/toastify-js/src/toastify.min.css">
    <script defer src="https://cdn.jsdelivr.net/npm/toastify-js"></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('website/home.css') }}?v={{ filemtime(public_path('website/home.css')) }}">
    @stack('styles')
</head>
<body class="buildself-site flex min-h-svh flex-col bg-[#f2f6fb] font-sans text-[#0a1b33] @yield('body-class')" id="home">
    @include('website::partials.navbar')
    <div class="flex flex-1 flex-col">
        @yield('content')
    </div>
    @include('website::partials.footer')
    @include('website::partials.floating-contact')
</body>
</html>
