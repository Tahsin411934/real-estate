import $ from 'jquery';

export function initializeOwnershipEditor() {
    const root = $('[data-ownership-editor]');
    if (!root.length) return;
    const drawer = root.find('#ownership-drawer');
    const form = root.find('#ownership-form');
    const error = root.find('[data-ownership-error]');
    const loading = root.find('[data-ownership-loading]');
    const submit = root.find('[data-ownership-submit]');
    let request;
    let sequence = 0;
    let saving = false;
    let version = '';
    let updateUrl = '';
    let opener;
    const headers = { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'), Accept: 'application/json' };

    function showError(response) {
        error.text(Object.values(response?.responseJSON?.errors ?? {}).flat().join(' ')
            || response?.responseJSON?.message || 'Unable to save. Please try again.').prop('hidden', false).trigger('focus');
    }

    function open(url, button) {
        if (saving) return;
        const current = ++sequence;
        request?.abort();
        opener = button;
        form[0].reset();
        form.prop('hidden', true);
        submit.prop('disabled', true);
        error.empty().prop('hidden', true);
        loading.prop('hidden', false);
        if (!drawer[0].open) drawer[0].showModal();
        request = $.ajax({ url, dataType: 'json', timeout: 30000 }).done(function loaded(result) {
            if (current !== sequence || !drawer[0].open) return;
            version = result.version;
            updateUrl = result.update_url;
            const record = result.record;
            const fields = record ?? {
                quantity: result.sale.land_share_quantity ?? '',
                allocated_on: root[0].dataset.today, allotted_on: root[0].dataset.today,
            };
            form.find('[name]').each(function fill() { $(this).val(fields[this.name] ?? ''); });
            const summary = form.find('[data-ownership-summary]').empty();
            for (const [label, value] of Object.entries({
                Agreement: result.sale.sale_number,
                Member: result.sale.member_name + ' · ' + result.sale.member_code,
                Project: result.sale.project_name, Property: result.sale.property_code,
            })) summary.append($('<dt>').addClass('font-semibold text-slate-600').text(label), $('<dd>').addClass('break-words').text(value));
            root.find('[data-ownership-heading]').text((record ? 'Edit ' : 'Add ') + (root[0].dataset.kind === 'shares' ? 'Land Share Allocation' : 'Unit Allotment'));
            form.prop('hidden', false);
            submit.prop('disabled', false);
        }).fail(function failed(response, status) {
            if (current === sequence && status !== 'abort') showError(response);
        }).always(function ready() {
            if (current === sequence) loading.prop('hidden', true);
        });
    }

    root.on('click', '[data-action-edit][aria-controls="ownership-drawer"]', function edit() { open(this.dataset.actionEdit, this); });
    drawer.on('close', function closed() {
        ++sequence;
        request?.abort();
        opener?.focus();
    });
    form.on('submit', function save(event) {
        event.preventDefault();
        if (saving || !updateUrl || !form[0].reportValidity()) return;
        const data = form.serializeArray();
        data.push({ name: 'version', value: version });
        saving = true;
        error.empty().prop('hidden', true);
        drawer.attr('aria-busy', 'true').find('[data-dialog-close]').prop('disabled', true);
        form.find('fieldset').prop('disabled', true);
        submit.prop('disabled', true).text('Saving…');
        $.ajax({ url: updateUrl, method: 'POST', data: $.param(data), headers, dataType: 'json', timeout: 30000 })
            .done(function saved(result) {
                const url = new URL(window.location.href);
                url.searchParams.delete('sale');
                if (root[0].dataset.kind === 'shares') {
                    window.location.assign(url.pathname + url.search);
                    return;
                }
                window.history.replaceState(null, '', url.pathname + url.search);
                drawer[0].close();
                root.find('[data-ownership-notice]').text(result.message || 'Record saved.').prop('hidden', false);
                import('../../../../../resources/js/admin/data-table').then(({reloadAdminTable}) => reloadAdminTable('ownership-table'))
                    .catch(() => root.find('[data-ownership-notice]').append(' Refresh the page to update the table.'));
            })
            .fail(showError)
            .always(function ready() {
                saving = false;
                drawer.attr('aria-busy', 'false').find('[data-dialog-close]').prop('disabled', false);
                form.find('fieldset').prop('disabled', false);
                submit.prop('disabled', false).text('Save');
            });
    });
    root.on('submit', '[data-ownership-capacity]', function saveCapacity(event) {
        event.preventDefault();
        const capacity = $(this), button = capacity.find('[type="submit"]');
        if (capacity.attr('aria-busy') === 'true') return;
        const notice = capacity.find('[data-capacity-error]').prop('hidden', true);
        const data = capacity.serialize();
        capacity.attr('aria-busy', 'true');
        button.prop('disabled', true);
        $.ajax({ url: this.action, method: 'POST', data, headers, dataType: 'json', timeout: 30000 })
            .done(function saved() { window.location.reload(); })
            .fail(function failed(response) {
                notice.text(Object.values(response.responseJSON?.errors ?? {}).flat().join(' ') || response.responseJSON?.message || 'Unable to save total shares.').prop('hidden', false);
            }).always(function ready() { capacity.attr('aria-busy', 'false'); button.prop('disabled', false); });
    });
    if (root[0].dataset.initialUrl) open(root[0].dataset.initialUrl);
}
