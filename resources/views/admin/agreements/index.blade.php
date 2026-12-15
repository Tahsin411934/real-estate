<x-admin.layout title="Sale Agreements" loading-table="agreements-table">
    <x-admin.data-table id="agreements-table" title="Sale agreements" :source="route('admin.agreements.data')" :export-buttons="true" :order="[[5, 'desc']]"
        :columns="[
            ['label' => 'Agreement', 'data' => 'sale_number', 'name' => 'sale.sale_number'],
            ['label' => 'Member', 'data' => 'member_name', 'name' => 'member.full_name'],
            ['label' => 'Project', 'data' => 'project_name', 'name' => 'project.name'],
            ['label' => 'Property', 'data' => 'property_code', 'name' => 'property.code'],
            ['label' => 'Final price (BDT)', 'data' => 'sale_price', 'name' => 'sale.sale_price'],
            ['label' => 'Agreement date', 'data' => 'sold_at', 'name' => 'sale.sold_at'],
            ['label' => 'Actions', 'data' => 'actions', 'orderable' => false, 'searchable' => false, 'className' => 'no-export'],
        ]">
        <x-slot:actions><a href="{{ route('admin.bookings.index') }}" class="text-sm font-semibold underline">View bookings</a></x-slot:actions>
    </x-admin.data-table>
</x-admin.layout>
