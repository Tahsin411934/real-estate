<x-admin.layout title="Projects & Subscriptions" loading-table="subscription-projects-table">
    <x-slot:actions><a class="btn-primary" href="{{ route('platform.projects.create') }}">Create project</a></x-slot:actions>
    <div class="mb-6 rounded-xl bg-[#102b50] p-6 text-white"><p class="text-xs font-semibold uppercase tracking-widest text-amber-300">Super Admin workspace</p><h2 class="mt-2 text-xl font-bold">Your project subscriptions, in one place.</h2><p class="mt-2 text-sm text-blue-100">Create a project, appoint its administrator and track monthly subscription payments. Due payments do not block project access.</p></div>
    @if(session('status'))<p role="status" class="mb-4 rounded-lg bg-emerald-50 p-4 text-emerald-800">{{ session('status') }}</p>@endif
    <x-admin.data-table id="subscription-projects-table" title="Project subscriptions" :source="route('platform.projects.data')" :export-buttons="true" scroll-height="60vh" :order="[[1,'asc']]" :columns="[
        ['label'=>'Code','data'=>'code','name'=>'p.code'],
        ['label'=>'Project','data'=>'name','name'=>'p.name'],
        ['label'=>'Location','data'=>'district','name'=>'p.district','defaultContent'=>'—'],
        ['label'=>'Project Admin','data'=>'email','name'=>'u.email'],
        ['label'=>'Plan','data'=>'plan_name','name'=>'s.plan_name','defaultContent'=>'—'],
        ['label'=>'Monthly subscription','data'=>'monthly_subscription','orderable'=>false,'searchable'=>false],
        ['label'=>'W.e.f.','data'=>'starts_on','name'=>'s.starts_on','defaultContent'=>'—'],
        ['label'=>'Subscription due','data'=>'due_minor','orderable'=>false,'searchable'=>false],
        ['label'=>'Actions','data'=>'actions','className'=>'no-export','orderable'=>false,'searchable'=>false],
    ]" />
</x-admin.layout>
