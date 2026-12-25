<x-admin.layout :title="$kind==='users' ? 'Project Users' : 'Project Roles & Permissions'" loading-table="project-team-table">
    <x-slot:actions><a class="site-button" href="{{ route('admin.team.index',$kind==='roles' ? 'users' : 'roles') }}">{{ $kind==='roles' ? 'Manage project users' : 'Manage roles & permissions' }}</a></x-slot:actions>
    <div data-project-team data-kind="{{ $kind }}" data-store-url="{{ route('admin.team.store',$kind) }}">
        <section class="mb-5 rounded-xl border border-slate-200 bg-white p-5"><p class="text-xs font-semibold uppercase tracking-wide text-amber-700">{{ $project->name }}</p><h2 class="mt-2 text-lg font-bold text-[#102b50]">{{ $kind==='users' ? 'Your project team' : 'Access that fits each responsibility' }}</h2><p class="mt-2 text-sm leading-6 text-slate-500">{{ $kind==='users' ? 'Create staff accounts and assign roles within this project. The project owner and platform administrators are protected.' : 'Create roles for this project. You can grant your own project permissions; platform access is excluded. The administrator role is protected.' }}</p>@if($kind==='users' && $roles->isEmpty())<p class="mt-3 text-sm">Create a project role before adding staff. <a class="font-semibold underline" href="{{ route('admin.team.index','roles') }}">Manage roles</a></p>@endif</section>
        <p hidden data-team-notice role="status" class="mb-5 rounded-xl bg-emerald-50 p-4 text-sm text-emerald-800"></p>
        <x-admin.data-table id="project-team-table" :title="$kind==='users' ? 'Project staff accounts' : 'Project access roles'" :source="route('admin.team.data',$kind)" :export-buttons="true" scroll-height="60vh" :columns="$kind==='users' ? [
            ['label'=>'Name','data'=>'name','name'=>'u.name'],['label'=>'Email / Login','data'=>'email','name'=>'u.email'],['label'=>'Roles','data'=>'role_names','name'=>'assigned.role_names'],['label'=>'Status','data'=>'account_active','orderable'=>false,'searchable'=>false],['label'=>'Actions','data'=>'actions','orderable'=>false,'searchable'=>false,'className'=>'no-export'],
        ] : [
            ['label'=>'Role','data'=>'name','name'=>'r.name'],['label'=>'Assigned users','data'=>'assigned_users','orderable'=>false,'searchable'=>false],['label'=>'Type','data'=>'role_type','orderable'=>false,'searchable'=>false],['label'=>'Actions','data'=>'actions','orderable'=>false,'searchable'=>false,'className'=>'no-export'],
        ]"><x-slot:actions><x-primary-button type="button" data-team-add aria-haspopup="dialog" aria-controls="team-drawer" :disabled="$kind==='users' && $roles->isEmpty()">{{ $kind==='users' ? 'Add user' : 'Add role' }}</x-primary-button></x-slot:actions></x-admin.data-table>
        <x-admin.drawer id="team-drawer" size="2xl">
            <x-slot:heading><span data-team-title>{{ $kind==='users' ? 'Add project user' : 'Add project role' }}</span></x-slot:heading>
            <p hidden data-team-loading role="status" class="py-5 text-sm text-slate-500">Loading details…</p>
            <p hidden data-team-error role="alert" tabindex="-1" class="mb-4 rounded-lg bg-red-50 p-4 text-sm text-red-800"></p>
            <form id="project-team-form">
                <fieldset class="grid min-w-0 gap-4">
                    <div><label for="team-name" class="mb-2 block text-sm font-semibold">{{ $kind==='users' ? 'Full name' : 'Role name' }}</label><input id="team-name" name="name" class="admin-form-input" maxlength="100" required></div>
                    @if($kind==='users')
                        <div><label for="team-email" class="mb-2 block text-sm font-semibold">Email / Login</label><input id="team-email" name="email" type="email" class="admin-form-input" maxlength="255" autocomplete="off" required></div>
                        <div class="grid min-w-0 gap-4 sm:grid-cols-2"><div><label for="team-password" class="mb-2 block text-sm font-semibold">Password</label><input id="team-password" name="password" type="password" class="admin-form-input" minlength="12" autocomplete="new-password" required></div><div><label for="team-password-confirmation" class="mb-2 block text-sm font-semibold">Confirm password</label><input id="team-password-confirmation" name="password_confirmation" type="password" class="admin-form-input" minlength="12" autocomplete="new-password" required></div></div>
                        <p class="text-xs leading-6 text-slate-500">Use at least 12 characters with letters and numbers. On edit, leave both password fields empty to keep the current password.</p>
                        <div><label for="team-status" class="mb-2 block text-sm font-semibold">Account status</label><select id="team-status" name="account_active" class="admin-form-input"><option value="1">Active</option><option value="0">Inactive</option></select></div>
                        <fieldset class="grid gap-3 rounded-lg border border-slate-200 p-4"><legend class="px-2 text-sm font-semibold">Project roles</legend>@foreach($roles as $role)<label class="flex items-center gap-3 text-sm"><input type="checkbox" name="roles[]" value="{{ $role->id }}" class="rounded border-slate-300">{{ $role->name }}</label>@endforeach</fieldset>
                    @else
                        <p class="text-xs leading-6 text-slate-500">Admin sign-in and My Project access are included. Selecting an action also includes its module's view permission.</p>
                        <div class="grid gap-4 sm:grid-cols-2">@foreach($permissions as $group=>$items)<fieldset class="rounded-lg border border-slate-200 p-4"><legend class="px-2 text-sm font-bold text-[#102b50]">{{ ucfirst($group) }}</legend>@foreach($items as $permission)<label class="my-3 flex items-start gap-3 text-sm"><input type="checkbox" name="permissions[]" value="{{ $permission->id }}" class="mt-1 rounded border-slate-300"><span>{{ $permission->name }}<small class="mt-1 block text-xs text-slate-500">{{ $permission->code }}</small></span></label>@endforeach</fieldset>@endforeach</div>
                    @endif
                </fieldset>
            </form>
            <x-slot:footer><x-secondary-button type="button" data-dialog-close>Cancel</x-secondary-button><x-primary-button form="project-team-form" data-team-save>Save</x-primary-button></x-slot:footer>
        </x-admin.drawer>
    </div>
</x-admin.layout>
