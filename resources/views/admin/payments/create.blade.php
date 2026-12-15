<x-admin.layout title="Add Payment">
    <form data-payment-form action="{{ route('admin.payments.store') }}" data-agreements-url="{{ route('admin.payments.agreements') }}"
        data-summary-base="{{ url('/admin/payments/sale') }}" class="max-w-5xl space-y-5">
        <input type="hidden" name="request_key" value="{{ $requestKey }}">
        <p hidden data-payment-error role="alert" class="rounded-lg bg-red-50 p-4 text-sm text-red-800"></p>
        <fieldset class="grid gap-5 rounded-xl border border-slate-200 bg-white p-6 sm:grid-cols-2">
            <div class="booking-select grid min-w-0 gap-1.5 sm:col-span-2">
                <label id="payment-agreement-label" for="payment-agreement" class="text-sm font-semibold">Agreement / Member / Property</label>
                <select id="payment-agreement" name="sale_id" required class="project-form-input">
                    <option value="">Search agreement, member or property code</option>
                    @if ($selectedSale)<option value="{{ $selectedSale->id }}" selected>{{ $selectedSale->sale_number }} · {{ $selectedSale->member_name }} · {{ $selectedSale->property_code }}</option>@endif
                </select>
            </div>
            <div class="grid gap-1.5">
                <label for="payment-amount" class="text-sm font-semibold">Amount received (BDT)</label>
                <input id="payment-amount" name="amount" type="number" required min="0.01" max="99999999999999.99" step="0.01" class="project-form-input">
            </div>
            <div class="grid gap-1.5">
                <label for="payment-date" class="text-sm font-semibold">Received on</label>
                <input id="payment-date" name="received_on" type="date" required value="{{ now('Asia/Dhaka')->toDateString() }}" max="{{ now('Asia/Dhaka')->toDateString() }}" class="project-form-input">
            </div>
            <div class="grid gap-1.5">
                <label for="payment-method" class="text-sm font-semibold">Method</label>
                <select id="payment-method" name="method" required class="project-form-input">@foreach ($methods as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select>
            </div>
            <div class="grid gap-1.5">
                <label for="payment-reference" class="text-sm font-semibold">Transaction reference</label>
                <input id="payment-reference" name="external_reference" type="text" maxlength="100" class="project-form-input">
            </div>
        </fieldset>
        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white">
            <div class="border-b border-slate-200 p-5">
                <h2 class="text-lg font-bold">Payment allocation preview</h2>
                <p data-payment-summary class="mt-2 text-sm text-slate-600">Choose an agreement to view its installment balance.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <caption class="sr-only">Oldest-due-first payment allocation</caption>
                    <thead class="bg-slate-50"><tr>@foreach (['Installment', 'Due date', 'Outstanding (BDT)', 'This payment (BDT)'] as $label)<th class="p-4 font-semibold">{{ $label }}</th>@endforeach</tr></thead>
                    <tbody data-payment-preview class="divide-y divide-slate-100"></tbody>
                </table>
            </div>
            <div class="flex flex-wrap items-center justify-end gap-3 border-t border-slate-200 p-5">
                <a data-payment-leave href="{{ route('admin.payments.index') }}" class="px-4 text-sm font-semibold">Cancel</a>
                <x-primary-button disabled data-payment-submit>Record Payment &amp; Create Receipt</x-primary-button>
            </div>
        </section>
    </form>
</x-admin.layout>
