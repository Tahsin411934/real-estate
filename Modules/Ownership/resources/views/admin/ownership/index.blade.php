@php($title = $kind === 'shares' ? 'Land Share Registry' : 'Unit Allotments')
<x-admin.layout :title="$title">
    <div data-ownership-editor data-kind="{{ $kind }}" data-today="{{ now('Asia/Dhaka')->toDateString() }}"
         @if(request()->integer('sale') > 0) data-initial-url="{{ route('admin.ownership.edit', [$kind, request()->integer('sale')]) }}" @endif>
        <p class="mb-5 max-w-3xl text-sm leading-6 text-slate-600">
            {{ $kind === 'shares' ? 'Allocate project land shares to members through their recorded agreements. Complete deed information when registration is recorded.' : 'Flat allotments are created automatically when an agreement is confirmed. Member, flat and allotment date come from the agreement. Existing allotment notes can be updated here.' }}
        </p>
        @unless(request()->attributes->get('buildself.project_id'))
        <form method="GET" class="mb-6 flex flex-wrap items-end gap-4 rounded-xl border border-slate-200 bg-white p-5">
            <div class="grid min-w-0 flex-1 gap-1.5 sm:max-w-sm">
                <label for="ownership-project" class="text-sm font-semibold">Project</label>
                <select id="ownership-project" name="project" class="admin-form-input">
                    <option value="">All projects</option>
                    @foreach($projects as $item)<option value="{{ $item->id }}" @selected($project == $item->id)>{{ $item->name }}</option>@endforeach
                </select>
            </div>
            <x-primary-button>Apply Filter</x-primary-button>
            <a href="{{ route('admin.ownership.index', $kind) }}" class="inline-flex min-h-11 items-center px-3 text-sm font-semibold text-slate-600">Reset</a>
        </form>
        @endunless

        @if($kind === 'shares' && $selected)
            <section class="mb-6 rounded-xl border border-slate-200 bg-white p-5">
                <h2 class="text-lg font-bold text-[#102b50]">Project share capacity</h2>
                <dl class="mt-4 grid gap-4 sm:grid-cols-3">
                    @foreach(['Total shares' => $selected->total_land_shares ?? 'Not configured', 'Allocated shares' => $allocated, 'Remaining shares' => $remaining] as $label => $value)
                        <div class="rounded-lg bg-slate-50 p-4"><dt class="text-sm text-slate-600">{{ $label }}</dt><dd class="mt-1 text-xl font-bold">{{ $value }}</dd></div>
                    @endforeach
                </dl>
                @if($canManage)
                    <form data-ownership-capacity action="{{ route('admin.ownership.capacity', [$kind, $selected->id]) }}" class="mt-5 flex flex-wrap items-end gap-3">
                        <input type="hidden" name="version" value="{{ hash('sha256', (string) $selected->total_land_shares) }}">
                        <div class="grid gap-1.5"><label for="total-land-shares" class="text-sm font-semibold">Total project land shares</label>
                            <input id="total-land-shares" name="total_land_shares" type="number" min="0.0001" max="9999999999.9999" step="0.0001" required value="{{ $selected->total_land_shares }}" class="admin-form-input">
                        </div>
                        <x-primary-button>Save Total Shares</x-primary-button>
                        <p hidden data-capacity-error role="alert" class="w-full text-sm text-red-700"></p>
                    </form>
                @endif
                <p class="mt-3 text-xs text-slate-600">Use one consistent share unit throughout this project. Allocated shares cannot exceed the project total.</p>
            </section>
        @elseif($kind === 'shares')
            <p class="mb-6 rounded-lg border border-blue-100 bg-blue-50 p-4 text-sm text-blue-900">Select a project to configure its total land shares and see the remaining capacity.</p>
        @endif
        <x-admin.data-table id="ownership-table" :title="$kind === 'shares' ? 'Agreement share allocations' : 'Agreement flat allotments'"
            :source="route('admin.ownership.data', ['kind' => $kind, 'project' => $project])"
            :columns="array_merge([
                ['label' => 'Agreement', 'data' => 'sale_number', 'name' => 'sale.sale_number'],
                ['label' => 'Member', 'data' => 'member_name', 'name' => 'member.full_name'],
                ['label' => 'Member code', 'data' => 'member_code', 'name' => 'member.member_code'],
                ['label' => 'Project', 'data' => 'project_name', 'name' => 'project.name'],
                ['label' => 'Property', 'data' => 'property_code', 'name' => 'property.code'],
            ], $kind === 'shares' ? [
                ['label' => 'Shares', 'data' => 'quantity', 'name' => 'record.quantity', 'defaultContent' => 'Not allocated'],
                ['label' => 'Allocated', 'data' => 'allocated_on', 'name' => 'record.allocated_on', 'defaultContent' => '—'],
                ['label' => 'Deed', 'data' => 'deed_number', 'name' => 'record.deed_number', 'defaultContent' => 'Not registered'],
                ['label' => 'Registered', 'data' => 'registered_on', 'name' => 'record.registered_on', 'defaultContent' => '—'],
                ['label' => 'Registration office', 'data' => 'registration_office', 'name' => 'record.registration_office', 'defaultContent' => '—'],
            ] : [
                ['label' => 'Allotment', 'data' => 'allotment_number', 'name' => 'record.allotment_number', 'defaultContent' => 'Not allotted'],
                ['label' => 'Allotted', 'data' => 'allotted_on', 'name' => 'record.allotted_on', 'defaultContent' => '—'],
            ], [
                ['label' => 'Actions', 'data' => 'actions', 'orderable' => false, 'searchable' => false, 'className' => 'no-export whitespace-nowrap'],
            ])" />

        <x-admin.drawer id="ownership-drawer">
            <x-slot:heading><span data-ownership-heading>{{ $title }}</span></x-slot:heading>
            <p hidden data-ownership-loading role="status" class="py-8 text-sm text-slate-600">Loading agreement…</p>
            <p hidden data-ownership-error role="alert" tabindex="-1" class="mb-4 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800"></p>
            <form id="ownership-form" hidden>
                <fieldset class="space-y-4">
                    <dl data-ownership-summary class="grid gap-2 rounded-lg bg-slate-50 p-4 text-sm"></dl>
                    @if($kind === 'shares')
                        <div class="grid gap-1.5"><label for="ownership-quantity" class="text-sm font-semibold">Share quantity</label>
                            <input id="ownership-quantity" name="quantity" type="number" min="0.0001" max="9999999999.9999" step="0.0001" required class="admin-form-input">
                            <p class="text-xs text-slate-600">Pre-filled from the flat configuration when available. Quantity must fit the project capacity.</p>
                        </div>
                    @endif
                    <div class="grid gap-1.5">
                        <label for="ownership-date" class="text-sm font-semibold">{{ $kind === 'shares' ? 'Allocation date' : 'Allotment date' }}</label>
                        <input id="ownership-date" name="{{ $kind === 'shares' ? 'allocated_on' : 'allotted_on' }}" type="date" required @readonly($kind === 'allotments') max="{{ now('Asia/Dhaka')->toDateString() }}" class="admin-form-input">
                    </div>
                    @if($kind === 'shares')
                        <section class="space-y-4 border-t border-slate-200 pt-4">
                            <h3 class="font-bold">Registration information</h3>
                            <p class="text-xs text-slate-600">Leave these fields empty until registration. Complete all three together when registered.</p>
                            <div class="grid gap-1.5"><label for="ownership-deed" class="text-sm font-semibold">Deed number</label><input id="ownership-deed" name="deed_number" maxlength="100" class="admin-form-input"></div>
                            <div class="grid gap-1.5"><label for="ownership-registered" class="text-sm font-semibold">Registration date</label><input id="ownership-registered" name="registered_on" type="date" max="{{ now('Asia/Dhaka')->toDateString() }}" class="admin-form-input"></div>
                            <div class="grid gap-1.5"><label for="ownership-office" class="text-sm font-semibold">Registration office</label><input id="ownership-office" name="registration_office" maxlength="180" class="admin-form-input"></div>
                        </section>
                    @endif
                    <div class="grid gap-1.5"><label for="ownership-notes" class="text-sm font-semibold">Notes</label><textarea id="ownership-notes" name="notes" rows="3" maxlength="2000" class="admin-form-input"></textarea></div>
                </fieldset>
            </form>
            <x-slot:footer>
                <x-secondary-button data-dialog-close>Cancel</x-secondary-button>
                <x-primary-button form="ownership-form" disabled data-ownership-submit>Save</x-primary-button>
            </x-slot:footer>
        </x-admin.drawer>
    </div>
</x-admin.layout>
