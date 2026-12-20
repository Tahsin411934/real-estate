@props(['title', 'loadingTable' => null])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.favicon')
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} | BuildSelf Admin</title>
    <link rel="preload" as="font" type="font/woff2" crossorigin
          href="{{ Vite::asset('node_modules/@fontsource-variable/plus-jakarta-sans/files/plus-jakarta-sans-latin-wght-normal.woff2') }}">
    <script>
        try {
            const savedSidebar = JSON.parse(sessionStorage.getItem(@js('buildself.admin.sidebar.'.auth()->id())) ?? '{}');
            if (savedSidebar?.compact === true) document.documentElement.dataset.adminSidebarCompact = 'true';
        } catch {}
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="admin-page overflow-hidden bg-slate-100 font-sans text-slate-900 antialiased" @if ($loadingTable) data-initial-table="{{ $loadingTable }}" @endif>
    <div data-admin-shell data-sidebar-storage="buildself.admin.sidebar.{{ auth()->id() }}" class="flex h-dvh overflow-hidden">
        <a href="#admin-content" class="sr-only focus:not-sr-only focus:fixed focus:z-50 focus:bg-white focus:p-3">Skip to content</a>
        <x-admin.sidebar />
        <div class="flex min-w-0 flex-1 flex-col overflow-hidden" data-admin-body>
            <x-admin.navbar :title="$title" />
            <main id="admin-content" tabindex="-1" class="relative min-h-0 flex-1 overflow-x-hidden overflow-y-auto">
                @if ($loadingTable)
                    <x-admin.loader />
                    <noscript><style> [data-admin-loader] { display: none; } [data-admin-content] { visibility: visible !important; } </style></noscript>
                @endif
                <div data-admin-content class="mx-auto w-full max-w-360 p-4 sm:p-6 lg:p-8">
                    @isset($platformWorkspace) @include('projects::workspace.banner') @endisset
                    <header class="mb-6 flex flex-wrap items-center justify-between gap-3">
                        <h1 class="text-2xl font-bold tracking-tight sm:text-3xl">{{ $title }}</h1>
                        {{ $actions ?? '' }}
                    </header>
                    {{ $slot }}
                    @isset($projectSubscriptionNotices)
                        @include('projects::subscriptions.notices', ['subscriptions'=>$projectSubscriptionNotices])
                    @endisset
                </div>
            </main>
        </div>
    </div>
    @stack('scripts')
</body>
</html>
