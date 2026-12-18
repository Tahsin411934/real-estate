<x-admin.layout title="Roles & Permissions" loading-table="access-roles-table">
    <x-admin.data-table id="access-roles-table" title="Access roles" :source="route('admin.access.roles.data')" :columns="[
        ['label'=>'ID','data'=>'id'], ['label'=>'Role','data'=>'name'], ['label'=>'Code','data'=>'code'], ['label'=>'Scope','data'=>'scope'],
        ['label'=>'Actions','data'=>'actions','orderable'=>false,'searchable'=>false],
    ]">
        <x-slot:actions><x-primary-button :href="route('admin.access.roles.create')">Create role</x-primary-button></x-slot:actions>
    </x-admin.data-table>
</x-admin.layout>
