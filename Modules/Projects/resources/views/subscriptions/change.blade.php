<x-admin.layout title="Change subscription plan">
    <x-slot:actions><a class="site-button" href="{{ route('platform.projects.show',$project->id) }}">Back to project</a></x-slot:actions>
    @if(session('status'))<p role="status" class="mb-4 rounded-xl bg-emerald-50 p-4 text-sm text-emerald-800">{{ session('status') }}</p>@endif
    @if($errors->any())<div role="alert" class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">{{ $errors->first() }}</div>@endif
    <section class="onboarding-intro"><div><p>SUBSCRIPTION SETTINGS</p><h2>{{ $project->name }}</h2><span>Current plan: {{ $subscription->plan_name }} &middot; BDT {{ number_format($subscription->monthly_amount_minor/100,2) }} / month</span></div></section>
    @if($pending)
        <section class="onboarding-section"><h2 class="text-lg font-bold">Scheduled plan</h2><p class="mt-2 text-sm">{{ $pending->plan_name }} starts on {{ $pending->starts_on }} at BDT {{ number_format($pending->monthly_amount_minor/100,2) }} / month.</p>
            @if($pending->created_by)
                <p class="mt-2 text-sm text-slate-600">Cancel this pending change to choose another plan. No invoice has been created for this future plan.</p>
                <form method="POST" action="{{ route('platform.projects.change.cancel',$project->id) }}" class="mt-4">@csrf @method('DELETE')<input type="hidden" name="version" value="{{ $subscription->version }}"><button class="site-button" type="submit">Cancel pending change</button></form>
            @else
                <p class="mt-2 text-sm text-slate-600">The original subscription has not started yet. Plan changes become available after its start date.</p>
            @endif
        </section>
    @else
        <form id="subscription-change-form" method="POST" action="{{ route('platform.projects.change.store',$project->id) }}" class="onboarding-form">
            @csrf <input type="hidden" name="version" value="{{ old('version',$subscription->version) }}">
            <section class="onboarding-section">
                <h2 class="mb-4 text-lg font-bold">When should the plan start?</h2>
                <div class="grid gap-3">
                    <label class="flex items-start gap-3 rounded-xl border border-slate-200 p-4"><input type="radio" name="timing" value="next_cycle" class="mt-1" @checked(old('timing','next_cycle')==='next_cycle') required><span><strong class="block text-sm">{{ (int)$subscription->monthly_amount_minor===0 ? 'After the free trial' : 'Next billing cycle' }} &middot; {{ $effectiveOn }}</strong><span class="mt-1 block text-sm text-slate-600">The first monthly invoice for the new plan will be due on this date. Billing continues monthly from this date.</span></span></label>
                    @if((int)$subscription->monthly_amount_minor===0 && ($subscription->starts_on<=today('Asia/Dhaka')->toDateString() || $subscription->free_demo_until))
                        <label class="flex items-start gap-3 rounded-xl border border-slate-200 p-4"><input type="radio" name="timing" value="now" class="mt-1" @checked(old('timing')==='now')><span><strong class="block text-sm">Start paid plan today &middot; {{ today('Asia/Dhaka')->toDateString() }}</strong><span class="mt-1 block text-sm text-slate-600">End the free trial now. A full monthly invoice is created and due today.</span></span></label>
                    @else
                        <p class="text-sm text-slate-600">Paid plan changes take effect next cycle. The current month's agreed invoice is retained; no duplicate charge or automatic refund is created.</p>
                    @endif
                    <div class="mt-3"><label class="onboarding-label" for="subscription-change-reason">Reason for change</label><textarea id="subscription-change-reason" class="admin-form-input" name="reason" maxlength="500" rows="3" required>{{ old('reason') }}</textarea>@error('reason')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror</div>
                </div>
            </section>
            <fieldset class="onboarding-section">
                <legend class="sr-only">Choose the next subscription</legend>
                <header class="onboarding-section-header"><div><h2>Choose a paid plan</h2><p>Select the current plan to change only its rate, or choose a different plan. Previous invoices and receipts remain unchanged.</p></div></header>
                @include('projects::subscription-plans.cards')
                @include('projects::subscriptions.rate')
            </fieldset>
            <div class="onboarding-submit"><div><p data-plan-selection-name>Choose a plan above</p><span data-plan-selection-price>Monthly billing &middot; BDT</span></div><button type="submit" class="btn-primary" @disabled($plans->isEmpty())>Confirm plan change</button></div>
        </form>
    @endif
</x-admin.layout>
