<x-action-btn>
    @if ($entry->entry_type === 'agreement' && $viewSale)
        <a href="{{ route('admin.agreements.show', $entry->sale_id) }}" class="row-action-btn" aria-label="View agreement" title="View agreement"><i class="fa-solid fa-file-contract" aria-hidden="true"></i></a>
    @elseif ($entry->payment_id && $viewPayment)
        <a href="{{ route('admin.payments.show', $entry->payment_id) }}" class="row-action-btn" aria-label="View payment" title="View payment"><i class="fa-solid fa-eye" aria-hidden="true"></i></a>
        @if ($entry->receipt_id)<a href="{{ route('admin.payments.receipt', $entry->receipt_id) }}" target="_blank" rel="noopener" class="row-action-btn" aria-label="Open receipt in a new tab" title="Receipt"><i class="fa-solid fa-receipt" aria-hidden="true"></i></a>@endif
    @endif
</x-action-btn>
