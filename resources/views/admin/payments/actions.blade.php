<x-action-btn>
    <a href="{{ route('admin.payments.show', $payment->id) }}" class="row-action-btn text-[#102b50] hover:bg-slate-100" aria-label="View payment {{ $payment->payment_number }}" title="View payment"><i class="fa-solid fa-eye" aria-hidden="true"></i></a>
    @if ($payment->receipt_id)
        <a href="{{ route('admin.payments.receipt', $payment->receipt_id) }}" target="_blank" rel="noopener" class="row-action-btn text-[#102b50] hover:bg-slate-100" aria-label="Receipt {{ $payment->receipt_number }} (new tab)" title="Receipt (new tab)"><i class="fa-solid fa-receipt" aria-hidden="true"></i></a>
    @endif
    @if ($canReverse)
        <button type="button" data-payment-reverse="{{ route('admin.payments.reverse', $payment->id) }}" data-payment-reference="{{ $payment->payment_number }}"
            aria-haspopup="dialog" aria-controls="payment-reverse-drawer" class="row-action-btn text-red-700 hover:bg-red-50" title="Reverse payment" aria-label="Reverse payment {{ $payment->payment_number }}"><i class="fa-solid fa-rotate-left" aria-hidden="true"></i></button>
    @endif
</x-action-btn>
