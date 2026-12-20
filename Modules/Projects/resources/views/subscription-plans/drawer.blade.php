<x-admin.drawer id="subscription-plan-drawer" max-width="2xl">
    <x-slot:heading><span data-plan-title>Add subscription plan</span></x-slot:heading>
    <p hidden data-plan-loading role="status" class="mb-4 text-sm text-slate-500">Loading subscription plan…</p>
    <p hidden data-plan-error role="alert" class="mb-4 rounded-lg bg-red-50 p-4 text-sm text-red-800"></p>
    <form id="subscription-plan-form" class="space-y-5">
        @csrf
        <fieldset class="space-y-5">
            <div><label for="subscription-plan-name" class="mb-2 block text-sm font-semibold">Plan name</label><input id="subscription-plan-name" name="name" class="admin-form-input" maxlength="120" required></div>
            <div><label for="subscription-plan-amount" class="mb-2 block text-sm font-semibold">Monthly subscription (BDT)</label><input id="subscription-plan-amount" name="monthly_amount" type="number" min="0" max="9999999.99" step="0.01" class="admin-form-input" required></div>
            <div><input type="hidden" name="one_month_free" value="0"><label class="flex items-center gap-2 text-sm font-semibold"><input type="checkbox" name="one_month_free" value="1" data-plan-free-month>One-month free plan</label><p class="mt-1 text-xs text-slate-500">Ends one calendar month after the subscription starts. No automatic charges.</p></div>
            <section aria-labelledby="plan-features-title"><div class="mb-3 flex flex-wrap items-center justify-between gap-3"><h3 id="plan-features-title" class="text-sm font-semibold">Plan features</h3><button type="button" data-plan-feature-add class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold">Add feature</button></div><p class="mb-3 text-xs text-slate-500">Up to 30 features, 200 characters each. These describe the plan; module permissions are managed separately.</p><div data-plan-feature-list class="space-y-3"></div></section>
            <div><input type="hidden" name="is_active" value="0"><label class="flex items-center gap-2 text-sm font-semibold"><input type="checkbox" name="is_active" value="1" checked>Active</label></div>
            <p class="text-sm text-slate-500">Changes apply to new subscriptions. Existing subscriptions retain their agreed amount and features.</p>
        </fieldset>
    </form>
    <x-slot:footer><button type="button" data-dialog-close class="site-button">Cancel</button><button form="subscription-plan-form" type="submit" data-plan-submit class="btn-primary">Save plan</button></x-slot:footer>
</x-admin.drawer>
