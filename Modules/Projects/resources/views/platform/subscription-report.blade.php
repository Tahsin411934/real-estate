@php
    $activeView=$filters['view'];
@endphp
<x-admin.layout title="Subscription Report" :loading-table="'subscription-report-'.$activeView">
    <x-slot:actions><a href="{{ route('platform.dashboard') }}" class="site-button">Back to dashboard</a></x-slot:actions>
    <section class="mb-6 rounded-2xl bg-[#102b50] p-6 text-white"><p class="text-xs font-semibold tracking-widest text-amber-300 uppercase">Platform collections</p><h2 class="mt-2 text-xl font-bold">Every subscription, clearly accounted for.</h2><p class="mt-2 text-sm leading-relaxed text-blue-100">Project-wise charges, outstanding balances and recorded subscription payments. All amounts are in BDT.</p></section>
    <form method="GET" action="{{ route('platform.subscription-report') }}" class="mb-6 rounded-xl border border-slate-200 bg-white p-5" aria-label="Subscription report filters">
        <input type="hidden" name="view" value="{{ $activeView }}">
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
            <div class="min-w-0"><label for="report-from" class="mb-2 block text-xs font-semibold">From</label><input id="report-from" class="admin-form-input min-w-0" type="date" name="from" value="{{ $filters['from'] }}" required></div>
            <div class="min-w-0"><label for="report-to" class="mb-2 block text-xs font-semibold">Through</label><input id="report-to" class="admin-form-input min-w-0" type="date" name="to" value="{{ $filters['to'] }}" required></div>
            <div><label for="report-project" class="mb-2 block text-xs font-semibold">Project</label><select id="report-project" class="admin-form-input" name="project_id"><option value="">All projects</option>@foreach($projects as $project)<option value="{{ $project->id }}" @selected((string)($filters['project_id'] ?? '')===(string)$project->id)>{{ $project->name }}</option>@endforeach</select></div>
            <div><label for="report-plan" class="mb-2 block text-xs font-semibold">Plan</label><select id="report-plan" class="admin-form-input" name="plan_id"><option value="">All plans</option>@foreach($plans as $plan)<option value="{{ $plan->id }}" @selected((string)($filters['plan_id'] ?? '')===(string)$plan->id)>{{ $plan->name }}{{ $plan->is_active ? '' : ' (Inactive)' }}</option>@endforeach</select></div>
            <div><label for="report-status" class="mb-2 block text-xs font-semibold">Current subscription status</label><select id="report-status" class="admin-form-input" name="status">@foreach(['all'=>'All statuses','active'=>'Active','expired'=>'Expired','scheduled'=>'Scheduled','suspended'=>'Suspended'] as $key=>$label)<option value="{{ $key }}" @selected($filters['status']===$key)>{{ $label }}</option>@endforeach</select></div>
        </div>
        <div class="mt-5 flex flex-wrap items-center justify-between gap-4 border-t border-slate-100 pt-4"><p class="max-w-3xl text-xs leading-relaxed text-slate-500">Billing totals use the selected billing-period dates. Payment history uses the actual received date in Asia/Dhaka. Only generated charges are included. Plan filters use the plan agreed for each billing period; project rows show the current plan.</p><div class="flex items-center gap-4"><a class="text-sm text-slate-500 underline underline-offset-4" href="{{ route('platform.subscription-report') }}">Reset</a><button class="btn-primary" type="submit">Apply filters</button></div></div>
    </form>
    <section class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Filtered subscription totals">
        @foreach([
            ['Generated charges',$report->money($totals->charged_minor),'Charges for the selected billing periods'],
            ['Outstanding',$report->money($totals->outstanding_minor),'Includes unpaid charges not yet due'],
            ['Overdue',$report->money($totals->overdue_minor),'Unpaid charges due by '.today('Asia/Dhaka')->format('d M Y')],
            ['Cash received',$report->money($totals->cash_minor),'Payments actually received in the selected dates'],
        ] as [$label,$value,$note])<article class="min-w-0 rounded-xl border border-slate-200 bg-white p-5"><h2 class="text-sm text-slate-500">{{ $label }}</h2><p class="mt-3 break-words text-2xl font-bold text-[#102b50]">{{ $value }}</p><p class="mt-2 text-xs leading-relaxed text-slate-500">{{ $note }}</p></article>@endforeach
    </section>
    <nav aria-label="Report view" class="mb-5 flex flex-wrap gap-2">
        @foreach(['projects'=>'Project Summary','invoices'=>'Invoices','payments'=>'Payments'] as $key=>$label)
            <a href="{{ route('platform.subscription-report',['view'=>$key]+$filters) }}" @if($activeView===$key) aria-current="page" @endif @class(['inline-flex min-h-11 items-center rounded-lg border px-5 py-2 text-sm font-semibold','border-[#102b50] bg-[#102b50] text-white'=>$activeView===$key,'border-slate-200 bg-white text-[#102b50] hover:bg-slate-50'=>$activeView!==$key])>{{ $label }}</a>
        @endforeach
    </nav>
    <div class="space-y-6">
        @if($activeView==='projects')
        <x-admin.data-table id="subscription-report-projects" title="Project-wise billing summary" :source="route('platform.subscription-report.data',['kind'=>'projects']+$filters)" :export-buttons="true" :columns="[
            ['label'=>'Code','data'=>'code','name'=>'p.code'],['label'=>'Project','data'=>'project_name','name'=>'p.name'],['label'=>'Project Admin','data'=>'email','name'=>'u.email'],['label'=>'Current plan','data'=>'plan_name','name'=>'s.plan_name','defaultContent'=>'Custom subscription'],['label'=>'Current status','data'=>'subscription_status','orderable'=>false,'searchable'=>false],['label'=>'Charges','data'=>'charged_minor','orderable'=>false,'searchable'=>false],['label'=>'Collected','data'=>'collected_minor','orderable'=>false,'searchable'=>false],['label'=>'Outstanding','data'=>'outstanding_minor','orderable'=>false,'searchable'=>false],['label'=>'Overdue','data'=>'overdue_minor','orderable'=>false,'searchable'=>false],['label'=>'Actions','data'=>'actions','className'=>'no-export','orderable'=>false,'searchable'=>false],
        ]"><x-slot:actions><a class="site-button text-xs" href="{{ route('platform.subscription-report.export',['kind'=>'projects']+$filters) }}">Export all rows · CSV</a></x-slot:actions></x-admin.data-table>
        @elseif($activeView==='invoices')
        <x-admin.data-table id="subscription-report-invoices" title="Subscription invoices" :source="route('platform.subscription-report.data',['kind'=>'invoices']+$filters)" :export-buttons="true" :order="[[2,'desc']]" :columns="[
            ['label'=>'Project','data'=>'project_name','name'=>'p.name'],['label'=>'Agreed plan','data'=>'plan_name','name'=>'s.plan_name','defaultContent'=>'Custom subscription'],['label'=>'Billing period','data'=>'period_on','name'=>'i.period_on'],['label'=>'Due date','data'=>'due_on','name'=>'i.due_on'],['label'=>'Amount','data'=>'amount_minor','name'=>'i.amount_minor','searchable'=>false],['label'=>'Status','data'=>'invoice_status','orderable'=>false,'searchable'=>false],['label'=>'Paid at (Dhaka)','data'=>'paid_at','name'=>'i.paid_at','defaultContent'=>'—'],['label'=>'Reference','data'=>'payment_reference','name'=>'i.payment_reference','defaultContent'=>'—'],['label'=>'Actions','data'=>'actions','className'=>'no-export','orderable'=>false,'searchable'=>false],
        ]"><x-slot:actions><a class="site-button text-xs" href="{{ route('platform.subscription-report.export',['kind'=>'invoices']+$filters) }}">Export all rows · CSV</a></x-slot:actions></x-admin.data-table>
        @else
        <x-admin.data-table id="subscription-report-payments" title="Received payments" :source="route('platform.subscription-report.data',['kind'=>'payments']+$filters)" :export-buttons="true" :order="[[3,'desc']]" :columns="[
            ['label'=>'Project','data'=>'project_name','name'=>'p.name'],['label'=>'Project Admin','data'=>'email','name'=>'u.email'],['label'=>'Agreed plan','data'=>'plan_name','name'=>'s.plan_name','defaultContent'=>'Custom subscription'],['label'=>'Received at (Dhaka)','data'=>'paid_at','name'=>'i.paid_at'],['label'=>'Billing period','data'=>'period_on','name'=>'i.period_on'],['label'=>'Amount','data'=>'amount_minor','name'=>'i.amount_minor','searchable'=>false],['label'=>'Reference','data'=>'payment_reference','name'=>'i.payment_reference','defaultContent'=>'—'],['label'=>'Actions','data'=>'actions','className'=>'no-export','orderable'=>false,'searchable'=>false],
        ]"><x-slot:actions><a class="site-button text-xs" href="{{ route('platform.subscription-report.export',['kind'=>'payments']+$filters) }}">Export all rows · CSV</a></x-slot:actions></x-admin.data-table>
        @endif
    </div>
    <p class="mt-5 text-xs leading-relaxed text-slate-500">Excel, PDF and Print controls export the current table page. CSV downloads include every row matching the report filters. Subscription status is the current status; this is not a historical balance snapshot.</p>
</x-admin.layout>
