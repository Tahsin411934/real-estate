<x-admin.layout title="Access Activity Logs" loading-table="access-activity-table">
    <p class="mb-5 text-sm text-slate-600">User, role and project-access changes recorded by this module. Password values are never logged.</p>
    <x-admin.data-table id="access-activity-table" title="Access changes" :source="route('admin.access.activity.data')" :order="[[0,'desc']]" :columns="[
        ['label'=>'ID','data'=>'id'], ['label'=>'Actor','data'=>'actor','defaultContent'=>'Deleted account'], ['label'=>'Action','data'=>'action'],
        ['label'=>'Subject','data'=>'subject_type'], ['label'=>'Subject ID','data'=>'subject_id'], ['label'=>'Recorded at','data'=>'created_at'],
    ]" />
</x-admin.layout>
