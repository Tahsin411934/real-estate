@props(['message' => 'Loading data…'])

<div data-admin-loader role="status" aria-live="polite"
     class="absolute inset-0 z-10 bg-white">
    <div class="grid h-full w-full place-items-center p-4">
        <div class="flex min-w-40 flex-col items-center gap-3 rounded-xl border border-slate-100 bg-white px-7 py-5 shadow-lg">
            <span aria-hidden="true" class="size-10 rounded-full border-4 border-amber-100 border-t-amber-500 motion-safe:animate-spin"></span>
            <p class="text-sm font-semibold text-[#102b50]">{{ $message }}</p>
        </div>
    </div>
</div>
