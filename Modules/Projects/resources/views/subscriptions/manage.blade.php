<section class="onboarding-section mb-6">
    <div class="flex flex-wrap items-start justify-between gap-4"><div><h2 class="text-lg font-bold">Subscription management</h2><p class="mt-2 text-sm text-slate-600">Switch plans, review agreed rates and control this project's access.</p></div><a href="{{ route('platform.projects.change',$project->id) }}" class="btn-primary">Change plan</a></div>
    <div class="mt-5 flex flex-wrap items-center gap-3"><span class="text-sm font-semibold">Manual access control</span><x-admin.status-badge :active="!$subscription->is_suspended" active-label="Enabled" inactive-label="Suspended" /></div>
    @if($subscription->access_note)<p class="mt-2 text-sm text-slate-600">{{ $subscription->access_note }}</p>@endif
    <p class="mt-3 text-sm text-slate-600">Payment due does not block paid subscriptions. Expired free trials need a paid plan. Suspension blocks project staff and member portal access immediately; billing continues until a separate commercial arrangement is made.</p>
    <form class="mt-4 flex flex-wrap items-end gap-3" method="POST" action="{{ route('platform.projects.access',$project->id) }}">
        @csrf <input type="hidden" name="version" value="{{ $subscription->version }}"><input type="hidden" name="access" value="{{ $subscription->is_suspended ? 'active' : 'suspended' }}">
        <div class="min-w-0 flex-1"><label class="onboarding-label" for="subscription-access-reason">Reason for {{ $subscription->is_suspended ? 'restoring' : 'suspending' }} access</label><input id="subscription-access-reason" name="reason" class="admin-form-input" maxlength="500" required></div><button class="site-button" type="submit">{{ $subscription->is_suspended ? 'Restore access' : 'Suspend access' }}</button>
    </form>
</section>
