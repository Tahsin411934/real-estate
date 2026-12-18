document.querySelectorAll('[data-materials-page]').forEach((page) => {
    const catalog = page.querySelector('[data-material-catalog-form]');
    const requisition = page.querySelector('[data-requisition-form]');
    let nextIndex = requisition?.querySelectorAll('[data-material-item]').length ?? 0;
    page.querySelector('[data-material-project-filter]')?.addEventListener('change', (event) => event.target.form.requestSubmit());
    page.addEventListener('click', (event) => {
        const edit = event.target.closest('[data-edit-material]');
        if (edit && catalog) {
            const material = JSON.parse(edit.dataset.editMaterial);
            catalog.action = `${catalog.dataset.storeUrl}/${material.id}`;
            catalog.elements._method.value = 'PATCH';
            ['code', 'name', 'unit_code', 'is_active'].forEach((key) => { catalog.elements[key].value = String(material[key]); });
            page.querySelector('[data-material-catalog-panel]').open = true;
            catalog.elements.code.focus();
        }
        if (event.target.closest('[data-material-new]') && catalog) {
            catalog.reset();
            catalog.action = catalog.dataset.storeUrl;
            catalog.elements._method.value = 'POST';
            catalog.elements.code.focus();
        }
        if (event.target.closest('[data-add-material-item]') && requisition) {
            if (requisition.querySelectorAll('[data-material-item]').length >= 50) return;
            const html = requisition.querySelector('[data-material-item-template]').innerHTML.replaceAll('__INDEX__', String(nextIndex++));
            requisition.querySelector('[data-material-items]').insertAdjacentHTML('beforeend', html);
        }
        if (event.target.closest('[data-remove-material-item]') && requisition) {
            if (requisition.querySelectorAll('[data-material-items] [data-material-item]').length > 1) event.target.closest('[data-material-item]').remove();
        }
    });
});
