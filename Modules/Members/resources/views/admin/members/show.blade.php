<x-admin.layout :title="$member->full_name">
    <div data-member-editor data-member-store="{{ route('admin.members.store') }}" data-member-refresh>
    @if (session('status'))<p role="status" class="mb-4 rounded-lg bg-emerald-50 p-4 text-sm text-emerald-800">{{ session('status') }}</p>@endif
    @if ($errors->any())<div role="alert" class="mb-4 rounded-lg bg-red-50 p-4 text-sm text-red-800">{{ implode(' ', $errors->all()) }}</div>@endif
    @if($application) @include('members::admin.members.application') @endif
    <div class="mb-6 grid gap-5 lg:grid-cols-2">
        <section aria-labelledby="member-profile-title" class="rounded-xl border border-slate-200 bg-white p-6">
            <div class="mb-4 flex items-center justify-between gap-3">
                <h2 id="member-profile-title" class="text-lg font-bold">Member profile</h2>
                @can('view-ledger')<a href="{{ route('admin.ledger.index', ['member' => $member->id]) }}" class="text-sm font-semibold underline">Member Ledger</a>@endcan
                @can('manage-members')<x-primary-button type="button" data-action-edit="{{ route('admin.members.edit', $member->id) }}" aria-haspopup="dialog" aria-controls="member-drawer">Edit Member</x-primary-button>@endcan
            </div>
            <dl class="grid grid-cols-[auto_1fr] gap-x-5 gap-y-3 text-sm">
                @foreach (['member_code' => 'Member code', 'full_name' => 'Name', 'phone' => 'Mobile', 'contact_email' => 'Email', 'address' => 'Address', 'status' => 'Status'] as $key => $label)
                    <dt class="font-semibold text-slate-600">{{ $label }}</dt><dd class="break-words">{{ $member->$key ?: '—' }}</dd>
                @endforeach
            </dl>
        </section>
        <section aria-labelledby="portal-access-title" class="rounded-xl border border-slate-200 bg-white p-6">
            <h2 id="portal-access-title" class="mb-3 text-lg font-bold">Member portal access</h2>
            <p class="mb-4 text-sm text-slate-600">{{ $portalUser ? $portalUser->email.' · '.ucfirst($portalUser->member_portal_status ?? 'unconfigured') : 'Portal access has not been assigned.' }}</p>
            @can('manage-members')
                @if($application && $application->status !== 'approved')
                    <p class="rounded-lg bg-amber-50 p-4 text-sm leading-6 text-amber-900">{{ $application->status === 'pending' ? 'Review and approve this application before creating a portal login.' : 'This application was rejected. Portal access has not been granted.' }}</p>
                @elseif (!$portalUser || $portalUser->member_portal_status !== 'suspended')
                    <form method="POST" action="{{ route('admin.members.credentials', $member->id) }}" class="space-y-3">
                        @csrf
                        @if (!$portalUser)
                            <details class="text-sm">
                                <summary class="cursor-pointer font-semibold">Link a reviewed existing account</summary>
                                <label class="mt-3 grid gap-1">Account email<input name="existing_user_email" type="email" class="admin-form-input"></label>
                                <label class="mt-3 flex items-start gap-2"><input type="checkbox" name="confirm_link" value="1" class="mt-1 rounded">I verified that this account belongs to this member.</label>
                            </details>
                        @endif
                        <label class="grid gap-1 text-sm font-semibold">Portal password
                            <input type="password" name="password" required minlength="8" autocomplete="new-password" class="admin-form-input">
                        </label>
                        <label class="grid gap-1 text-sm font-semibold">Confirm portal password
                            <input type="password" name="password_confirmation" required autocomplete="new-password" class="admin-form-input">
                        </label>
                        <x-primary-button>{{ $portalUser ? 'Update Portal Password' : 'Create Portal Login' }}</x-primary-button>
                    </form>
                @endif
                @if ($portalUser)
                    <form method="POST" action="{{ route('admin.members.access', $member->id) }}" class="mt-4">
                        @csrf
                        <input type="hidden" name="portal_status" value="{{ $portalUser->member_portal_status === 'suspended' ? 'active' : 'suspended' }}">
                        <x-secondary-button type="submit">{{ $portalUser->member_portal_status === 'suspended' ? 'Restore Access' : 'Suspend Access' }}</x-secondary-button>
                    </form>
                @endif
            @endcan
        </section>
    </div>
    @include('finance::statements.member')
    @can('manage-members') @include('members::admin.members.drawer') @endcan
    </div>
</x-admin.layout>
