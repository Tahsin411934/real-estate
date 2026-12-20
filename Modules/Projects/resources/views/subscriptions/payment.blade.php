<x-admin.layout title="Record subscription payment">
    <x-slot:actions><a class="site-button" href="{{ route('platform.projects.show',$project->id) }}">Back to subscription</a></x-slot:actions>
    <section class="max-w-xl rounded-xl border border-slate-200 bg-white p-6">
        <h2 class="font-bold">{{ $project->name }}</h2><p class="mt-2 text-sm text-slate-500">Period {{ $invoice->period_on }} &middot; Due {{ $invoice->due_on }}</p><p class="my-5 text-2xl font-bold">BDT {{ number_format($invoice->amount_minor/100,2) }}</p>
        @if($invoice->paid_at)<x-admin.status-badge :active="true" active-label="Paid" /><p class="mt-3">{{ $invoice->payment_reference }}</p>
        @else
            <form method="POST" action="{{ route('platform.projects.paid',[$project->id,$invoice->id]) }}">@csrf<label for="subscription-payment-reference" class="mb-2 block text-sm font-semibold">Payment reference</label><input id="subscription-payment-reference" name="payment_reference" value="{{ old('payment_reference') }}" class="admin-form-input" maxlength="120" required>@error('payment_reference')<p role="alert" class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror<button class="btn-primary mt-5" type="submit">Mark paid</button></form>
        @endif
    </section>
</x-admin.layout>
