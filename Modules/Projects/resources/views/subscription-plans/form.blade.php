<x-admin.layout :title="$plan ? 'Edit subscription plan' : 'Add subscription plan'">
    <x-slot:actions><a class="site-button" href="{{ route('platform.plans.index') }}">All plans</a></x-slot:actions>
    <section class="max-w-2xl rounded-xl border border-slate-200 bg-white p-6">
        <form method="POST" action="{{ $plan ? route('platform.plans.update',$plan->id) : route('platform.plans.store') }}" class="space-y-5">
            @csrf
            @if($plan) @method('PUT')<input type="hidden" name="version" value="{{ old('version',$plan->lock_version) }}">@endif
            @error('version')<p role="alert" class="rounded-lg bg-red-50 p-3 text-sm text-red-700">{{ $message }}</p>@enderror
            <div><label for="subscription-plan-name" class="mb-2 block text-sm font-semibold">Plan name</label><input id="subscription-plan-name" name="name" class="admin-form-input" maxlength="120" value="{{ old('name',$plan?->name) }}" required>@error('name')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror</div>
            <div><label for="subscription-plan-amount" class="mb-2 block text-sm font-semibold">Monthly subscription (BDT)</label><input id="subscription-plan-amount" name="monthly_amount" type="number" min="0" max="9999999.99" step="0.01" class="admin-form-input" value="{{ old('monthly_amount',$plan ? number_format($plan->monthly_amount_minor/100,2,'.','') : '') }}" required>@error('monthly_amount')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror</div>
            <div><input type="hidden" name="is_active" value="0"><label class="flex items-center gap-2 text-sm font-semibold"><input type="checkbox" name="is_active" value="1" @checked(old('is_active',$plan?->is_active ?? true))>Active</label>@error('is_active')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror</div>
            <p class="text-sm leading-relaxed text-slate-500">Plan changes apply to new subscriptions. Existing project subscriptions and invoices retain their agreed amount.</p>
            <div class="flex flex-wrap gap-3 border-t border-slate-200 pt-5"><button type="submit" class="btn-primary">Save plan</button><a class="site-button" href="{{ route('platform.plans.index') }}">Cancel</a></div>
        </form>
    </section>
</x-admin.layout>
