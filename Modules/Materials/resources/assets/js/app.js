document.querySelectorAll('[data-materials-page]').forEach((root) => {
    const editors = new Map();
    const notice = root.querySelector('[data-material-notice]');
    const reference = (prefix) => `${prefix}-${Date.now().toString(36).toUpperCase()}-${[...crypto.getRandomValues(new Uint8Array(4))].map((n) => n.toString(16).padStart(2, '0')).join('').toUpperCase()}`;
    root.querySelector('[data-material-project-filter]')?.addEventListener('change', (event) => event.target.form.requestSubmit());

    async function refreshIssues() {
        const select = root.querySelector('#material-issue-form [name="requisition_item_id"]');
        if (!select) return;
        const response = await fetch(root.dataset.materialOptionsUrl, {headers: {Accept:'application/json'}, credentials:'same-origin'});
        if (!response.ok) throw new Error('Unable to refresh approved items.');
        const result = await response.json();
        const selected = select.value;
        select.replaceChildren(new Option('Choose approved item', ''));
        result.items.forEach((item) => select.add(new Option(item.label, item.id)));
        select.value = result.items.some((item) => String(item.id) === selected) ? selected : '';
        root.querySelectorAll('[data-material-add="issue"]').forEach((button) => { button.disabled = !result.items.length; });
    }

    root.querySelectorAll('[data-material-form]').forEach((form) => {
        const kind = form.dataset.materialForm;
        const drawer = form.closest('dialog');
        const submit = drawer.querySelector('[data-material-submit]');
        const error = drawer.querySelector('[data-material-error]');
        const loading = drawer.querySelector('[data-material-loading]');
        const title = drawer.querySelector('[data-material-title]');
        const field = (name) => form.elements.namedItem(name);
        let updateUrl = ''; let version = ''; let opener; let controller; let saving = false; let nextIndex = 0;

        function clearErrors() {
            error.textContent = '';error.hidden = true;
            form.querySelectorAll('[data-material-field-error]').forEach((node) => node.remove());
            form.querySelectorAll('[aria-invalid]').forEach((input) => {
                input.removeAttribute('aria-invalid');
                if (input.dataset.materialDescription) input.setAttribute('aria-describedby', input.dataset.materialDescription);
                else input.removeAttribute('aria-describedby');
            });
        }
        function showError(message) { error.textContent = message;error.hidden = false; }
        function scopeMaterials() {
            const project=field('project_id')?.value;
            form.querySelectorAll('option[data-material-project]').forEach(option => {
                option.hidden=option.dataset.materialProject!==project;option.disabled=option.hidden;
                if(option.selected && option.disabled)option.parentElement.value='';
            });
        }
        field('project_id')?.addEventListener('change',scopeMaterials);
        function rowButtons() {
            const rows = form.querySelectorAll('[data-material-items] [data-material-item]');
            rows.forEach((row) => { row.querySelector('[data-remove-material-item]').disabled = rows.length <= 1; });
        }
        function addRow(item = {}) {
            const template = form.querySelector('[data-material-item-template]');
            const holder = form.querySelector('[data-material-items]');
            if (!template || holder.children.length >= 50) return;
            holder.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', String(nextIndex++)));
            const row = holder.lastElementChild;
            if (item.material_id) {
                const select = row.querySelector('select');
                if (![...select.options].some((option) => option.value === String(item.material_id))) {
                    const option=new Option(`${item.name} (${item.unit_code}, inactive)`,item.material_id);option.dataset.materialProject=field('project_id').value;select.add(option);
                }
                select.value = String(item.material_id);
                row.querySelector('input[type="number"]').value = item.quantity;
            }
            rowButtons();
            scopeMaterials();
        }
        async function open(button, url = '') {
            controller?.abort();controller = new AbortController();
            const requestController = controller;
            opener = button;updateUrl = '';version = '';nextIndex = 0;
            clearErrors();form.reset();
            if (notice) notice.hidden = true;
            if (field('project_id')) field('project_id').disabled = false;
            scopeMaterials();
            if (field('unit_code')) field('unit_code').disabled = false;
            drawer.querySelector('[data-material-unit-note]')?.setAttribute('hidden', '');
            if (title) title.textContent = kind === 'catalog' ? (url ? 'Edit material' : 'Add material') : (url ? 'Edit draft requisition' : 'Add requisition');
            if (kind === 'requisition') { form.querySelector('[data-material-items]').replaceChildren();field('requisition_number').value = reference('REQ');if (!url) addRow(); }
            if (field('movement_number')) field('movement_number').value = reference(kind === 'receipt' ? 'RCV' : 'ISS');
            form.hidden = Boolean(url);loading.hidden = !url;submit.disabled = Boolean(url);
            if (!drawer.open) drawer.showModal();
            if (!url) {
                form.querySelector('input:not([type="hidden"]), select:not([data-fixed-project]), textarea')?.focus();
                if (kind === 'issue') refreshIssues().catch(() => showError('Unable to refresh approved items. Close the drawer and try again.'));
                return;
            }
            try {
                const response = await fetch(url, {headers: {Accept:'application/json'}, credentials:'same-origin', signal:requestController.signal});
                const result = await response.json();
                if (!response.ok) throw new Error(result.message || 'Unable to load this record.');
                if (!drawer.open || controller !== requestController) return;
                for (const [name, value] of Object.entries(result.data)) {
                    const input = field(name);
                    if (input instanceof HTMLElement) input.value = name === 'is_active' ? (value ? '1' : '0') : (value ?? '');
                }
                updateUrl = result.update_url;version = result.version;
                if (kind === 'catalog') {
                    field('project_id').disabled = true;
                    field('unit_code').disabled = Boolean(result.unit_locked);
                    drawer.querySelector('[data-material-unit-note]').hidden = !result.unit_locked;
                }
                if (kind === 'requisition') { field('project_id').disabled = true;result.items.forEach(addRow); }
                form.hidden = false;submit.disabled = false;
                form.querySelector('input:not([type="hidden"]):not(:disabled), select:not(:disabled):not([data-fixed-project]), textarea')?.focus();
            } catch (exception) {
                if (exception.name !== 'AbortError' && controller === requestController) showError(exception.message || 'Unable to load this record. Close and retry.');
            } finally { if (controller === requestController) loading.hidden = true; }
        }
        editors.set(drawer.id, {open});
        form.addEventListener('click', (event) => {
            if (event.target.closest('[data-add-material-item]')) addRow();
            if (event.target.closest('[data-remove-material-item]') && form.querySelectorAll('[data-material-items] [data-material-item]').length > 1) {
                event.target.closest('[data-material-item]').remove();rowButtons();
            }
        });
        drawer.addEventListener('close', () => { controller?.abort();opener?.focus(); });
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (saving || form.hidden || !form.reportValidity()) return;
            clearErrors();
            const data = Object.fromEntries(new FormData(form));
            if (version) data.version = version;
            if (field('project_id')) data.project_id = field('project_id').value;
            if (kind === 'catalog') data.unit_code = field('unit_code').value;
            if (kind === 'requisition') {
                Object.keys(data).filter((key) => key.startsWith('items[')).forEach((key) => delete data[key]);
                data.items = [...form.querySelectorAll('[data-material-items] [data-material-item]')].map((row) => ({material_id:row.querySelector('select').value, quantity:row.querySelector('input[type="number"]').value}));
            }
            saving = true;const label = submit.textContent;
            drawer.setAttribute('aria-busy','true');submit.disabled = true;submit.textContent = 'Saving…';
            drawer.querySelectorAll('[data-dialog-close]').forEach((button) => { button.disabled = true; });
            form.querySelector('fieldset').disabled = true;
            try {
                const response = await fetch(updateUrl || form.action, {method:updateUrl ? 'PATCH' : 'POST', body:JSON.stringify(data), credentials:'same-origin',
                    headers:{'Content-Type':'application/json',Accept:'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content}});
                const result = await response.json().catch(() => ({}));
                if (response.ok) {
                    if (root.hasAttribute('data-materials-refresh')) { window.location.reload();return; }
                    drawer.close();
                    notice.textContent = result.message || 'Saved successfully.';notice.hidden = false;
                    const refreshed = await Promise.allSettled([
                        import('../../../../../resources/js/admin/data-table').then(({reloadAdminTable}) => reloadAdminTable('materials-table')),
                        refreshIssues(),
                    ]);
                    if (refreshed.some((item) => item.status === 'rejected')) notice.textContent += ' Refresh the page to see the latest data.';
                    return;
                }
                showError(response.status === 419 ? 'Your session expired. Refresh the page and try again.' : result.message || 'Unable to save. Please try again.');
                for (const [name, messages] of Object.entries(result.errors ?? {})) {
                    const parts = name.split('.');const input = field(parts.length === 3 ? `${parts[0]}[${parts[1]}][${parts[2]}]` : name);
                    if (!(input instanceof HTMLElement)) continue;
                    const inline = document.createElement('p');inline.textContent = messages[0];inline.className = 'text-xs font-normal leading-5 text-red-700';
                    inline.dataset.materialFieldError = '';inline.id = `${form.id}-${name.replaceAll('.', '-')}-error`;
                    input.dataset.materialDescription = input.getAttribute('aria-describedby') || '';
                    input.setAttribute('aria-describedby',[input.dataset.materialDescription,inline.id].filter(Boolean).join(' '));input.setAttribute('aria-invalid','true');
                    input.after(inline);
                }
                // Fieldsets must be enabled before moving focus into a validation error.
                form.querySelector('fieldset').disabled = false;
                (form.querySelector('[aria-invalid="true"]:not(:disabled)') ?? error).focus();
            } catch {
                showError('Unable to confirm the save. Check your connection and review the record before retrying.');
                error.focus();
            } finally {
                saving = false;drawer.setAttribute('aria-busy','false');form.querySelector('fieldset').disabled = false;
                drawer.querySelectorAll('[data-dialog-close]').forEach((button) => { button.disabled = false; });
                submit.disabled = form.hidden;submit.textContent = label;
            }
        });
    });
    root.addEventListener('click', (event) => {
        const add = event.target.closest('[data-material-add]');
        if (add) editors.get(add.getAttribute('aria-controls'))?.open(add);
        const edit = event.target.closest('[data-action-edit][aria-controls]');
        if (edit) editors.get(edit.getAttribute('aria-controls'))?.open(edit, edit.dataset.actionEdit);
    });
    if (new URLSearchParams(location.search).get('create') === '1') root.querySelector('[data-material-add="requisition"]:not(:disabled)')?.click();
});
