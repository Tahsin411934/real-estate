export function initializeSubscriptionPlans() {
    const root = document.querySelector('[data-subscription-plan-editor]');
    if (root) initializeEditor(root);

    const plans = document.querySelectorAll('[data-plan-option]');
    if (plans.length) {
        const rate = document.querySelector('[data-agreed-rate]');
        const editRate = document.querySelector('[data-edit-subscription-rate]');
        const demo = document.querySelector('[data-demo-until]');
        const billingStart = document.querySelector('[data-billing-start]');
        const initialRate = rate?.value;
        let previousPlan;
        const update = (initial = false) => {
            const selected = [...plans].find(plan => plan.checked);
            const name = document.querySelector('[data-plan-selection-name]');
            const price = document.querySelector('[data-plan-selection-price]');
            if (name) name.textContent = selected?.dataset.planName || 'Choose a plan above';
            if (price) price.textContent = selected?.dataset.planPrice || 'Monthly billing · BDT';
            const free = selected?.dataset.planFree === '1';
            if (rate) {
                if (selected?.value !== previousPlan) {
                    rate.value = initial && initialRate && selected ? initialRate : selected?.dataset.planAmount || '';
                    rate.readOnly = true;
                }
                if (free) rate.value = '0.00';
                rate.disabled = !selected;
                rate.required = Boolean(selected);
                rate.min = free ? '0' : '0.01';
                previousPlan = selected?.value;
                if (price && selected && !free && rate.value) price.textContent = `BDT ${Number(rate.value).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})} / month`;
            }
            if (editRate) editRate.disabled = !selected || free;
            if (demo) demo.required = free;
            const due = document.querySelector('[data-first-payment-due]');
            if (due) {
                const free = selected?.dataset.planFree === '1';
                due.hidden = free;
                due.querySelector('input').disabled = free;
                due.querySelector('input').required = !free;
            }
        };
        plans.forEach(plan => plan.addEventListener('change', () => update()));
        editRate?.addEventListener('click', () => { if (rate && !rate.disabled) { rate.readOnly = false; rate.focus(); rate.select(); } });
        rate?.addEventListener('input', () => update());
        const updateDate = () => {
            if (!demo || !billingStart) return;
            if (!demo.value) { billingStart.min = '2026-01-01'; return; }
            const next = new Date(`${demo.value}T00:00:00Z`);
            next.setUTCDate(next.getUTCDate() + 1);
            const minimum = next.toISOString().slice(0, 10);
            billingStart.min = minimum;
            if (!billingStart.value || billingStart.value < minimum) billingStart.value = minimum;
        };
        demo?.addEventListener('change', updateDate);
        update(true);
        updateDate();
    }
}

