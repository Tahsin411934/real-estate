<x-admin.layout title="ওভারভিউ (Dashboard)" :loading-table="$finance ? 'project-transactions-table' : null">
    <section data-project-overview data-summary-url="{{ route('admin.dashboard') }}">
        <header class="mb-6 flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 pb-5">
            <div><div class="flex flex-wrap items-center gap-3"><h2 class="text-xl font-extrabold text-[#102b50]">{{ $project->name }}</h2><span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800">{{ $project->code }}</span></div><p class="mt-2 text-xs leading-5 text-slate-500">{{ auth()->user()->name }} <span aria-hidden="true">&middot;</span> {{ $projectRole }}<span class="mx-2" aria-hidden="true">/</span>{{ $project->address ?: $project->district }}</p></div>
            @if($canManageFinance)<div class="flex flex-wrap gap-2"><button type="button" class="site-button" data-dialog-open="overview-settings-drawer"><i class="fa-solid fa-sliders" aria-hidden="true"></i><span>Budget &amp; site</span></button><button type="button" class="btn-primary" data-dialog-open="project-transaction-drawer"><i class="fa-solid fa-plus" aria-hidden="true"></i>নতুন লেনদেন যুক্ত করুন</button></div>@endif
        </header>
        <p hidden data-overview-notice role="status" class="mb-5 rounded-xl bg-emerald-50 p-4 text-sm text-emerald-800"></p>
        <div data-overview-panels>
            @include('dashboard::partials.panels')
        </div>
        @if($finance)
            <x-admin.data-table id="project-transactions-table" title="সাম্প্রতিক লেনদেন · Recent Transactions" :source="route('admin.dashboard.transactions',['project_id'=>$project->id]+request()->only('category'))" :export-buttons="true" scroll-height="50vh" :order="[[0,'desc']]" :columns="[
                ['label'=>'তারিখ','data'=>'entry_on'],['label'=>'ধরণ','data'=>'type','searchable'=>false],
                ['label'=>'খাত','data'=>'category','searchable'=>false],['label'=>'পার্টি / ব্যক্তি / ভেন্ডর','data'=>'party'],
                ['label'=>'বিবরণ','data'=>'description'],['label'=>'রেফারেন্স / ভাউচার','data'=>'reference'],
                ['label'=>'পরিমাণ','data'=>'amount_minor','searchable'=>false],
            ]">
                <x-slot:filters><form method="GET" data-overview-filter><label class="sr-only" for="overview-category">Head / category</label><select class="admin-form-input !w-auto" id="overview-category" name="category"><option value="">সব খাত / All categories</option>@foreach(\Modules\Finance\Services\ProjectCashLedger::HEADS as $key=>$label)<option value="{{ $key }}" @selected(request('category')===$key)>{{ $label }}</option>@endforeach</select><noscript><button class="site-button" type="submit">Filter</button></noscript></form></x-slot:filters>
            </x-admin.data-table>
        @endif
        @if($canManageFinance)@include('dashboard::partials.drawers')@endif
    </section>
</x-admin.layout>
