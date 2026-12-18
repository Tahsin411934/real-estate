<x-admin.layout :title="$record->exists ? 'Edit User Access' : 'Create User Account'">
    <x-slot:actions><a href="{{ route('admin.access.users') }}" class="text-sm font-semibold">Back to users</a></x-slot:actions>
    @include('accesscontrol::admin.access.feedback')
    <form method="POST" action="{{ $record->exists ? route('admin.access.users.update', $record) : route('admin.access.users.store') }}" class="access-form max-w-4xl rounded-xl border border-slate-200 bg-white p-5 sm:p-7">
        @csrf @if ($record->exists) @method('PUT') @endif
        <div class="grid gap-5 sm:grid-cols-2">
            <label>Name <input name="name" required maxlength="160" autocomplete="name" value="{{ old('name', $record->name) }}"></label>
            <label>Email <input name="email" type="email" required maxlength="254" autocomplete="email" value="{{ old('email', $record->email) }}"></label>
            <label>{{ $record->exists ? 'New password (leave blank to keep)' : 'Password' }}<input name="password" type="password" autocomplete="new-password" minlength="12" @required(!$record->exists)></label>
            <label>Confirm password <input name="password_confirmation" type="password" autocomplete="new-password" minlength="12"></label>
        </div>
        <p class="mt-3 text-xs text-slate-500">Passwords need at least 12 characters, including letters and numbers. Setting a new password signs out existing sessions.</p>
        <fieldset class="mt-6"><legend class="mb-3 font-semibold">Global roles</legend><p class="mb-3 text-sm text-slate-500">Global roles apply across all projects. Assign project-only roles from Project Access.</p>
            <div class="grid gap-3 sm:grid-cols-2">
                @forelse ($roles as $role)<label class="access-choice"><input type="checkbox" name="roles[]" value="{{ $role->id }}" @checked(in_array($role->id, old('roles', request()->old() ? [] : $assigned)))><span>{{ $role->name }}<small class="block text-xs text-slate-500">{{ $role->code }}</small></span></label>
                @empty<p class="text-sm text-slate-500">Create a global role first to assign permissions.</p>@endforelse
            </div>
        </fieldset>
        <input type="hidden" name="account_active" value="0">
        <label class="access-choice mt-6"><input type="checkbox" name="account_active" value="1" @checked(old('account_active', $record->account_active ?? true))>Account active</label>
        <p class="mt-2 text-xs text-slate-500">Inactive accounts cannot sign in or continue an existing session. Member portal restrictions still apply independently.</p>
        <div class="mt-6 flex flex-wrap gap-3"><x-primary-button>Save user</x-primary-button>@if ($record->exists)<a class="inline-flex min-h-11 items-center px-3 text-sm font-semibold" href="{{ route('admin.access.projects', ['user' => $record->id]) }}">Manage project access &rarr;</a>@endif</div>
    </form>
</x-admin.layout>
