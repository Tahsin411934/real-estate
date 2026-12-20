<x-admin.layout title="Platform dashboard">
    <x-slot:actions><a class="btn-primary" href="{{ route('platform.projects.create') }}">Create project &rarr;</a></x-slot:actions>
    <section class="mb-6 flex flex-wrap items-center justify-between gap-5 rounded-2xl bg-[#102b50] p-6 text-white sm:p-8"><div><p class="mb-2 text-xs font-semibold tracking-widest text-amber-300 uppercase">BuildSelf platform</p><h2 class="text-xl font-bold sm:text-2xl">A clear view of every project.</h2><p class="mt-2 text-sm leading-relaxed text-blue-100">Your project portfolio, subscriptions and payment activity in one place.</p></div><span class="rounded-full border border-white/20 px-4 py-2 text-xs text-blue-100">{{ now('Asia/Dhaka')->format('d M Y') }}</span></section>
    <section class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-3" aria-label="Platform overview">
        @foreach([
            ['Projects',number_format($projectCount),$runningCount.' running projects','fa-building'],
            ['Active subscriptions',number_format($subscriptionCount),'Current project subscriptions','fa-layer-group'],
            ['Active plans',number_format($planCount),'Available for new projects','fa-tags'],
            ['Outstanding due','BDT '.number_format($dueMinor/100,2),$dueProjects.' projects with due payments','fa-clock'],
            ['Collected this month','BDT '.number_format($collectedMinor/100,2),'All-time: BDT '.number_format($allTimeMinor/100,2),'fa-wallet'],
            ['Renewals & expiries',number_format($upcomingCount),'Next 7 days · '.$expiredCount.' expired free plans','fa-calendar-days'],
        ] as [$label,$value,$note,$icon])
            <article class="min-w-0 rounded-xl border border-slate-200 bg-white p-5"><div class="flex items-center justify-between gap-4"><h2 class="text-sm font-medium text-slate-500">{{ $label }}</h2><i class="fa-solid {{ $icon }} text-amber-600" aria-hidden="true"></i></div><p class="mt-4 break-words text-2xl font-bold tracking-tight text-[#102b50]">{{ $value }}</p><p class="mt-2 text-xs leading-relaxed text-slate-500">{{ $note }}</p></article>
        @endforeach
    </section>
    <div class="space-y-6">
        <x-admin.data-table id="platform-dues-table" title="Projects with due payments" :source="route('platform.dashboard.data','dues')" :order="[[2,'asc']]" :columns="[
            ['label'=>'Project','data'=>'project_name','name'=>'p.name'],['label'=>'Project Admin','data'=>'email','name'=>'u.email'],['label'=>'Oldest due','data'=>'due_on','orderable'=>false,'searchable'=>false],['label'=>'Due amount','data'=>'amount_minor','orderable'=>false,'searchable'=>false],['label'=>'Actions','data'=>'actions','className'=>'no-export','orderable'=>false,'searchable'=>false],
        ]" />
        <x-admin.data-table id="platform-renewals-table" title="Upcoming renewals & expiries · next 7 days" :source="route('platform.dashboard.data','renewals')" :order="[[2,'asc']]" :columns="[
            ['label'=>'Project','data'=>'project_name'],['label'=>'Event','data'=>'event'],['label'=>'Date','data'=>'due_on'],['label'=>'Project Admin','data'=>'email'],['label'=>'Amount','data'=>'amount'],['label'=>'Actions','data'=>'actions','className'=>'no-export','orderable'=>false,'searchable'=>false],
        ]" />
        <x-admin.data-table id="platform-payments-table" title="Recent subscription payments" :source="route('platform.dashboard.data','payments')" :order="[[2,'desc']]" :columns="[
            ['label'=>'Project','data'=>'project_name','name'=>'p.name'],['label'=>'Project Admin','data'=>'email','name'=>'u.email'],['label'=>'Received at','data'=>'paid_at','name'=>'i.paid_at'],['label'=>'Period','data'=>'period_on','name'=>'i.period_on'],['label'=>'Amount','data'=>'amount_minor','name'=>'i.amount_minor','searchable'=>false],['label'=>'Reference','data'=>'payment_reference','name'=>'i.payment_reference'],['label'=>'Actions','data'=>'actions','className'=>'no-export','orderable'=>false,'searchable'=>false],
        ]" />
    </div>
    <section class="mt-6 flex flex-wrap items-center justify-between gap-4 rounded-xl border border-dashed border-slate-300 bg-slate-50 p-5"><div><h2 class="font-semibold text-[#102b50]">Subscription Report</h2><p class="mt-1 text-sm text-slate-500">Project-wise subscription income and detailed collection reports.</p></div><span class="rounded-full bg-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600">Coming soon</span></section>
</x-admin.layout>
