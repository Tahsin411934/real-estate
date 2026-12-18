import $ from 'jquery';

export function initializeBookingEditor() {
    const root = $('[data-booking-editor]');
    if (!root.length) return;
    if (root.find('[data-booking-create]').length) {
        import('./booking-map').then(({ initializeBookingMap }) => initializeBookingMap(root))
            .catch(() => root.find('[data-booking-error]').text('Unable to load booking controls. Refresh the page.').prop('hidden', false));
    }
    const cancel = root.find('#booking-cancel-drawer')[0];
    const cancelForm = root.find('#booking-cancel-form');
    let cancelUrl = '';
    let opener;
    let saving = false;

    function refresh(text) {
        if (root.is('[data-booking-refresh]')) {
            window.location.reload();
            return;
        }
        root.find('[data-booking-notice]').text(text).prop('hidden', false);
        import('../../../../../resources/js/admin/data-table').then(({ reloadAdminTable }) => reloadAdminTable('bookings-table'))
            .catch(() => root.find('[data-booking-notice]').append(' Refresh the page to update the list.'));
    }

    root.on('click', '[data-booking-cancel]', function openCancel() {
        opener = this;
        cancelUrl = this.dataset.bookingCancel;
        cancelForm[0].reset();
        root.find('[data-booking-cancel-error]').empty().prop('hidden', true);
        root.find('[data-booking-cancel-reference]').text(this.dataset.bookingReference);
        cancel.showModal();
        cancelForm.find('[name="reason"]').trigger('focus');
    });
    cancelForm.on('submit', function cancelBooking(event) {
        event.preventDefault();
        if (saving || !cancelUrl) return;
        saving = true;
        const data = Object.fromEntries(new FormData(cancelForm[0]));
        $(cancel).attr('aria-busy', 'true').find('button, textarea').prop('disabled', true);
        $.ajax({
            url: cancelUrl, method: 'POST', data, dataType: 'json',
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'), Accept: 'application/json' },
        }).done(function cancelled(result) {
            cancel.close();
            refresh(result.message);
        }).fail(function failed(response) {
            const result = response.responseJSON;
            root.find('[data-booking-cancel-error]').text(Object.values(result?.errors ?? {}).flat().join(' ') || result?.message || 'Unable to cancel. Try again.').prop('hidden', false);
        }).always(function finished() {
            saving = false;
            $(cancel).attr('aria-busy', 'false').find('button, textarea').prop('disabled', false);
        });
    });
    $(cancel).on('close', function closed() { opener?.focus(); });
    root.find('[data-booking-filter]').on('change', function filter() {
        const url = new URL(this.dataset.source, window.location.origin);
        if (this.value) url.searchParams.set('status', this.value);
        root.find('#bookings-table')[0].dataset.source = url.href;
        import('../../../../../resources/js/admin/data-table').then(({ reloadAdminTable }) => reloadAdminTable('bookings-table'));
    });
}
