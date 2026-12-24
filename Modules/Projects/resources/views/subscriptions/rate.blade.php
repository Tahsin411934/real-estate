<section class="mt-6 rounded-xl border border-slate-200 bg-slate-50 p-5" data-subscription-rate>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <label class="onboarding-label !mb-0" for="subscription-monthly-amount">Agreed monthly rate (BDT)</label>
        <button type="button" class="site-button" data-edit-subscription-rate aria-controls="subscription-monthly-amount">Edit amount</button>
    </div>
    <input class="admin-form-input mt-3" id="subscription-monthly-amount" name="monthly_amount" type="number" min="0" max="9999999.99" step="0.01" inputmode="decimal" value="{{ old('monthly_amount',isset($subscription) ? number_format($subscription->monthly_amount_minor/100,2,'.','') : '') }}" data-agreed-rate readonly>
    <p class="mt-2 text-sm text-slate-600">This rate applies only to this project. The subscription plan's standard price stays unchanged.</p>
    @error('monthly_amount')<p class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror
</section>
