@foreach($subscriptions as $subscription)
    <aside class="mt-6 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900" aria-label="Subscription payment reminder"><strong>{{ $subscription->name }} — Subscription due: BDT {{ number_format($subscription->due_minor/100,2) }}</strong><p class="mt-1">Please contact BuildSelf to settle the monthly subscription. Your project access remains active.</p></aside>
@endforeach
