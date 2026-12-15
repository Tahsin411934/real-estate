@props(['id', 'label', 'items'])

<section data-sidebar-group="{{ $label }}">
    <button type="button" aria-controls="{{ $id }}" aria-expanded="true"
            data-sidebar-group-toggle data-sidebar-expanded
            class="mb-1 flex w-full items-center justify-between rounded-md px-3 py-1 text-left text-[.65rem] font-semibold tracking-wide text-slate-400 uppercase hover:bg-white/8">
        {{ $label }}
        <span aria-hidden="true" class="transition-transform" data-sidebar-chevron>⌄</span>
    </button>
    <div id="{{ $id }}" data-sidebar-group-body class="space-y-1">{{ $slot }}</div>
</section>
