<x-admin.drawer id="payment-reverse-drawer">
    <x-slot:heading>Reverse Payment</x-slot:heading>
    <p data-payment-reverse-reference class="mb-3 text-sm font-semibold"></p>
    <p class="mb-4 text-sm text-slate-600">Reversal restores installment balances and marks the receipt Void. Record any money returned separately.</p>
    <p hidden data-payment-reverse-error role="alert" class="mb-4 rounded-lg bg-red-50 p-3 text-sm text-red-800"></p>
    <form id="payment-reverse-form">
        <label for="payment-reverse-reason" class="mb-2 block text-sm font-semibold">Reason</label>
        <textarea id="payment-reverse-reason" name="reason" required maxlength="255" rows="4" class="project-form-input"></textarea>
    </form>
    <x-slot:footer>
        <x-secondary-button data-dialog-close>Cancel</x-secondary-button>
        <button type="submit" form="payment-reverse-form" class="min-h-11 rounded-lg bg-red-700 px-5 py-2 text-sm font-semibold text-white disabled:opacity-50">Confirm Reversal</button>
    </x-slot:footer>
</x-admin.drawer>
