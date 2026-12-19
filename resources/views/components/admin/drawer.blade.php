@props(['id', 'maxWidth' => 'lg'])

<dialog id="{{ $id }}" aria-labelledby="{{ $id }}-title"
        {{ $attributes->class(['admin-drawer fixed inset-y-0 start-auto end-0 h-dvh max-h-none w-full max-w-none overflow-hidden border-0 bg-white p-0 text-slate-900 shadow-2xl', 'sm:max-w-2xl' => $maxWidth === '2xl', 'sm:max-w-lg' => $maxWidth !== '2xl']) }}
        data-dialog>
    <div class="flex h-full flex-col">
        <header class="flex shrink-0 items-center justify-between gap-4 border-b border-slate-200 bg-slate-50 px-5 py-4 sm:px-6">
            <h2 id="{{ $id }}-title" class="min-w-0 text-xl font-bold tracking-tight text-[#102b50]">{{ $heading }}</h2>
            <button type="button" autofocus data-dialog-close aria-label="Close drawer"
                    class="size-9 shrink-0 cursor-pointer rounded-lg border border-slate-200 bg-white text-xl leading-none text-slate-700 hover:bg-slate-100">
                <span aria-hidden="true">×</span>
            </button>
        </header>

        <div class="min-h-0 flex-1 overflow-y-auto overscroll-contain px-5 py-5 sm:px-6">
            {{ $slot }}
        </div>

        @isset($footer)
            <footer class="flex shrink-0 flex-wrap justify-end gap-3 border-t border-slate-200 bg-slate-50 px-5 pt-4 pb-[max(1rem,env(safe-area-inset-bottom))] sm:px-6">
                {{ $footer }}
            </footer>
        @endisset
    </div>
</dialog>
