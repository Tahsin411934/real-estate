@php($title = match($kind) { 'receipts' => 'Money Receipts', 'reversed' => 'Payment Reversals', default => 'Payments' })
<x-admin.layout :title="$title" loading-table="payments-table">
    <div data-payment-actions>
        <p hidden data-payment-notice role="status" class="mb-4 rounded-lg bg-emerald-50 p-4 text-sm text-emerald-800"></p>
        <x-admin.data-table id="payments-table" :title="$title" :source="route('admin.payments.data', ['kind' => $kind])"
            :export-buttons="true" :order="[[5, 'desc']]" :columns="[
                ['label' => 'Payment', 'data' => 'payment_number', 'name' => 'payment.payment_number'],
                ['label' => 'Member', 'data' => 'member_name', 'name' => 'member.full_name'],
                ['label' => 'Agreement', 'data' => 'sale_number', 'name' => 'sale.sale_number'],
                ['label' => 'Property', 'data' => 'property_code', 'name' => 'property.code'],
                ['label' => 'Amount (BDT)', 'data' => 'amount', 'name' => 'payment.amount'],
                ['label' => 'Received', 'data' => 'received_on', 'name' => 'payment.received_on'],
                ['label' => 'Receipt', 'data' => 'receipt_number', 'name' => 'receipt.receipt_number', 'defaultContent' => '—'],
                ['label' => 'Status', 'data' => 'status', 'orderable' => false, 'searchable' => false],
                ['label' => 'Actions', 'data' => 'actions', 'orderable' => false, 'searchable' => false, 'className' => 'no-export whitespace-nowrap'],
            ]">
            <x-slot:actions>@if ($canCreate)<x-primary-button :href="route('admin.payments.create')">Add Payment</x-primary-button>@endif</x-slot:actions>
        </x-admin.data-table>
        @include('finance::admin.payments.reverse-drawer')
    </div>
</x-admin.layout>
