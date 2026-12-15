<x-admin.layout title="Projects" loading-table="projects-table">
    <div data-project-editor data-store-url="{{ route('admin.projects.store') }}">
    <p hidden data-project-notice role="status" class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800"></p>
    <x-admin.data-table
        id="projects-table"
        title="Project register"
        :source="route('admin.projects.data')"
        :export-buttons="true"
        scroll-height="60vh"
        :order="[[1, 'asc']]"
        :columns="[
            ['label' => 'Code', 'data' => 'code'],
            ['label' => 'Project', 'data' => 'name'],
            ['label' => 'District', 'data' => 'district', 'defaultContent' => '—'],
            ['label' => 'Status', 'data' => 'status'],
            ['label' => 'Actions', 'data' => 'actions', 'className' => 'no-export', 'defaultContent' => '', 'orderable' => false, 'searchable' => false],
        ]"
    >
        <x-slot:actions>
            @can('create-admin-project')
                <x-primary-button type="button" data-add-project aria-haspopup="dialog" aria-controls="project-drawer">Add Project</x-primary-button>
            @endcan
        </x-slot:actions>
    </x-admin.data-table>
    @include('projects::admin.project-drawer')
    </div>
</x-admin.layout>
