@php($money=[\Modules\Finance\Services\ProjectCashLedger::class,'money'])
@if($finance)
    @php($percent=$project->budget_minor ? round($finance['expense']/$project->budget_minor*100,1) : null)
    <section class="mb-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Project financial summary">
        <x-admin.metric-card label="মোট জমা / আয়" :value="$money($finance['income'])" hint="Member payments ও project capital receipts" icon="circle-dollar-to-slot" tone="green" />
        <x-admin.metric-card label="মোট খরচ / ব্যয়" :value="$money($finance['expense'])" hint="Recorded project expenses" icon="arrow-trend-down" tone="red" />
        <x-admin.metric-card label="বর্তমান জমা / ব্যালেন্স" :value="$money($finance['balance'])" hint="Recorded income minus recorded expenses" icon="wallet" tone="amber" />
        <x-admin.metric-card label="বাজেট ব্যবহারের হার" :value="$percent!==null ? $percent.'%' : 'Not configured'" :hint="$project->budget_minor ? 'মোট বাজেট: '.$money((int)$project->budget_minor) : 'Set the project budget to see utilization.'" icon="chart-column">
            @if($percent!==null)<div class="mt-3 h-1.5 overflow-hidden rounded-full bg-slate-100" role="progressbar" aria-label="Budget utilization" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ min(100,$percent) }}" aria-valuetext="{{ $percent }} percent spent"><div class="h-full rounded-full {{ $percent>100 ? 'bg-rose-500' : 'bg-emerald-500' }}" style="width:{{ min(100,$percent) }}%"></div></div>@endif
        </x-admin.metric-card>
    </section>
@else
    <section class="mb-5 rounded-xl border border-slate-200 bg-white p-5 text-sm text-slate-500">Financial summary requires the Project Finance view permission.</section>
@endif
@if($stock)
    <section class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Stock summary">
        <x-admin.metric-card label="Total Stock Valuation" :value="$stock['unpriced'] ? 'Not fully priced' : $money($stock['value'])" :hint="$stock['unpriced'] ? $stock['unpriced'].' stocked item(s) need a unit rate in Material Catalog.' : 'Estimated value · '.$stock['items'].' material SKUs'" icon="boxes-stacked" />
        <x-admin.metric-card label="Low / Reorder Alerts" :value="$stock['configured'] ? $stock['alerts'].' Items' : 'Not configured'" :hint="$stock['configured'] ? 'At or below reorder level · '.$stock['configured'].' configured items' : 'Set reorder levels in Material Catalog.'" icon="triangle-exclamation" tone="amber" />
        <x-admin.metric-card label="Stock Movements Logged" :value="number_format($stock['movements'])" hint="Recorded stock receipts and site issues" icon="arrows-rotate" tone="green" />
        <x-admin.metric-card label="Site Store Location" :value="$project->site_store_location ?: 'Not configured'" :hint="$project->name" icon="location-dot" />
    </section>
@endif
@if($finance)@include('dashboard::partials.charts')@endif
