<x-admin.drawer id="member-drawer">
    <x-slot:heading><span data-member-title>Add Member</span></x-slot:heading>
    <p hidden data-member-error role="alert" class="mb-4 rounded-lg bg-red-50 p-3 text-sm text-red-800"></p>
    <p hidden data-member-loading role="status" class="mb-4 text-sm text-slate-600">Loading member…</p>
    <form id="member-form">
        <fieldset class="grid gap-4">
            @if(isset($memberProjects) && $memberProjects->isNotEmpty())
                <div class="grid gap-1.5"><label for="drawer-member-project" class="text-sm font-semibold">Project (new members)</label><select id="drawer-member-project" name="project_id" class="admin-form-input">@foreach($memberProjects as $memberProject)<option value="{{ $memberProject->id }}">{{ $memberProject->name }}</option>@endforeach</select><p class="text-xs text-slate-500">Existing members remain in their original project.</p></div>
            @endif
            @foreach (['full_name' => ['Full name', 'text', 160], 'phone' => ['Mobile', 'tel', 32], 'contact_email' => ['Email', 'email', 254], 'address' => ['Address', 'text', 255]] as $field => [$label, $type, $max])
                <div class="grid gap-1.5">
                    <label for="drawer-member-{{ $field }}" class="text-sm font-semibold">{{ $label }}</label>
                    <input id="drawer-member-{{ $field }}" name="{{ $field }}" type="{{ $type }}" maxlength="{{ $max }}" class="admin-form-input"
                        aria-describedby="drawer-member-{{ $field }}-error" @required(in_array($field, ['full_name', 'phone']))>
                    <p id="drawer-member-{{ $field }}-error" hidden data-member-field-error="{{ $field }}" class="text-sm text-red-700"></p>
                </div>
            @endforeach
            <p hidden data-member-email-note class="text-xs text-slate-600">This email belongs to the linked portal account. Contact the office to review an email change.</p>
            <div class="grid gap-1.5 border-t border-slate-200 pt-4">
                <label for="drawer-member-password" class="text-sm font-semibold">Portal password</label>
                <input id="drawer-member-password" name="password" type="password" minlength="8" autocomplete="new-password"
                       class="admin-form-input" aria-describedby="drawer-member-password-help drawer-member-password-error">
                <p id="drawer-member-password-help" class="text-xs text-slate-600">Set a password to enable email and password login. Leave blank to keep the current access settings.</p>
                <p id="drawer-member-password-error" hidden data-member-field-error="password" class="text-sm text-red-700"></p>
            </div>
            <div class="grid gap-1.5">
                <label for="drawer-member-password-confirmation" class="text-sm font-semibold">Confirm portal password</label>
                <input id="drawer-member-password-confirmation" name="password_confirmation" type="password" autocomplete="new-password" class="admin-form-input">
            </div>
            <div class="grid gap-1.5">
                <label for="drawer-member-status" class="text-sm font-semibold">Member status</label>
                <select id="drawer-member-status" name="status" class="admin-form-input">
                    <option value="active">Active</option><option value="inactive">Inactive</option>
                </select>
                <p hidden data-member-field-error="status" class="text-sm text-red-700"></p>
            </div>
        </fieldset>
    </form>
    <x-slot:footer>
        <x-secondary-button data-dialog-close>Cancel</x-secondary-button>
        <x-primary-button form="member-form" data-member-submit>Save Member</x-primary-button>
    </x-slot:footer>
</x-admin.drawer>
