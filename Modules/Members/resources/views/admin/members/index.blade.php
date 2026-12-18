<x-admin.layout title="Members" loading-table="members-table">
    <div data-member-editor data-member-store="{{ route('admin.members.store') }}">
    <p hidden data-member-notice role="status" class="mb-4 rounded-lg bg-emerald-50 p-4 text-sm text-emerald-800"></p>
    <x-admin.data-table id="members-table" title="Member register" :source="route('admin.members.data')" :export-buttons="true"
        :columns="[
            ['label' => 'Member code', 'data' => 'member_code'],
            ['label' => 'Name', 'data' => 'full_name'],
            ['label' => 'Mobile', 'data' => 'phone', 'defaultContent' => '—'],
            ['label' => 'Email', 'data' => 'contact_email', 'defaultContent' => '—'],
            ['label' => 'Status', 'data' => 'status'],
            ['label' => 'Actions', 'data' => 'actions', 'orderable' => false, 'searchable' => false, 'className' => 'no-export whitespace-nowrap'],
        ]">
        <x-slot:actions>
            @can('manage-members')<x-primary-button type="button" data-member-add aria-haspopup="dialog" aria-controls="member-drawer">Add Member</x-primary-button>@endcan
        </x-slot:actions>
    </x-admin.data-table>
    @can('manage-members') @include('members::admin.members.drawer') @endcan
    </div>
</x-admin.layout>
