<x-admin.layout title="Member Ledger">
    <form method="GET" action="{{ route('admin.ledger.index') }}" data-ledger-filters
          data-members-url="{{ route('admin.ledger.members') }}" data-agreements-url="{{ route('admin.ledger.agreements') }}"
          class="mb-6 rounded-xl border border-slate-200 bg-white p-5">
        <div class="grid min-w-0 gap-4 sm:grid-cols-2 2xl:grid-cols-6">
            <div class="booking-select grid min-w-0 content-start gap-1.5 sm:col-span-2">
                <label id="ledger-member-label" for="ledger-member" class="text-sm font-semibold">Member</label>
                <select id="ledger-member" name="member" required class="project-form-input">
                    <option value="">Search name or member code</option>
                    @if ($member)<option value="{{ $member->id }}" selected>{{ $member->full_name }} · {{ $member->member_code }}</option>@endif
                </select>
            </div>
            <div class="grid min-w-0 content-start gap-1.5">
                <label for="ledger-project" class="text-sm font-semibold">Project</label>
                <select id="ledger-project" name="project" class="project-form-input">
                    <option value="">All projects</option>
                    @foreach ($projects as $project)<option value="{{ $project->id }}" @selected(($filters['project'] ?? '') == $project->id)>{{ $project->name }}</option>@endforeach
                </select>
            </div>
            <div class="grid min-w-0 content-start gap-1.5">
                <label for="ledger-agreement" class="text-sm font-semibold">Agreement</label>
                <select id="ledger-agreement" name="agreement" class="project-form-input">
                    <option value="">All agreements</option>
                    @foreach ($agreements as $agreement)<option value="{{ $agreement->id }}" @selected(($filters['agreement'] ?? '') == $agreement->id)>{{ $agreement->sale_number }}</option>@endforeach
                </select>
            </div>
            @foreach (['from' => 'From', 'to' => 'To'] as $key => $label)
                <div class="grid min-w-0 content-start gap-1.5">
                    <label for="ledger-{{ $key }}" class="text-sm font-semibold">{{ $label }}</label>
                    <input id="ledger-{{ $key }}" name="{{ $key }}" type="date" value="{{ $filters[$key] ?? '' }}" class="project-form-input">
                    @error($key)<p class="text-sm text-red-700">{{ $message }}</p>@enderror
                </div>
            @endforeach
        </div>
        <p hidden data-ledger-filter-error role="alert" class="mt-3 text-sm text-red-700"></p>
        <div class="mt-4 flex justify-end gap-3">
            <a href="{{ route('admin.ledger.index') }}" class="inline-flex items-center px-4 text-sm font-semibold">Reset</a>
            <x-primary-button data-ledger-apply>View Ledger</x-primary-button>
        </div>
    </form>
    @if ($member)
        <header class="mb-5">
            <h2 class="text-xl font-bold">{{ $member->full_name }} · {{ $member->member_code }}</h2>
            <p class="mt-2 text-sm text-slate-600">Balances cover recorded sale agreements, payments and payment reversals.</p>
        </header>
        <dl class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
            @foreach (['opening' => 'Opening balance', 'agreements' => 'Agreements in range', 'payments' => 'Payments in range', 'reversals' => 'Reversals in range', 'closing' => 'Closing balance'] as $key => $label)
                <div class="rounded-xl border border-slate-200 bg-white p-4"><dt class="text-sm text-slate-600">{{ $label }}</dt><dd class="mt-2 text-xl font-bold text-[#102b50]">৳{{ number_format($summary->$key, 2) }}</dd></div>
            @endforeach
        </dl>
        <x-admin.data-table id="member-ledger-table" title="Ledger transactions" :source="route('admin.ledger.data', $filters)" :order="[]"
            :columns="[
                ['label' => 'Date', 'data' => 'entry_date', 'orderable' => false],
                ['label' => 'Type', 'data' => 'entry_type', 'orderable' => false],
                ['label' => 'Reference', 'data' => 'reference_number', 'orderable' => false],
                ['label' => 'Agreement', 'data' => 'sale_number', 'orderable' => false],
                ['label' => 'Project', 'data' => 'project_name', 'orderable' => false],
                ['label' => 'Property', 'data' => 'property_code', 'orderable' => false],
                ['label' => 'Debit (BDT)', 'data' => 'debit', 'orderable' => false, 'searchable' => false],
                ['label' => 'Credit (BDT)', 'data' => 'credit', 'orderable' => false, 'searchable' => false],
                ['label' => 'Balance (BDT)', 'data' => 'running_balance', 'orderable' => false, 'searchable' => false],
                ['label' => 'Actions', 'data' => 'actions', 'orderable' => false, 'searchable' => false, 'className' => 'no-export whitespace-nowrap'],
            ]">
            <x-slot:actions>
                @if ($canExport)
                    <div class="flex flex-wrap gap-3">
                        <a href="{{ route('admin.ledger.export', $filters) }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 text-sm font-semibold"><i class="fa-solid fa-file-csv" aria-hidden="true"></i>Export Full CSV</a>
                        <a href="{{ route('admin.ledger.print', $filters) }}" target="_blank" rel="noopener" class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 text-sm font-semibold"><i class="fa-solid fa-print" aria-hidden="true"></i>Print Full Ledger</a>
                    </div>
                @endif
            </x-slot:actions>
        </x-admin.data-table>
    @else
        <p class="rounded-xl border border-slate-200 bg-white p-6 text-sm text-slate-600">Choose a member to view their agreement ledger.</p>
    @endif
</x-admin.layout>
