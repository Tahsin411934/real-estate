@props(['title'])

<header class="relative z-20 flex min-h-16 shrink-0 items-center justify-between gap-3 border-b border-slate-200 bg-white px-4 sm:px-6">
    <div class="flex items-center gap-3">
        <button type="button" data-sidebar-toggle aria-expanded="false"
                aria-controls="admin-sidebar" class="rounded-lg border border-slate-200 px-3 py-2 text-sm font-semibold lg:hidden">
            Menu
        </button>
        <button type="button" data-sidebar-collapse aria-pressed="false"
                aria-label="Toggle compact sidebar" aria-controls="admin-sidebar" class="hidden rounded-lg border border-slate-200 px-3 py-2 text-sm lg:block">
            Sidebar
        </button>
        <span class="hidden text-sm text-slate-500 sm:inline">{{ $title }}</span>
    </div>
    <details class="relative">
        <summary class="max-w-44 cursor-pointer truncate rounded-lg border border-slate-200 px-3 py-2 text-sm font-semibold">
            {{ auth()->user()->name }}
        </summary>
        <div class="absolute end-0 z-30 mt-2 w-44 rounded-xl border border-slate-200 bg-white p-1.5 text-sm shadow-lg">
            <a href="{{ route('profile.edit') }}" class="block rounded-lg px-3 py-2 hover:bg-slate-100">Profile</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="w-full rounded-lg px-3 py-2 text-start hover:bg-slate-100">Log out</button>
            </form>
        </div>
    </details>
</header>
