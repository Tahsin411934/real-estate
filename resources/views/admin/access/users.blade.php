<x-admin.layout title="User Accounts" loading-table="access-users-table">
    <x-admin.data-table id="access-users-table" title="User accounts" :source="route('admin.access.users.data')" :columns="[
        ['label'=>'ID','data'=>'id'], ['label'=>'Name','data'=>'name'], ['label'=>'Email','data'=>'email'],
        ['label'=>'Account status','data'=>'account_active'], ['label'=>'Created','data'=>'created_at'],
        ['label'=>'Actions','data'=>'actions','orderable'=>false,'searchable'=>false],
    ]">
        <x-slot:actions><x-primary-button :href="route('admin.access.users.create')">Add user</x-primary-button></x-slot:actions>
    </x-admin.data-table>
</x-admin.layout>
