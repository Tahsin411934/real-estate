<x-admin.layout :title="$project->name" :loading-table="$subscription ? 'subscription-invoices-table' : null">
    <x-slot:actions><a href="{{ route('platform.projects.edit',$project->id) }}" class="btn-primary"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i> Edit project</a><a href="{{ route('platform.projects.index') }}" class="site-button">All projects</a></x-slot:actions>
    @if(session('status'))<p role="status" class="mb-4 rounded-lg bg-emerald-50 p-4 text-emerald-800">{{ session('status') }}</p>@endif
    @if($errors->any())<p role="alert" class="mb-4 rounded-lg bg-red-50 p-4 text-red-800">{{ $errors->first() }}</p>@endif
    @if($subscription)
        @include('projects::subscriptions.manage')
        <section class="mb-6 rounded-xl border border-slate-200 bg-white p-5"><h2 class="font-semibold">Project details</h2><dl class="mt-3 grid gap-4 text-sm sm:grid-cols-3"><div><dt class="text-slate-500">Location</dt><dd class="mt-1">{{ $project->address ?: $project->district ?: 'Not provided' }}</dd></div><div><dt class="text-slate-500">Share number</dt><dd class="mt-1">{{ $project->total_land_shares ? rtrim(rtrim(number_format($project->total_land_shares,4),'0'),'.') : 'Not configured' }}</dd></div><div><dt class="text-slate-500">Mobile number</dt><dd class="mt-1">{{ $subscription->phone ?: 'Update required' }}</dd></div></dl><a class="site-button mt-4" href="{{ route('platform.projects.password',$project->id) }}">Reset Project Admin password</a></section>
        @if($subscription->free_demo_until)<p class="mb-5 rounded-xl bg-amber-50 p-4 text-sm text-amber-900">Free demo up to {{ $subscription->free_demo_until }} (inclusive). Subscription with effect from {{ $subscription->starts_on }}.</p>@endif
        <section class="mb-6 grid gap-4 sm:grid-cols-3"><div class="rounded-xl border border-slate-200 bg-white p-5"><h2 class="text-sm text-slate-500">Project Admin</h2><p class="mt-2 font-semibold">{{ $subscription->admin_first_name }} {{ $subscription->admin_last_name }}</p><p class="mt-1 break-all text-sm">{{ $subscription->email }}</p></div><div class="rounded-xl border border-slate-200 bg-white p-5"><h2 class="text-sm text-slate-500">Monthly subscription</h2><p class="mt-2 text-2xl font-bold">BDT {{ number_format($subscription->monthly_amount_minor/100,2) }}</p><p class="mt-1 text-sm">{{ $subscription->plan_name ?: 'Custom subscription' }}</p><p class="mt-1 text-sm">W.e.f. {{ $subscription->billing_starts_on ?? $subscription->starts_on }}</p></div><div class="rounded-xl border border-slate-200 bg-white p-5"><h2 class="text-sm text-slate-500">Subscription due</h2><p class="mt-2 text-2xl font-bold">BDT {{ number_format($dueMinor/100,2) }}</p><p class="mt-1 text-xs text-slate-500">Access continues while payment is due.</p></div></section>
        @if($subscription->ends_on)<section class="mb-6 rounded-xl border border-amber-200 bg-amber-50 p-5"><h2 class="font-semibold">One-month free subscription</h2><p class="mt-2 text-sm">{{ $subscription->ends_on <= today('Asia/Dhaka')->toDateString() ? 'Expired on' : 'Ends on' }} {{ $subscription->ends_on }}. No automatic charges.</p></section>@endif
        <section class="mb-6 rounded-xl border border-slate-200 bg-white p-5"><h2 class="mb-3 font-semibold">Subscribed plan features</h2>@include('projects::subscription-plans.features',['features'=>json_decode($subscription->plan_features ?? '[]',true,512,JSON_THROW_ON_ERROR)])</section>
        @php($smsConfigured=app(\Modules\Projects\Services\SubscriptionReminder::class)->configured())
        <div id="subscription-reminder" class="mb-6 rounded-xl border border-amber-200 bg-amber-50 p-4">
            <form method="POST" action="{{ route('platform.projects.reminder',$project->id) }}">@csrf<button type="submit" class="site-button disabled:opacity-50" @disabled(!$smsConfigured || !$subscription->phone || $dueMinor<=0)>Send SMS for due payment</button></form>
            @if(!$smsConfigured)<p class="mt-2 text-sm text-amber-900">SMS provider is not configured. No message has been sent.</p>@else<p class="mt-2 text-sm text-amber-900">The reminder will be sent to {{ $subscription->phone ?: 'the mobile number entered in project settings' }}.</p>@endif
        </div>
        <div id="subscription-payments" class="scroll-mt-6"></div>
        <x-admin.data-table id="subscription-invoices-table" title="Monthly subscription invoices" :source="route('platform.projects.invoices.data',$project->id)" :export-buttons="true" scroll-height="55vh" :order="[[0,'desc']]" :columns="[
            ['label'=>'Period','data'=>'period_on'],
            ['label'=>'Plan','data'=>'plan_name','defaultContent'=>'Original subscription'],
            ['label'=>'Due date','data'=>'due_on'],
            ['label'=>'Amount','data'=>'amount_minor','searchable'=>false],
            ['label'=>'Status','data'=>'status','orderable'=>false,'searchable'=>false],
            ['label'=>'Payment reference','data'=>'payment_reference','defaultContent'=>'—'],
            ['label'=>'Paid at','data'=>'paid_at','defaultContent'=>'—'],
            ['label'=>'Actions','data'=>'actions','className'=>'no-export','orderable'=>false,'searchable'=>false],
        ]" />
        <div class="mt-6"><x-admin.data-table id="subscription-plan-history-table" title="Subscription plan history" :source="route('platform.projects.history',$project->id)" :export-buttons="true" scroll-height="40vh" :order="[[0,'desc']]" :columns="[
            ['label'=>'Effective date','data'=>'starts_on','name'=>'t.starts_on'],
            ['label'=>'Plan','data'=>'plan_name','name'=>'t.plan_name'],
            ['label'=>'Monthly rate','data'=>'monthly_amount_minor','name'=>'t.monthly_amount_minor','searchable'=>false],
            ['label'=>'Status','data'=>'status','orderable'=>false,'searchable'=>false],
            ['label'=>'Changed by','data'=>'changed_by','name'=>'u.name','defaultContent'=>'Original subscription'],
            ['label'=>'Reason','data'=>'reason','name'=>'t.reason'],
        ]" /></div>
    @else
        <div class="rounded-xl border border-slate-200 bg-white p-6"><h2 class="font-bold">Existing project</h2><p class="mt-2 text-sm text-slate-600">This project has no subscription configured. Its existing data and access have been preserved.</p></div>
    @endif
</x-admin.layout>
