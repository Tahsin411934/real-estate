<x-admin.layout title="Contact Messages">
    <p class="mb-6 text-sm text-slate-600">Enquiries submitted through the website contact form. {{ $messages->total() }} messages received.</p>
    <div class="space-y-4">
        @forelse ($messages as $message)
            <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <header class="mb-3 flex flex-wrap items-start justify-between gap-3">
                    <div><h2 class="font-bold text-slate-900">{{ $message->name }}</h2><p class="text-xs text-slate-500">Message #{{ $message->id }} &middot; {{ $message->created_at }}</p></div>
                    <span class="text-xs text-slate-500">Website enquiry</span>
                </header>
                <dl class="mb-4 grid gap-3 text-sm sm:grid-cols-2">
                    <div><dt class="text-slate-500">Phone</dt><dd class="break-all text-slate-900">{{ $message->phone }}</dd></div>
                    <div><dt class="text-slate-500">Email</dt><dd class="break-all text-slate-900">{{ $message->email ?: 'Not provided' }}</dd></div>
                </dl>
                <p class="whitespace-pre-wrap break-words text-sm leading-relaxed text-slate-700">{{ $message->message ?: 'No additional information provided.' }}</p>
            </article>
        @empty
            <div class="rounded-xl border border-dashed border-slate-300 bg-white p-10 text-center text-slate-600">No contact messages yet. Website enquiries will appear here.</div>
        @endforelse
    </div>
    <div class="mt-6">{{ $messages->links() }}</div>
</x-admin.layout>
