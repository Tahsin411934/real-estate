@props(['receipt'])
<article data-money-receipt class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-10 print:rounded-none print:border-0 print:p-0">
    <header class="mb-6 flex flex-wrap items-start justify-between gap-4 border-b border-slate-200 pb-5">
        <div><p class="text-3xl font-extrabold text-[#102b50]">Build<span class="text-amber-600">Self</span></p><h1 class="mt-3 text-xl font-bold">Money Receipt</h1></div>
        <div class="text-right"><p class="text-sm font-semibold">{{ $receipt->receipt_number }}</p><p class="mt-2 font-bold {{ $receipt->reversal_id ? 'text-red-700' : 'text-emerald-700' }}">{{ $receipt->reversal_id ? 'VOID — payment reversed' : 'Issued' }}</p></div>
    </header>
    <dl class="grid gap-x-5 gap-y-4 text-sm sm:grid-cols-[180px_1fr]">
        @foreach ([
            'Member' => $receipt->member_name, 'Member code' => $receipt->member_code,
            'Project' => $receipt->project_name, 'Property' => $receipt->property_code,
            'Payment reference' => $receipt->payment_number, 'Received on' => $receipt->received_on,
            'Method' => Str::headline($receipt->method),
            'Transaction reference' => $receipt->external_reference ?? '—',
        ] as $label => $value)<dt class="font-semibold text-slate-600">{{ $label }}</dt><dd>{{ $value }}</dd>@endforeach
    </dl>
    <div class="mt-7 border-y border-slate-200 py-5"><p class="text-sm font-semibold text-slate-600">Amount received</p><p class="mt-2 text-3xl font-bold text-[#102b50]">৳{{ number_format($receipt->amount, 2) }}</p></div>
    @if ($receipt->reversal_id)<p class="mt-5 font-semibold text-red-700">This receipt is void because its payment was reversed.</p>@endif
</article>
