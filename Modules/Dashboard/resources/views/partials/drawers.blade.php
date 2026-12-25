<x-admin.drawer id="project-transaction-drawer">
    <x-slot:heading>নতুন লেনদেন · New transaction</x-slot:heading>
    <form id="project-transaction-form" data-overview-form method="POST" action="{{ route('admin.dashboard.transactions.store') }}" class="grid gap-5">
        @csrf <input type="hidden" name="project_id" value="{{ $project->id }}">
        <input type="hidden" name="request_key" value="{{ (string)\Illuminate\Support\Str::uuid() }}">
        <p class="text-sm leading-6 text-slate-500">{{ $project->name }} · Record project capital or an expense. Member installment payments already appear automatically; record those through Payments &amp; Receipts.</p>
        <p hidden data-form-error role="alert" class="rounded-lg bg-red-50 p-3 text-sm text-red-800"></p>
        <label class="grid gap-2 text-sm font-semibold">ধরণ / Type<select class="admin-form-input" name="type" data-entry-type required><option value="expense">খরচ / Expense</option><option value="income">জমা / Income</option></select></label>
        <label class="grid gap-2 text-sm font-semibold">খাত / Head<select class="admin-form-input" name="category" data-entry-category required>@foreach(\Modules\Finance\Services\ProjectCashLedger::HEADS as $key=>$label)@if($key!=='member_payments')<option value="{{ $key }}" data-type="{{ in_array($key,\Modules\Finance\Services\ProjectCashLedger::INCOME_HEADS) ? 'income' : 'expense' }}">{{ $label }}</option>@endif @endforeach</select></label>
        <div class="grid gap-4 sm:grid-cols-2"><label class="grid gap-2 text-sm font-semibold">তারিখ / Date<input class="admin-form-input" type="date" name="entry_on" value="{{ today('Asia/Dhaka')->toDateString() }}" max="{{ today('Asia/Dhaka')->toDateString() }}" required></label><label class="grid gap-2 text-sm font-semibold">পরিমাণ / Amount (BDT)<input class="admin-form-input" type="number" name="amount" min="0.01" max="9999999999.99" step="0.01" required></label></div>
        <label class="grid gap-2 text-sm font-semibold">পার্টি / ব্যক্তি / ভেন্ডর<input class="admin-form-input" name="party" maxlength="160" required></label>
        <label class="grid gap-2 text-sm font-semibold">ভাউচার / Reference<input class="admin-form-input" name="reference" maxlength="80" placeholder="VCH-2026-001" required></label>
        <label class="grid gap-2 text-sm font-semibold">বিবরণ / Description<textarea class="admin-form-input" name="description" maxlength="500" rows="3" required></textarea></label>
    </form>
    <x-slot:footer><x-secondary-button data-dialog-close>Cancel</x-secondary-button><x-primary-button form="project-transaction-form" data-overview-submit>Record transaction</x-primary-button></x-slot:footer>
</x-admin.drawer>
<x-admin.drawer id="overview-settings-drawer">
    <x-slot:heading>Project budget &amp; site store</x-slot:heading>
    <form id="overview-settings-form" data-overview-form method="POST" action="{{ route('admin.dashboard.settings') }}" class="grid gap-5">
        @csrf @method('PUT')<input type="hidden" name="project_id" value="{{ $project->id }}"><input type="hidden" name="version" value="{{ $settingsVersion }}">
        <p class="text-sm text-slate-500">{{ $project->name }} · Applies only to this project's dashboard.</p>
        <p hidden data-form-error role="alert" class="rounded-lg bg-red-50 p-3 text-sm text-red-800"></p>
        <label class="grid gap-2 text-sm font-semibold">Total project budget (BDT)<input class="admin-form-input" type="number" name="budget" min="0.01" max="9999999999.99" step="0.01" value="{{ $project->budget_minor===null ? '' : number_format($project->budget_minor/100,2,'.','') }}" placeholder="Not configured"></label>
        <label class="grid gap-2 text-sm font-semibold">Site store location<textarea class="admin-form-input" name="site_store_location" maxlength="180" rows="3" placeholder="e.g. Khulshi Site Yard">{{ $project->site_store_location }}</textarea></label>
        <p class="text-xs leading-5 text-slate-500">Stock estimates and reorder levels can be configured per item in Material Catalog.</p>
    </form>
    <x-slot:footer><x-secondary-button data-dialog-close>Cancel</x-secondary-button><x-primary-button form="overview-settings-form" data-overview-submit>Save settings</x-primary-button></x-slot:footer>
</x-admin.drawer>
