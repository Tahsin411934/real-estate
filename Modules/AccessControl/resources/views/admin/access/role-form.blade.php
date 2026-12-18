<x-admin.layout :title="$record ? 'Edit Role Permissions' : 'Create Role'">
    <x-slot:actions><a href="{{ route('admin.access.roles') }}" class="text-sm font-semibold">Back to roles</a></x-slot:actions>
    @include('accesscontrol::admin.access.feedback')
    <form method="POST" action="{{ $record ? route('admin.access.roles.update', $record->id) : route('admin.access.roles.store') }}" class="access-form rounded-xl border border-slate-200 bg-white p-5 sm:p-7">
        @csrf @if ($record) @method('PUT') @endif
        <div class="grid gap-5 md:grid-cols-3">
            <label>Role name <input name="name" required maxlength="100" value="{{ old('name', $record?->name) }}"></label>
            @if ($record)
                <div><p class="text-sm font-semibold">Code</p><p class="mt-3 text-sm text-slate-600">{{ $record->code }}</p></div>
                <div><p class="text-sm font-semibold">Scope</p><p class="mt-3 text-sm text-slate-600">{{ ucfirst($record->scope) }}</p></div>
            @else
                <label>Code <input name="code" required maxlength="64" pattern="[a-z][a-z0-9_]*" placeholder="project_accountant" value="{{ old('code') }}"></label>
                <label>Scope <select name="scope" required><option value="global" @selected(old('scope')==='global')>Global — all projects</option><option value="project" @selected(old('scope')==='project')>Project — assigned projects</option></select></label>
            @endif
        </div>
        <p class="mt-5 text-sm text-slate-500">Select the permissions this role needs. Include admin.access to open the admin panel and the related view permission for each module. Global-only permissions cannot be saved on a project role.</p>
        <div class="mt-6 grid gap-5 lg:grid-cols-2">
            @foreach ($permissions as $group => $items)
                <fieldset class="rounded-lg border border-slate-200 p-4"><legend class="px-2 text-sm font-bold text-[#102b50]">{{ ucfirst($group) }}</legend>
                    @foreach ($items as $permission)
                        <label class="access-choice my-2"><input type="checkbox" name="permissions[]" value="{{ $permission->id }}" @checked(in_array($permission->id, old('permissions', request()->old() ? [] : $assigned))) @disabled($record?->scope === 'project' && !in_array($permission->code, \Modules\AccessControl\Services\AccessManagement::PROJECT_PERMISSIONS))><span>{{ $permission->name }}<small class="block text-xs text-slate-500">{{ $permission->code }}</small></span></label>
                    @endforeach
                </fieldset>
            @endforeach
        </div>
        <x-primary-button class="mt-6">Save permissions</x-primary-button>
    </form>
</x-admin.layout>
