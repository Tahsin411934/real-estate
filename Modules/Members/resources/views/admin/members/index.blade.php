<x-admin.layout title="Members" loading-table="members-table">
    <div data-member-editor data-member-store="{{ route('admin.members.store') }}">
    <p hidden data-member-notice role="status" class="mb-4 rounded-lg bg-emerald-50 p-4 text-sm text-emerald-800"></p>
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-slate-500">Review website applications before assigning member portal access.</p>
        <nav class="flex flex-wrap gap-2" aria-label="Member register filters">
            @foreach ([''=>'All members', 'pending'=>'Pending ('.$pendingApplications.')', 'approved'=>'Approved', 'rejected'=>'Rejected'] as $filter=>$label)
                <a href="{{ route('admin.members.index', $filter ? ['applications'=>$filter] : []) }}" @if(request('applications', '') === $filter) aria-current="page" @endif
                   class="rounded-lg border px-3 py-2 text-xs font-semibold {{ request('applications', '') === $filter ? 'border-[#102b50] bg-[#102b50] text-white' : 'border-slate-200 bg-white text-slate-600' }}">{{ $label }}</a>
            @endforeach
        </nav>
    </div>
    <x-admin.data-table id="members-table" title="Member register" :source="route('admin.members.data', ['applications'=>request('applications')])" :export-buttons="true"
        :columns="[
            ['label' => 'Member code', 'data' => 'member_code', 'name'=>'member_profiles.member_code'],
            ['label' => 'Name', 'data' => 'full_name', 'name'=>'member_profiles.full_name'],
            ['label' => 'Mobile', 'data' => 'phone', 'name'=>'member_profiles.phone', 'defaultContent' => '—'],
            ['label' => 'Email', 'data' => 'contact_email', 'name'=>'member_profiles.contact_email', 'defaultContent' => '—'],
            ['label' => 'Status', 'data' => 'status', 'name'=>'member_profiles.status'],
            ['label' => 'Application', 'data'=>'application_status', 'name'=>'application.status', 'defaultContent'=>'Office member'],
            ['label' => 'Actions', 'data' => 'actions', 'orderable' => false, 'searchable' => false, 'className' => 'no-export whitespace-nowrap'],
        ]">
        <x-slot:actions>
            @can('manage-members')<x-primary-button type="button" data-member-add aria-haspopup="dialog" aria-controls="member-drawer">Add Member</x-primary-button>@endcan
        </x-slot:actions>
    </x-admin.data-table>
    @can('manage-members') @include('members::admin.members.drawer') @endcan
    </div>
</x-admin.layout>
