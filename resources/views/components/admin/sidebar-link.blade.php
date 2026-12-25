@props(['href' => null, 'label', 'icon' => null, 'active' => false, 'planned' => false])

@php($tag = $href ? 'a' : 'span')

<{{ $tag }} @if ($href) href="{{ $href }}" @else aria-disabled="true" @endif
   title="{{ $label }}"
   data-sidebar-item="{{ $label }}"
   @if ($active) aria-current="page" @endif
   @class([
       'flex min-h-9 items-center gap-3 rounded-xl px-3 text-sm font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-300',
       'bg-amber-500 text-[#0a1120]' => $active,
       'text-slate-200 hover:bg-white/8' => $href && ! $active,
       'cursor-default text-slate-400' => ! $href,
   ])>
    <svg @class(['size-4.5 shrink-0', 'text-sky-300' => $href && ! $active, 'text-slate-500' => ! $href]) viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        @if ($icon === 'globe')
            <circle cx="12" cy="12" r="9" />
            <ellipse cx="12" cy="12" rx="4" ry="9" />
            <path d="M3 12h18" />
        @elseif ($icon === 'building')
            <path d="M4 21h16M6 21V4h12v17M9 8h1m4 0h1m-6 4h1m4 0h1m-4 9v-5h2v5" />
        @elseif ($icon === 'users')
            <circle cx="10" cy="7" r="3" />
            <path d="M4 20v-2a6 6 0 0 1 12 0v2M17 5a3 3 0 0 1 0 6m2 3a5 5 0 0 1 2 4v2" />
        @elseif ($icon === 'calendar')
            <rect x="3" y="5" width="18" height="16" rx="2" />
            <path d="M7 3v4m10-4v4M3 10h18m-14 5h4m2 0h4" />
        @elseif ($icon === 'wallet')
            <path d="M20 8V6a2 2 0 0 0-2-2H6a3 3 0 0 0 0 6h14a1 1 0 0 1 1 1v8H6a3 3 0 0 1-3-3V7m18 6h-4a2 2 0 0 0 0 4h4" />
        @elseif ($icon === 'shield')
            <path d="m12 3 8 3v6c0 5-8 9-8 9s-8-4-8-9V6l8-3Z" /><path d="m8 12 3 3 5-6" />
        @elseif ($icon === 'folder')
            <path d="M3 7V5a2 2 0 0 1 2-2h5l2 3h7a2 2 0 0 1 2 2v11H3V7Z" />
        @elseif ($icon === 'box')
            <path d="m3 7 9-4 9 4v10l-9 4-9-4V7Zm0 0 9 4 9-4m-9 4v10M7.5 5l9 4" />
        @else
            <path d="M4 4v16h16M8 16v-4m4 4V8m4 8v-6m4 6V5" />
        @endif
    </svg>
    <span data-sidebar-label>{{ $label }}</span>
    @if($planned)<span data-sidebar-label class="ml-auto shrink-0 rounded bg-white/5 px-1.5 py-0.5 text-[9px] font-medium text-slate-400" aria-label="Coming soon">Soon</span>@endif
</{{ $tag }}>
