@props(['title'])

<header class="relative z-20 flex min-h-16 shrink-0 items-center justify-between gap-3 border-b border-slate-200 bg-white px-4 sm:px-6">
    <div class="flex items-center gap-3">
        <button type="button" data-sidebar-toggle aria-expanded="false"
                aria-label="Open sidebar" title="Open sidebar" aria-controls="admin-sidebar"
                class="inline-flex size-11 shrink-0 cursor-pointer items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 shadow-xs transition-colors hover:border-slate-300 hover:bg-slate-50 hover:text-[#102b50] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#b67e25] lg:hidden">
            <x-admin.sidebar-icon name="menu" data-sidebar-mobile-icon="open" />
            <x-admin.sidebar-icon name="close" data-sidebar-mobile-icon="close" class="hidden" />
        </button>
        <button type="button" data-sidebar-collapse aria-expanded="true"
                aria-label="Collapse sidebar" title="Collapse sidebar" aria-controls="admin-sidebar"
                class="hidden size-10 shrink-0 cursor-pointer items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 shadow-xs transition-colors hover:border-slate-300 hover:bg-slate-50 hover:text-[#102b50] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#b67e25] lg:inline-flex">
            <x-admin.sidebar-icon name="collapse" data-sidebar-desktop-icon="collapse" />
            <x-admin.sidebar-icon name="expand" data-sidebar-desktop-icon="expand" />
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
