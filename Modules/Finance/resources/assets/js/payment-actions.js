import $ from 'jquery';

export function initializePaymentActions() {
    const form = $('[data-payment-form]');
    if (form.length) {
        import('./payment-form').then(({ initializePaymentForm }) => initializePaymentForm(form))
            .catch(() => form.find('[data-payment-error]').text('Unable to load payment controls. Refresh the page.').prop('hidden', false));
    }
    $('[data-print-receipt]').on('click', function printReceipt() { window.print(); });
    const root = $('[data-payment-actions]');
    const drawer = root.find('#payment-reverse-drawer')[0];
    if (!drawer) return;
    const reverseForm = root.find('#payment-reverse-form');
    let url = '';
    let opener;
    let saving = false;
    root.on('click', '[data-payment-reverse]', function openReverse() {
        opener = this;
        url = this.dataset.paymentReverse;
        reverseForm[0].reset();
        root.find('[data-payment-reverse-error]').empty().prop('hidden', true);
        root.find('[data-payment-reverse-reference]').text(this.dataset.paymentReference);
        drawer.showModal();
    });
    reverseForm.on('submit', function reverse(event) {
        event.preventDefault();
        if (saving) return;
        saving = true;
        const fields = Object.fromEntries(new FormData(reverseForm[0]));
        $(drawer).attr('aria-busy', 'true').find('button, textarea').prop('disabled', true);
        $.ajax({
            url, method: 'POST', data: fields, dataType: 'json',
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'), Accept: 'application/json' },
        }).done(function reversed(result) {
            if (root.is('[data-payment-refresh]')) { window.location.reload(); return; }
            drawer.close();
            root.find('[data-payment-notice]').text(result.message).prop('hidden', false);
            import('../../../../../resources/js/admin/data-table').then(({ reloadAdminTable }) => reloadAdminTable('payments-table'));
        }).fail(function failed(response) {
            const result = response.responseJSON;
            root.find('[data-payment-reverse-error]').text(Object.values(result?.errors ?? {}).flat().join(' ') || result?.message || 'Unable to reverse payment. Try again.').prop('hidden', false);
        }).always(function finished() {
            saving = false;
            $(drawer).attr('aria-busy', 'false').find('button, textarea').prop('disabled', false);
        });
    });
    $(drawer).on('close', function closed() { opener?.focus(); });
}
