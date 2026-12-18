import $ from 'jquery';
import select2 from 'select2/dist/js/select2.full.js';

export function initializeLedgerFilters(form) {
    if (!$.fn.select2) select2(window, $);
    const member = form.find('[name="member"]');
    const agreement = form.find('[name="agreement"]');
    const project = form.find('[name="project"]');
    const error = form.find('[data-ledger-filter-error]');
    let request;
    let sequence = 0;
    member.select2({
        width: '100%', placeholder: 'Search name or member code',
        ajax: { url: form[0].dataset.membersUrl, dataType: 'json', delay: 250,
            data: params => ({ search: params.term ?? '' }), processResults: result => result },
    });
    member.next('.select2').find('[role="combobox"]').attr('aria-labelledby', 'ledger-member-label');
    member.add(project).on('change', function reloadAgreements() {
        const current = ++sequence;
        request?.abort();
        agreement.empty().append(new Option('All agreements', ''));
        error.empty().prop('hidden', true);
        if (!member.val()) return;
        agreement.prop('disabled', true);
        form.find('[data-ledger-apply]').prop('disabled', true);
        request = $.ajax({
            url: form[0].dataset.agreementsUrl, dataType: 'json', timeout: 30000,
            data: { member: member.val(), project: project.val() },
        }).done(function populate(result) {
            if (current !== sequence) return;
            result.agreements.forEach(row => agreement.append(new Option(row.sale_number, row.id)));
        }).fail(function failed(_, status) {
            if (status !== 'abort' && current === sequence) error.text('Unable to load agreements. Choose the member again to retry.').prop('hidden', false);
        }).always(function ready() {
            if (current === sequence) {
                agreement.prop('disabled', false);
                form.find('[data-ledger-apply]').prop('disabled', false);
            }
        });
    });
}