function initializeEditor(root) {
    const drawer = root.querySelector('#subscription-plan-drawer');
    const form = root.querySelector('#subscription-plan-form');
    const list = root.querySelector('[data-plan-feature-list]');
    const addFeature = root.querySelector('[data-plan-feature-add]');
    const submit = root.querySelector('[data-plan-submit]');
    const error = root.querySelector('[data-plan-error]');
    const loading = root.querySelector('[data-plan-loading]');
    const notice = root.querySelector('[data-plan-notice]');
    const freeMonth = root.querySelector('[data-plan-free-month]');
    function updateFreeAmount() {
        form.elements.monthly_amount.readOnly = freeMonth.checked;
        if (freeMonth.checked) form.elements.monthly_amount.value = '0.00';
    }
    freeMonth.addEventListener('change', updateFreeAmount);
    let updateUrl = '';
    let version;
    let opener;
    let request;
    let saving = false;
    let sequence = 0;

    function updateLimit() { addFeature.disabled = list.children.length >= 30; }
    function featureRow(value = '') {
        if (list.children.length >= 30) return;
        const row = document.createElement('div');
        row.className = 'flex items-center gap-2';
        const label = document.createElement('label');
        const input = document.createElement('input');
        input.id = `subscription-feature-${++sequence}`;
        input.name = 'features[]';
        input.maxLength = 200;
        input.value = value;
        input.className = 'admin-form-input min-w-0 flex-1';
        input.placeholder = 'e.g. Construction progress updates';
        label.htmlFor = input.id;
        label.className = 'sr-only';
        label.textContent = 'Plan feature';
        const remove = document.createElement('button');
        remove.type = 'button';
        remove.className = 'min-h-11 shrink-0 rounded-lg border border-slate-300 px-3 text-sm text-red-700';
        remove.textContent = 'Remove';
        remove.setAttribute('aria-label', 'Remove this feature');
        remove.addEventListener('click', () => { row.remove(); updateLimit(); (list.querySelector('input') || addFeature).focus(); });
        row.append(label, input, remove);
        list.append(row);
        updateLimit();
        return input;
    }

    function showError(message) { error.textContent = message; error.hidden = false; }
    async function open(button, url = '') {
        request?.abort();
        request = new AbortController();
        const activeRequest = request;
        opener = button;
        updateUrl = url;
        version = undefined;
        form.reset();
        updateFreeAmount();
        list.replaceChildren();
        featureRow();
        error.hidden = true;
        notice.hidden = true;
        form.querySelectorAll('[aria-invalid]').forEach(input => input.removeAttribute('aria-invalid'));
        root.querySelector('[data-plan-title]').textContent = url ? 'Edit subscription plan' : 'Add subscription plan';
        form.hidden = Boolean(url);
        loading.hidden = !url;
        submit.disabled = Boolean(url);
        drawer.showModal();
        if (!url) { form.elements.name.focus(); return; }
        try {
            const response = await fetch(url, {headers: {Accept: 'application/json'}, signal: request.signal});
            if (!response.ok) throw new Error('Unable to load this plan. Close the drawer and retry.');
            const result = await response.json();
            if (!drawer.open || request !== activeRequest) return;
            form.elements.name.value = result.data.name;
            form.elements.monthly_amount.value = result.data.monthly_amount;
            freeMonth.checked = result.data.one_month_free;
            updateFreeAmount();
            form.querySelector('[type="checkbox"][name="is_active"]').checked = result.data.is_active;
            list.replaceChildren();
            for (const feature of result.data.features.length ? result.data.features : ['']) featureRow(feature);
            version = result.data.version;
            updateUrl = result.update_url;
            form.hidden = false;
            submit.disabled = false;
            form.elements.name.focus();
        } catch (failure) {
            if (failure.name !== 'AbortError') showError(failure.message);
        } finally { if (request === activeRequest) loading.hidden = true; }
    }

    document.querySelectorAll('[data-plan-add]').forEach(button => button.addEventListener('click', () => open(button)));
    root.addEventListener('click', event => {
        const button = event.target.closest('[data-action-edit][aria-controls="subscription-plan-drawer"]');
        if (button) open(button, button.dataset.actionEdit);
    });
    addFeature.addEventListener('click', () => featureRow()?.focus());
    drawer.addEventListener('close', () => { request?.abort(); opener?.focus(); });
    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (saving || form.hidden) return;
        const data = new FormData(form);
        if (updateUrl) { data.set('_method', 'PUT'); data.set('version', version); }
        saving = true;
        error.hidden = true;
        drawer.setAttribute('aria-busy', 'true');
        form.querySelector('fieldset').disabled = true;
        drawer.querySelectorAll('[data-dialog-close]').forEach(button => { button.disabled = true; });
        submit.disabled = true;
        submit.textContent = 'Saving…';
        try {
            const response = await fetch(updateUrl || root.dataset.storeUrl, {method: 'POST', body: data, headers: {Accept: 'application/json'}});
            const result = await response.json().catch(() => null);
            if (!result) throw new Error('Unable to save plan. Refresh and retry.');
            if (!response.ok) throw new Error(result.errors ? Object.values(result.errors).flat().join(' ') : result.message || 'Unable to save plan.');
            drawer.close();
            notice.textContent = result.message;
            notice.hidden = false;
            try {
                const {reloadAdminTable} = await import('../../../../../resources/js/admin/data-table');
                reloadAdminTable('subscription-plans-table');
            } catch { notice.textContent += ' Refresh to update the table.'; }
        } catch (failure) { showError(failure.message || 'Unable to save plan. Please retry.'); }
        finally {
            saving = false;
            drawer.setAttribute('aria-busy', 'false');
            form.querySelector('fieldset').disabled = false;
            drawer.querySelectorAll('[data-dialog-close]').forEach(button => { button.disabled = false; });
            submit.disabled = false;
            submit.textContent = 'Save plan';
            updateLimit();
        }
    });
    const params = new URLSearchParams(location.search);
    if (/^[1-9][0-9]*$/.test(params.get('edit') || '')) open(null, `${root.dataset.editBase}/${params.get('edit')}/edit`);
    else if (params.has('create')) open(document.querySelector('[data-plan-add]'));
}
