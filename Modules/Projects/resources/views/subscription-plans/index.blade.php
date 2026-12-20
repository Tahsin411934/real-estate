<x-admin.layout title="Subscription plans" loading-table="subscription-plans-table">
    <x-slot:actions><button type="button" class="btn-primary" data-plan-add aria-haspopup="dialog" aria-controls="subscription-plan-drawer">Add subscription plan</button></x-slot:actions>
    <div data-subscription-plan-editor data-store-url="{{ route('platform.plans.store') }}" data-edit-base="{{ url('/platform/subscription-plans') }}">
    <p hidden data-plan-notice role="status" class="mb-5 rounded-xl bg-emerald-50 p-4 text-sm text-emerald-800"></p>
    @if(session('status'))<p role="status" class="mb-5 rounded-xl bg-emerald-50 p-4 text-sm text-emerald-800">{{ session('status') }}</p>@endif
    <p class="mb-5 text-sm text-slate-600">Manage monthly plans for new project subscriptions. Inactive plans cannot be selected for new projects.</p>
    <x-admin.data-table id="subscription-plans-table" title="Subscription plan register" :source="route('platform.plans.data')" :export-buttons="true" :columns="[
        ['label'=>'Plan','data'=>'name'],
        ['label'=>'Monthly subscription','data'=>'monthly_amount_minor','searchable'=>false],
        ['label'=>'Billing','data'=>'duration','orderable'=>false,'searchable'=>false],
        ['label'=>'Features','data'=>'features','orderable'=>false,'searchable'=>false],
        ['label'=>'Status','data'=>'is_active','searchable'=>false],
        ['label'=>'Actions','data'=>'actions','className'=>'no-export','orderable'=>false,'searchable'=>false],
    ]" />
    @include('projects::subscription-plans.drawer')
    </div>
</x-admin.layout>
