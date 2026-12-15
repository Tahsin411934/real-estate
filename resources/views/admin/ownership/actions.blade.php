<x-action-btn>
    @if($canManage && ($kind === 'shares' || $sale->record_id))
        <button type="button" data-ownership-edit="{{ route('admin.ownership.edit', [$kind, $sale->id]) }}"
                aria-haspopup="dialog" aria-controls="ownership-drawer"
                aria-label="{{ $sale->record_id ? 'Edit record' : ($kind === 'shares' ? 'Allocate shares' : 'Allot flat') }}"
                title="{{ $sale->record_id ? 'Edit record' : ($kind === 'shares' ? 'Allocate shares' : 'Allot flat') }}"
                class="row-action-btn text-[#102b50] hover:bg-slate-100">
            <i class="fa-solid {{ $sale->record_id ? 'fa-pen-to-square' : 'fa-plus' }}" aria-hidden="true"></i>
        </button>
    @endif
</x-action-btn>
