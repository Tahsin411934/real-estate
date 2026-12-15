<x-admin.drawer id="booking-cancel-drawer">
    <x-slot:heading>Cancel Booking</x-slot:heading>
    <p data-booking-cancel-reference class="mb-3 text-sm font-semibold text-slate-600"></p>
    <p hidden data-booking-cancel-error role="alert" class="mb-4 rounded-lg bg-red-50 p-3 text-sm text-red-800"></p>
    <p class="mb-4 text-sm text-slate-600">Cancelling releases the reserved property for another booking.</p>
    <form id="booking-cancel-form">
        <label for="booking-cancel-reason" class="mb-2 block text-sm font-semibold">Cancellation reason</label>
        <textarea id="booking-cancel-reason" name="reason" required maxlength="255" rows="4" class="project-form-input"></textarea>
    </form>
    <x-slot:footer>
        <x-secondary-button data-dialog-close>Keep Booking</x-secondary-button>
        <button type="submit" form="booking-cancel-form" data-booking-cancel-submit class="min-h-11 rounded-lg bg-red-700 px-5 py-2 text-sm font-semibold text-white hover:bg-red-800 disabled:opacity-50">Confirm Cancellation</button>
    </x-slot:footer>
</x-admin.drawer>
