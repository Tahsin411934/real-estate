<x-action-btn>
    <a href="{{ route('admin.bookings.show', $booking->id) }}" class="row-action-btn text-[#102b50] hover:bg-slate-100" aria-label="View booking {{ $booking->booking_number }}" title="View booking">
        <i class="fa-solid fa-eye" aria-hidden="true"></i>
    </a>
    @if ($canCancel)
        <button type="button" data-booking-cancel="{{ route('admin.bookings.cancel', $booking->id) }}" data-booking-reference="{{ $booking->booking_number }}"
                aria-haspopup="dialog" aria-controls="booking-cancel-drawer" class="row-action-btn text-red-700 hover:bg-red-50"
                aria-label="Cancel booking {{ $booking->booking_number }}" title="Cancel booking">
            <i class="fa-solid fa-ban" aria-hidden="true"></i>
        </button>
    @endif
</x-action-btn>
