<x-admin.layout title="Property Inquiries" loading-table="property-inquiries-table">
    <p class="mb-6 text-sm text-slate-600">Property enquiries received through the website. Search, sort and review visitor details below.</p>
    <x-admin.data-table id="property-inquiries-table" title="Property inquiries"
        :source="route('admin.property-inquiries.data')" :export-buttons="true" :order="[[0, 'desc']]"
        :columns="[
            ['label' => 'Inquiry ID', 'data' => 'id'],
            ['label'=>'Project','data'=>'project_name','name'=>'p.name','defaultContent'=>'General enquiry'],
            ['label' => 'Name', 'data' => 'name'],
            ['label' => 'Phone', 'data' => 'phone'],
            ['label' => 'Email', 'data' => 'email', 'defaultContent' => 'Not provided'],
            ['label' => 'Message', 'data' => 'message', 'defaultContent' => 'No additional information', 'className' => 'inquiry-message'],
            ['label' => 'Received at', 'data' => 'created_at'],
        ]" />
</x-admin.layout>
