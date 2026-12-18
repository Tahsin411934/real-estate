import $ from 'jquery';
import { cents, money } from '../../../../../resources/js/money';

export function initializeInstallmentEditor() {
    const root = $('[data-installment-editor]');
    if (!root.length) return;
    const editable = root[0].dataset.editable === '1';
    const generator = root.find('[data-installment-generator]');
    const form = root.find('[data-installment-save]');
    const body = root.find('[data-installment-rows]');
    const submit = root.find('[data-installment-submit]');
    const error = root.find('[data-installment-error]');
    const total = cents(root[0].dataset.price);
    let busy = false;

    function summary() {
        let scheduled = 0n;
        let valid = body.children().length > 0;
        body.find('[data-installment-amount]').each(function sum() {
            const amount = cents(this.value);
            if (amount === null || amount <= 0n) valid = false;
            scheduled += amount ?? 0n;
            const row = $(this).closest('tr');
            const paid = cents(row.attr('data-paid')) ?? 0n;
            const date = row.find('[data-installment-date]').val();
            row.find('[data-installment-status]').text(
                amount !== null && paid >= amount ? 'Paid' : date < root[0].dataset.today ? 'Overdue' : paid > 0n ? 'Partial' : 'Pending',
            );
        });
        root.find('[data-schedule-total]').text(money(total));
        root.find('[data-schedule-scheduled]').text(money(scheduled));
        root.find('[data-schedule-difference]').text(money(total - scheduled));
        submit.prop('disabled', busy || !editable || !valid || total !== scheduled);
    }

    function render(rows) {
        body.empty();
        rows.forEach((row, index) => {
            const tr = $('<tr>').attr('data-paid', row.paid_amount ?? '0');
            const date = $('<input>', { type: 'date', value: row.due_date, required: true, 'aria-label': 'Installment ' + (index + 1) + ' due date' })
                .attr('data-installment-date', '').addClass('admin-form-input min-w-40').prop('disabled', !editable);
            const amount = $('<input>', { type: 'number', value: row.amount, min: '0.01', step: '0.01', required: true, 'aria-label': 'Installment ' + (index + 1) + ' amount' })
                .attr('data-installment-amount', '').addClass('admin-form-input min-w-36').prop('disabled', !editable);
            const paid = cents(String(row.paid_amount ?? '0'));
            const rowAmount = cents(String(row.amount));
            const status = paid >= rowAmount ? 'Paid' : row.due_date < root[0].dataset.today ? 'Overdue' : paid > 0n ? 'Partial' : 'Pending';
            tr.append($('<td>').addClass('px-4 py-3').text(index + 1),
                $('<td>').addClass('px-4 py-3').append(date), $('<td>').addClass('px-4 py-3').append(amount),
                $('<td>').addClass('px-4 py-3 whitespace-nowrap').text(money(paid)), $('<td>').attr('data-installment-status', '').addClass('px-4 py-3').text(status));
            body.append(tr);
        });
        root.find('[data-installment-empty]').prop('hidden', rows.length > 0);
        summary();
    }

    function failed(response) {
        const result = response.responseJSON;
        error.text(Object.values(result?.errors ?? {}).flat().join(' ') || result?.message || 'Unable to save schedule. Try again.').prop('hidden', false).trigger('focus');
    }

    function setBusy(active) {
        busy = active;
        generator.add(form).find('fieldset').prop('disabled', active);
        root.find('[data-installment-generate]').prop('disabled', active);
        summary();
    }

    function request(url, data, done) {
        error.empty().prop('hidden', true);
        setBusy(true);
        $.ajax({
            url, method: 'POST', data: JSON.stringify(data), contentType: 'application/json', dataType: 'json',
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'), Accept: 'application/json' },
        }).done(done).fail(failed).always(() => setBusy(false));
    }

    generator.on('submit', function generate(event) {
        event.preventDefault();
        if (busy) return;
        request(root[0].dataset.previewUrl, Object.fromEntries(new FormData(generator[0])), result => render(result.installments));
    });
    form.on('submit', function save(event) {
        event.preventDefault();
        if (busy || !editable || submit.prop('disabled')) return;
        const installments = body.children().map(function read() {
            return { due_date: $(this).find('[data-installment-date]').val(), amount: $(this).find('[data-installment-amount]').val() };
        }).get();
        request(root[0].dataset.saveUrl, { version: root[0].dataset.version, installments }, result => window.location.assign(result.redirect));
    });
    root.on('click', '[data-installment-leave]', function leave(event) { if (busy) event.preventDefault(); });
    body.on('input change', '[data-installment-amount], [data-installment-date]', summary);
    render(JSON.parse(root.find('[data-installment-initial]').text()));
}
