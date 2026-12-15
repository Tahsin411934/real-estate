<x-admin.layout title="Installment Schedules" loading-table="schedules-table">
    <x-admin.data-table id="schedules-table" title="Agreement schedules" :source="route('admin.installments.data')" :export-buttons="true"
        :columns="[
            ['label' => 'Agreement', 'data' => 'sale_number', 'name' => 'sale.sale_number'],
            ['label' => 'Member', 'data' => 'member_name', 'name' => 'member.full_name'],
            ['label' => 'Project', 'data' => 'project_name', 'name' => 'project.name'],
            ['label' => 'Property', 'data' => 'property_code', 'name' => 'property.code'],
            ['label' => 'Agreement price (BDT)', 'data' => 'sale_price', 'name' => 'sale.sale_price'],
            ['label' => 'Installments', 'data' => 'installment_count', 'orderable' => false, 'searchable' => false],
            ['label' => 'Actions', 'data' => 'actions', 'orderable' => false, 'searchable' => false, 'className' => 'no-export'],
        ]" />
</x-admin.layout>
