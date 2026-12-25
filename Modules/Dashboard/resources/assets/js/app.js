import $ from 'jquery';

const root = document.querySelector('[data-project-overview]');
if (root) {
    const type = root.querySelector('[data-entry-type]');
    const category = root.querySelector('[data-entry-category]');
    const syncCategories = () => {
        if (!type || !category) return;
        [...category.options].forEach(option => { option.hidden = option.disabled = option.dataset.type !== type.value; });
        if (category.selectedOptions[0]?.disabled) category.value = [...category.options].find(option => !option.disabled)?.value || '';
    };
    type?.addEventListener('change', syncCategories);
    syncCategories();

    root.querySelector('[data-overview-filter] select')?.addEventListener('change', event => {
        const url = new URL(root.dataset.summaryUrl, location.origin);
        if (event.target.value) url.searchParams.set('category', event.target.value);
        const table = root.querySelector('#project-transactions-table');
        if (table && $.fn.dataTable?.isDataTable(table)) {
            const source = new URL(table.dataset.source, location.origin);
            if (event.target.value) source.searchParams.set('category', event.target.value);
            else source.searchParams.delete('category');
            table.dataset.source = source.toString();
            $(table).DataTable().ajax.reload(null, true);
            history.replaceState(null, '', url);
        } else event.target.form.requestSubmit();
    });

    root.querySelectorAll('[data-overview-form]').forEach(form => {
        const dialog = form.closest('dialog');
        const button = dialog.querySelector('[data-overview-submit]');
        const error = form.querySelector('[data-form-error]');
        let saving = false;
        dialog.addEventListener('cancel', event => { if (saving) event.preventDefault(); });
        form.addEventListener('submit', async event => {
            event.preventDefault();
            if (saving) return;
            saving = true; button.disabled = true; error.hidden = true; form.inert = true; dialog.setAttribute('aria-busy', 'true');
            dialog.querySelectorAll('[data-dialog-close]').forEach(item => { item.disabled = true; });
            try {
                const response = await fetch(form.action, {method: 'POST', body: new FormData(form), headers: {Accept: 'application/json'}});
                const data = await response.json().catch(() => null);
                if (!response.ok || !data) throw new Error(data?.errors ? Object.values(data.errors).flat().join(' ') : data?.message || 'Unable to save. Please retry.');
                dialog.close();
                const notice = root.querySelector('[data-overview-notice]');
                notice.textContent = data.message; notice.hidden = false;
                if (form.id === 'project-transaction-form') {
                    form.reset(); form.elements.request_key.value = crypto.randomUUID(); syncCategories();
                }
                try {
                    const refresh = await fetch(location.href, {headers: {Accept: 'text/html'}});
                    if (!refresh.ok) throw new Error('Refresh failed');
                    const html = new DOMParser().parseFromString(await refresh.text(), 'text/html');
                    const panels = html.querySelector('[data-overview-panels]');
                    if (!panels) throw new Error('Dashboard unavailable');
                    root.querySelector('[data-overview-panels]').replaceChildren(...panels.childNodes);
                    const version = html.querySelector('#overview-settings-form [name="version"]');
                    if (version) root.querySelector('#overview-settings-form [name="version"]').value = version.value;
                    const {reloadAdminTable} = await import('../../../../../resources/js/admin/data-table');
                    reloadAdminTable('project-transactions-table');
                } catch { notice.textContent += ' Refresh the page to update the dashboard totals.'; }
            } catch (failure) { error.textContent = failure.message; error.hidden = false; }
            finally {
                saving = false; button.disabled = false; form.inert = false; dialog.setAttribute('aria-busy', 'false');
                dialog.querySelectorAll('[data-dialog-close]').forEach(item => { item.disabled = false; });
            }
        });
    });
}
