import $ from 'jquery';

export function initializeMemberEditor() {
    const root = $('[data-member-editor]');
    const drawer = root.find('#member-drawer')[0];
    if (!drawer) return;
    const form = root.find('#member-form');
    const submit = root.find('[data-member-submit]');
    const message = root.find('[data-member-error]');
    let updateUrl = '';
    let version = '';
    let opener;
    let loadingRequest;
    let saving = false;

    function clearErrors() {
        message.empty().prop('hidden', true);
        form.find('[aria-invalid]').removeAttr('aria-invalid');
        root.find('[data-member-field-error]').empty().prop('hidden', true);
    }

    function ready(enabled) {
        form.prop('hidden', !enabled);
        submit.prop('disabled', !enabled || saving);
    }

    function open(button, url = '') {
        opener = button;
        updateUrl = url;
        version = '';
        form[0].reset();
        form.find('[readonly]').prop('readOnly', false);
        root.find('[data-member-email-note]').prop('hidden', true);
        root.find('[data-member-notice]').prop('hidden', true);
        clearErrors();
        root.find('[data-member-title]').text(url ? 'Edit Member' : 'Add Member');
        root.find('[data-member-loading]').prop('hidden', !url);
        ready(!url);
        drawer.showModal();
        if (!url) {
            form.find('[name="full_name"]').trigger('focus');
            return;
        }
        loadingRequest = $.getJSON(url);
        loadingRequest.done(function populate(result) {
            if (!drawer.open) return;
            form.find('[name]').each(function fill() { this.value = result.data[this.name] ?? ''; });
            updateUrl = result.update_url;
            version = result.version;
            form.find('[name="contact_email"]').prop('readOnly', result.email_locked);
            root.find('[data-member-email-note]').prop('hidden', !result.email_locked);
            ready(true);
            form.find('[name="full_name"]').trigger('focus');
        }).fail(function failed(_, status) {
            if (status !== 'abort') message.text('Unable to load this member. Close and retry.').prop('hidden', false);
        }).always(function loaded() { root.find('[data-member-loading]').prop('hidden', true); });
    }

    function save(event) {
        event.preventDefault();
        if (saving || form.prop('hidden')) return;
        const data = Object.fromEntries(new FormData(form[0]));
        if (updateUrl) data.version = version;
        clearErrors();
        saving = true;
        $(drawer).attr('aria-busy', 'true').find('[data-dialog-close]').prop('disabled', true);
        form.find('fieldset').prop('disabled', true);
        submit.prop('disabled', true).text('Saving…');
        $.ajax({
            url: updateUrl || root[0].dataset.memberStore, method: updateUrl ? 'PATCH' : 'POST',
            data: JSON.stringify(data), contentType: 'application/json', dataType: 'json',
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'), Accept: 'application/json' },
        }).done(function saved(result) {
            if (root.is('[data-member-refresh]')) {
                window.location.reload();
                return;
            }
            drawer.close();
            root.find('[data-member-notice]').text(result.message).prop('hidden', false);
            import('../../../../../resources/js/admin/data-table').then(({ reloadAdminTable }) => reloadAdminTable('members-table'))
                .catch(() => root.find('[data-member-notice]').append(' Refresh to update the table.'));
        }).fail(function failed(response) {
            const result = response.responseJSON;
            message.text(result?.message || 'Unable to save member. Try again.').prop('hidden', false);
            for (const [field, errors] of Object.entries(result?.errors ?? {})) {
                form.find('[name]').filter(function matches() { return this.name === field; }).attr('aria-invalid', 'true');
                root.find('[data-member-field-error]').filter(function matches() { return this.dataset.memberFieldError === field; })
                    .text(errors[0]).prop('hidden', false);
            }
            form.find('[aria-invalid="true"]').first().trigger('focus');
        }).always(function finished() {
            saving = false;
            $(drawer).attr('aria-busy', 'false').find('[data-dialog-close]').prop('disabled', false);
            form.find('fieldset').prop('disabled', false);
            submit.prop('disabled', form.prop('hidden')).text('Save Member');
        });
    }

    root.on('click', '[data-member-add]', function add() { open(this); });
    root.on('click', '[data-action-edit][aria-controls="member-drawer"]', function edit() { open(this, this.dataset.actionEdit); });
    form.on('submit', save);
    $(drawer).on('close', function closed() {
        loadingRequest?.abort();
        opener?.focus();
    });
    const params = new URLSearchParams(window.location.search);
    if (params.has('create')) open(root.find('[data-member-add]')[0]);
    if (/^[1-9][0-9]*$/.test(params.get('edit') || '')) open(null, root[0].dataset.memberStore + '/' + params.get('edit') + '/edit');
}
