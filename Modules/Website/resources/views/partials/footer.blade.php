<footer class="site-footer bg-[#102b50] text-[#e9f1fb]">
    <div class="mx-auto flex w-[90%] max-w-[1460px] flex-wrap items-center justify-between gap-x-6 gap-y-2.5 py-4 text-sm">
        <p>&copy; {{ now()->year }} BuildSelf</p>
        <nav class="flex flex-wrap gap-x-5 gap-y-2 [&>a]:hover:text-[#ffcf68]" aria-label="Footer navigation">
            <a href="{{ route('website.home') }}">Home</a>
            <a href="{{ route('website.projects.index') }}">Projects</a>
            @auth
                <a href="{{ route('dashboard') }}">Dashboard</a>
            @else
                <a href="{{ route('login') }}">Member Sign In</a>
            @endauth
        </nav>
    </div>
</footer>
