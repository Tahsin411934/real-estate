<x-admin.layout :title="$title">
    <section class="mb-6 rounded-2xl bg-[#102b50] p-6 text-white"><p class="text-xs font-semibold tracking-wider text-amber-300">{{ $project->code }} · {{ $project->name }}</p><h2 class="mt-3 text-2xl font-extrabold">{{ $title }}</h2><p class="mt-2 text-sm text-slate-200">Tools and records for this project. Features marked Coming soon are planned and are not yet available.</p></section>
    @if($stock)
        <section class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Inventory overview">
            <x-admin.metric-card label="Estimated Stock Value" :value="$stock['unpriced'] ? 'Not fully priced' : \Modules\Finance\Services\ProjectCashLedger::money($stock['value'])" icon="boxes-stacked" />
            <x-admin.metric-card label="Low / Reorder Alerts" :value="$stock['configured'] ? $stock['alerts'].' Items' : 'Not configured'" icon="triangle-exclamation" tone="amber" />
            <x-admin.metric-card label="Stock Movements" :value="$stock['movements']" icon="arrows-rotate" />
            <x-admin.metric-card label="Site Store" :value="$project->site_store_location ?: 'Not configured'" icon="location-dot" />
        </section>
    @endif
    @if($requisitions!==null)
        <section class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Requisition overview">
            @foreach(['Drafts'=>$requisitions['draft'] ?? 0,'Awaiting approval'=>$requisitions['submitted'] ?? 0,'Approved / partially issued'=>($requisitions['approved'] ?? 0)+($requisitions['partially_issued'] ?? 0),'Issued'=>$requisitions['issued'] ?? 0] as $label=>$value)<x-admin.metric-card :label="$label" :value="$value" icon="clipboard-list" />@endforeach
        </section>
    @endif
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">@foreach($items as $item)<x-admin.navigation-card :label="$item['label']" :href="isset($item['route']) ? route($item['route'],$item['parameters'] ?? []) : null" :description="$item['description'] ?? null" :planned="$item['planned'] ?? false" :icon="$item['icon'] ?? 'building'" />@endforeach</div>
    @if($related->isNotEmpty())<section class="mt-7"><h2 class="mb-4 font-bold text-[#102b50]">Related tools</h2><div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">@foreach($related as $item)<x-admin.navigation-card :label="$item['label']" :href="route($item['route'])" :icon="$item['icon']" />@endforeach</div></section>@endif
</x-admin.layout>
