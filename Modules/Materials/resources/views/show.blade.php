<x-admin.layout :title="$header->requisition_number">
    @include('materials::partials.feedback')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div><p class="text-sm text-slate-500">{{ $header->project_name }}</p><h2 class="mt-1 text-xl font-bold text-[#102b50]">{{ $header->requisition_number }}</h2></div>
        <div class="flex items-center gap-3"><span class="rounded-full bg-blue-50 px-3 py-1.5 text-xs font-bold uppercase tracking-wide text-[#102b50]">{{ str_replace('_', ' ', $header->status) }}</span><a class="row-action-btn" href="{{ route('admin.materials.index', 'requisitions') }}">All requisitions</a></div>
    </div>
    <section class="mb-5 rounded-xl border border-slate-200 bg-white p-5 sm:p-6">
        <dl class="grid gap-5 text-sm sm:grid-cols-2 lg:grid-cols-4">
            @foreach (['Requested by'=>$header->requester_name, 'Needed on'=>$header->needed_on, 'Submitted'=>$header->submitted_at, 'Decided by'=>$header->decider_name] as $label=>$value)<div><dt class="text-slate-500">{{ $label }}</dt><dd class="mt-1 font-semibold text-slate-800">{{ $value ?: '—' }}</dd></div>@endforeach
        </dl>
        @if ($header->notes)<p class="mt-5 border-t border-slate-100 pt-4 text-sm leading-6 text-slate-600"><span class="font-semibold">Purpose</span> · {{ $header->notes }}</p>@endif
        @if ($header->decided_at)<p class="mt-4 text-sm text-slate-600">Decision recorded {{ $header->decided_at }}{{ $header->decision_note ? ' · '.$header->decision_note : '' }}</p>@endif
        @if ($header->status === 'draft' && $can('request'))
            <form method="post" class="mt-5" action="{{ route('admin.materials.requisitions.transition', [$header->id, 'submit']) }}">@csrf<x-primary-button>Submit for approval</x-primary-button></form>
        @endif
        @if ($header->status === 'submitted' && $can('approve'))
            <form method="post" class="mt-5 flex flex-wrap items-end gap-3" action="{{ route('admin.materials.requisitions.transition', [$header->id, 'approve']) }}">@csrf
                <label class="min-w-60 flex-1 text-sm font-medium text-slate-700">Decision note <input class="admin-form-input mt-2" name="decision_note" maxlength="255" placeholder="Required when rejecting"></label>
                <x-primary-button>Approve requisition</x-primary-button>
                <x-secondary-button type="submit" :formaction="route('admin.materials.requisitions.transition', [$header->id, 'reject'])">Reject</x-secondary-button>
            </form>
        @endif
    </section>
    <section class="mb-5 overflow-hidden rounded-xl border border-slate-200 bg-white">
        <h2 class="border-b border-slate-200 bg-slate-50 px-5 py-4 font-bold text-[#102b50]">Requested materials</h2>
        <div class="overflow-x-auto"><table class="w-full text-left text-sm"><thead class="border-b border-slate-100 text-xs text-slate-500"><tr>@foreach (['Material','Unit','Requested','Issued','Remaining','On hand'] as $label)<th class="whitespace-nowrap px-5 py-3">{{ $label }}</th>@endforeach</tr></thead><tbody class="divide-y divide-slate-100">
            @foreach ($items as $item)<tr><td class="px-5 py-4 font-semibold text-slate-800">{{ $item->name }}<span class="mt-1 block text-xs font-normal text-slate-400">{{ $item->code }}</span></td><td class="px-5 py-4">{{ $item->unit_code }}</td><td class="px-5 py-4">{{ $item->requested_qty }}</td><td class="px-5 py-4">{{ $item->issued_qty }}</td><td class="px-5 py-4">{{ \Modules\Materials\Services\MaterialInventory::decimal(\Modules\Materials\Services\MaterialInventory::units($item->requested_qty) - \Modules\Materials\Services\MaterialInventory::units($item->issued_qty)) }}</td><td class="px-5 py-4">{{ $item->on_hand_qty ?? '0.000' }}</td></tr>@endforeach
        </tbody></table></div>
    </section>
    @if (in_array($header->status, ['approved','partially_issued']) && $can('issue'))
        <details class="mb-5 rounded-xl border border-slate-200 bg-white p-5"><summary class="cursor-pointer font-bold text-[#102b50]">Issue material from this requisition</summary>
            <form method="post" action="{{ route('admin.materials.issues.store') }}" class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">@csrf
                <label class="text-sm font-medium text-slate-700">Material<select class="admin-form-input mt-2" name="requisition_item_id" required>@foreach ($items as $item)@if (\Modules\Materials\Services\MaterialInventory::units($item->requested_qty) > \Modules\Materials\Services\MaterialInventory::units($item->issued_qty))<option value="{{ $item->id }}">{{ $item->name }} ({{ $item->unit_code }})</option>@endif @endforeach</select></label>
                @include('materials::partials.movement-fields', ['reference'=>'ISS-'.strtoupper(Str::random(12))])
                <div><x-primary-button>Record issue</x-primary-button></div>
            </form>
        </details>
    @endif
    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white">
        <h2 class="border-b border-slate-200 bg-slate-50 px-5 py-4 font-bold text-[#102b50]">Issue history</h2>
        <div class="overflow-x-auto"><table class="w-full text-left text-sm"><thead class="border-b border-slate-100 text-xs text-slate-500"><tr>@foreach (['Reference','Material','Quantity','Recorded by','Date','Note'] as $label)<th class="whitespace-nowrap px-5 py-3">{{ $label }}</th>@endforeach</tr></thead><tbody class="divide-y divide-slate-100">
            @forelse ($movements as $movement)<tr><td class="px-5 py-4">{{ $movement->movement_number }}</td><td class="px-5 py-4">{{ $movement->name }}</td><td class="px-5 py-4">{{ $movement->quantity }} {{ $movement->unit_code }}</td><td class="px-5 py-4">{{ $movement->recorded_by }}</td><td class="whitespace-nowrap px-5 py-4">{{ $movement->recorded_at }}</td><td class="px-5 py-4">{{ $movement->note }}</td></tr>@empty<tr><td colspan="6" class="px-5 py-8 text-center text-slate-500">No materials have been issued yet.</td></tr>@endforelse
        </tbody></table></div>
    </section>
</x-admin.layout>
