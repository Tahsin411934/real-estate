<x-admin.layout :title="$payment->payment_number">
    <div data-payment-actions data-payment-refresh>
        <a href="{{ route('admin.payments.index') }}" class="mb-5 inline-block text-sm font-semibold underline">All payments</a>
        <section class="rounded-xl border border-slate-200 bg-white p-6">
            <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-xl font-bold">Payment details</h2>@include('finance::admin.payments.actions')
            </div>
            <dl class="grid gap-3 text-sm sm:grid-cols-[180px_1fr]">
                @foreach ([
                    'Payment' => $payment->payment_number, 'Member' => $payment->member_name.' · '.$payment->member_code,
                    'Agreement' => $payment->sale_number, 'Project' => $payment->project_name, 'Property' => $payment->property_code,
                    'Amount' => '৳'.number_format($payment->amount, 2), 'Method' => Str::headline($payment->method),
                    'Transaction reference' => $payment->external_reference ?: '—', 'Received on' => $payment->received_on,
                    'Recorded by' => $payment->actor_name ?: '—', 'Status' => $payment->reversal_id ? 'Reversed / Receipt void' : 'Received',
                ] as $label => $value)<dt class="font-semibold text-slate-600">{{ $label }}</dt><dd>{{ $value }}</dd>@endforeach
            </dl>
            @if ($payment->reversal_id)<p class="mt-5 rounded-lg bg-red-50 p-3 text-sm text-red-800">{{ $payment->reversal_reason }} · {{ $payment->reversed_at }}</p>@endif
        </section>
        <section class="mt-5 overflow-hidden rounded-xl border border-slate-200 bg-white">
            <h2 class="border-b border-slate-200 p-5 text-lg font-bold">Installment allocations</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <caption class="sr-only">Allocation of this payment to installments</caption>
                    <thead class="bg-slate-50"><tr><th class="p-4">Installment</th><th class="p-4">Due date</th><th class="p-4">Allocated amount (BDT)</th></tr></thead>
                    <tbody>@foreach ($allocations as $allocation)<tr class="border-t border-slate-100"><td class="p-4">{{ $allocation->installment_number }}</td><td class="p-4">{{ $allocation->due_date }}</td><td class="p-4">{{ number_format($allocation->amount, 2) }}</td></tr>@endforeach</tbody>
                </table>
            </div>
        </section>
        @include('finance::admin.payments.reverse-drawer')
    </div>
</x-admin.layout>
