import $ from 'jquery';

export function initializeAgreementForm() {
    const form = $('[data-agreement-form]');
    if (!form.length) return;
    const price = form.find('[name="sale_price"]');
    const submit = form.find('[data-agreement-submit]');
    const error = form.find('[data-agreement-error]');
    let saving = false;

    price.on('input', function showTotal() {
        form.find('[data-agreement-total]').text('৳' + Number(this.value || 0).toLocaleString('en-BD', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
    });
    form.on('click', '[data-agreement-cancel]', function cancel(event) { if (saving) event.preventDefault(); });
    form.on('submit', function save(event) {
        event.preventDefault();
        if (saving) return;
        const fields = Object.fromEntries(new FormData(form[0]));
        saving = true;
        error.empty().prop('hidden', true);
        form.attr('aria-busy', 'true').find('fieldset').prop('disabled', true);
        submit.prop('disabled', true).text('Confirming…');
        $.ajax({
            url: form.attr('action'), method: 'POST', data: JSON.stringify(fields), contentType: 'application/json', dataType: 'json',
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'), Accept: 'application/json' },
        }).done(result => window.location.assign(result.redirect)).fail(function failed(response) {
            const result = response.responseJSON;
            error.text(Object.values(result?.errors ?? {}).flat().join(' ') || result?.message || 'Unable to create agreement. Try again.').prop('hidden', false);
            saving = false;
            form.attr('aria-busy', 'false').find('fieldset').prop('disabled', false);
            submit.prop('disabled', false).text('Confirm Agreement');
        });
    });
}
