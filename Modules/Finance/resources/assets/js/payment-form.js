import $ from 'jquery';
import select2 from 'select2/dist/js/select2.full.js';
import { cents, money } from '../../../../../resources/js/money';

export function initializePaymentForm(form) {
    if (!$.fn.select2) select2(window, $);
    const sale = form.find('[name="sale_id"]');
    const amount = form.find('[name="amount"]');
    const submit = form.find('[data-payment-submit]');
    const error = form.find('[data-payment-error]');
    const body = form.find('[data-payment-preview]');
    const summary = form.find('[data-payment-summary]');
    let data;
    let request;
    let sequence = 0;
    let loading = false;
    let saving = false;

    sale.select2({
        width: '100%', placeholder: 'Search agreement, member or property code',
        ajax: { url: form[0].dataset.agreementsUrl, dataType: 'json', delay: 250,
            data: params => ({ search: params.term ?? '' }), processResults: result => result },
    });
    sale.next('.select2').find('[role="combobox"]').attr('aria-labelledby', 'payment-agreement-label');

    function failed(response) {
        const result = response.responseJSON;
        error.text(Object.values(result?.errors ?? {}).flat().join(' ') || result?.message || 'Unable to record payment. Try again.').prop('hidden', false);
    }

    function preview() {
        body.empty();
        const entered = cents(amount.val());
        let remaining = entered ?? 0n;
        if (data) {
            for (const row of data.installments) {
                const due = cents(row.remaining_amount);
                const allocation = remaining < due ? remaining : due;
                remaining -= allocation;
                const tr = $('<tr>');
                for (const value of [row.installment_number, row.due_date, money(due), money(allocation)]) {
                    tr.append($('<td>').addClass('p-4 whitespace-nowrap').text(value));
                }
                body.append(tr);
            }
        }
        const valid = data?.can_pay && entered !== null && entered > 0n && remaining === 0n;
        submit.prop('disabled', loading || saving || !valid);
    }

    function load() {
        const current = ++sequence;
        request?.abort();
        data = null;
        loading = true;
        preview();
        error.empty().prop('hidden', true);
        if (!sale.val()) {
            loading = false;
            summary.text('Choose an agreement to view its installment balance.');
            return;
        }
        summary.text('Loading installment balance…');
        request = $.ajax({ url: form[0].dataset.summaryBase + '/' + sale.val(), dataType: 'json', timeout: 30000 })
            .done(function loaded(result) {
                if (current !== sequence) return;
                data = result;
                summary.text(result.sale.member_name + ' · ' + result.sale.project_name + ' · ' + result.sale.property_code
                    + ' · Outstanding ' + money(cents(result.outstanding))
                    + (!result.schedule_complete ? ' · Create a complete installment schedule before recording payment.' : !result.can_pay ? ' · Fully paid.' : ''));
                form.find('[name="received_on"]').attr('min', result.agreement_date);
            }).fail(function loadFailed(response, status) { if (status !== 'abort' && current === sequence) failed(response); })
            .always(function ready() { if (current === sequence) { loading = false; preview(); } });
    }

    sale.on('change', load);
    amount.on('input', preview);
    form.on('click', '[data-payment-leave]', function leave(event) { if (saving) event.preventDefault(); });
    form.on('submit', function save(event) {
        event.preventDefault();
        if (saving || loading || submit.prop('disabled')) return;
        const fields = Object.fromEntries(new FormData(form[0]));
        const receiptTab = window.open('about:blank', '_blank');
        if (receiptTab) {
            receiptTab.opener = null;
            receiptTab.document.title = 'Preparing receipt';
            receiptTab.document.body.textContent = 'Recording payment and preparing receipt…';
        }
        saving = true;
        error.empty().prop('hidden', true);
        sale.prop('disabled', true);
        form.find('fieldset').prop('disabled', true);
        submit.prop('disabled', true).text('Recording…');
        $.ajax({
            url: form.attr('action'), method: 'POST', data: JSON.stringify(fields), contentType: 'application/json', dataType: 'json',
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'), Accept: 'application/json' },
        }).done(function recorded(result) {
            if (receiptTab && !receiptTab.closed) receiptTab.location.replace(result.redirect);
            window.location.assign(result.payment_url);
        }).fail(function paymentFailed(response) {
            receiptTab?.close();
            failed(response);
        }).always(function finished() {
            saving = false;
            sale.prop('disabled', false);
            form.find('fieldset').prop('disabled', false);
            submit.text('Record Payment & Create Receipt');
            preview();
        });
    });
    if (sale.val()) load();
}
