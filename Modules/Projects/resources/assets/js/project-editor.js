import $ from 'jquery';

export function initializeProjectEditor() {
    const root = $('[data-project-editor]');
    if (!root.length) return;

    const drawer = root.find('#project-drawer')[0];
    const form = root.find('#project-form')[0];
    if (!drawer || !form) return;
    const $drawer = $(drawer);
    const $form = $(form);
    const submit = $drawer.find('[data-project-submit]');
    const notice = root.find('[data-project-notice]');
    const message = $drawer.find('[data-project-message]');
    const loading = $drawer.find('[data-project-loading]');
    const inputs = $form.find('input, select, textarea');
    const preview = $form.find('[data-gallery-preview]');
    const files = form.querySelector('#project-images');
    let savedImages = [];
    let objectUrls = [];
    let editUrl = '';
    let version = '';
    let saving = false;
    let opener;
    let editRequest;

    function clearPreviews() {
        objectUrls.forEach(url => URL.revokeObjectURL(url));
        objectUrls = [];
        preview.empty();
    }

    function renderGallery(selection = '') {
        clearPreviews();
        const images = savedImages.map(image => ({ ...image, value: `existing:${image.id}` }));
        Array.from(files.files).forEach((file, index) => {
            const url = URL.createObjectURL(file);
            objectUrls.push(url);
            images.push({ url, alt: file.name, value: `new:${index}` });
        });

        for (const [index, image] of images.entries()) {
            const card = $('<li>').addClass('overflow-hidden rounded-lg border border-slate-200');
            const label = $('<label>').addClass('block cursor-pointer');
            const radio = $('<input>', { type: 'radio', name: 'cover', value: image.value })
                .attr('aria-label', `Use image ${index + 1} as main image`)
                .prop('checked', selection ? selection === image.value : Boolean(image.cover));
            label.append(
                $('<img>', { src: image.url, alt: image.alt ?? '' }).addClass('aspect-video w-full bg-slate-100 object-cover'),
                $('<span>').addClass('flex items-center gap-2 px-2 py-2 text-xs font-semibold').append(radio, 'Main image'),
            );
            preview.append(card.append(label));
        }
    }

    function showMessage(target, text = '') {
        target.text(text).prop('hidden', !text);
    }

    function clearErrors() {
        showMessage(message);
        $drawer.find('[data-project-error]').empty().prop('hidden', true);
        inputs.removeAttr('aria-invalid');
    }

    function setReady(ready) {
        form.hidden = !ready;
        submit.prop('disabled', !ready || saving);
    }

    function setSaving(active) {
        saving = active;
        $drawer.attr('aria-busy', String(active));
        $drawer.find('[data-dialog-close]').prop('disabled', active);
        $form.find('fieldset').prop('disabled', active);
        submit.prop('disabled', active || form.hidden)
            .text(active ? 'Saving…' : editUrl ? 'Update Project' : 'Save Project');
    }

    function openDrawer(button, url = '') {
        opener = button;
        editUrl = url;
        version = '';
        form.reset();
        savedImages = [];
        clearPreviews();
        clearErrors();
        showMessage(notice);
        $drawer.find('[data-project-title]').text(url ? 'Edit Project' : 'Add Project');
        loading.prop('hidden', !url);
        setReady(!url);
        setSaving(false);
        drawer.showModal();
        if (!url) form.elements.namedItem('name').focus();
    }

    function openCreate() {
        openDrawer(this);
    }

    function openEdit() {
        openDrawer(this, this.dataset.actionEdit);
        const request = $.getJSON(editUrl);
        editRequest = request;
        request.done(function populateProject(project) {
            if (editRequest !== request) return;
            inputs.not('[type="file"], [type="checkbox"]').each(function populateField() {
                this.value = project.data[this.name] ?? '';
            });
            form.elements.namedItem('publish').checked = Boolean(project.data.publish);
            savedImages = project.images ?? [];
            renderGallery();
            editUrl = project.update_url;
            version = project.version;
            setReady(true);
            form.elements.namedItem('name').focus();
        }).fail(function handleEditFailure(_, status) {
            if (editRequest === request && status !== 'abort') {
                showMessage(message, 'Unable to load this project. Close the drawer and try again.');
            }
        }).always(function stopEditLoading() {
            if (editRequest === request) loading.prop('hidden', true);
        });
    }

    function handleSaveFailure(response) {
        const error = response.responseJSON ?? {};
        if (response.status === 422) {
            showMessage(message, 'Check the highlighted fields.');
            for (const [field, errors] of Object.entries(error.errors ?? {})) {
                const key = field.startsWith('images.') ? 'images' : field;
                const input = key === 'images' ? files : form.elements.namedItem(key);
                if (input instanceof HTMLElement) input.setAttribute('aria-invalid', 'true');
                showMessage($drawer.find('[data-project-error]').filter(function fieldMatches() {
                    return this.dataset.projectError === key;
                }), errors[0]);
            }
            window.requestAnimationFrame(() => $form.find('[aria-invalid="true"]').first()[0]?.focus());
            return;
        }

        const messages = {
            401: 'Your session expired. Sign in again before saving.',
            403: 'You no longer have permission to save this project.',
            409: error.message || 'This project could not be saved. Reload it and try again.',
            419: 'Your session expired. Sign in again before saving.',
        };
        showMessage(message, messages[response.status] ?? 'Unable to save the project. Try again.');
    }

    function submitProject(event) {
        event.preventDefault();
        if (saving || form.hidden) return;
        const fields = new FormData(form);
        fields.set('publish', form.elements.namedItem('publish').checked ? '1' : '0');
        if (!files.files.length) fields.delete('images[]');
        if (editUrl) {
            fields.set('_method', 'PATCH');
            fields.set('version', version);
        }
        clearErrors();
        setSaving(true);

        $.ajax({
            url: editUrl || root[0].dataset.storeUrl,
            method: 'POST',
            data: fields,
            processData: false,
            contentType: false,
            dataType: 'json',
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'), Accept: 'application/json' },
        }).done(function finishSave(result) {
            showMessage(notice, result.message || 'Project saved.');
            drawer.close();
            if (root.is('[data-project-profile]')) {
                window.location.reload();
                return;
            }
            import('../../../../../resources/js/admin/data-table').then(({ reloadAdminTable }) => reloadAdminTable('projects-table'))
                .catch(() => notice.append(' Refresh the page to update the table.'));
        }).fail(handleSaveFailure).always(() => setSaving(false));
    }

    function afterDrawerClose() {
        const request = editRequest;
        editRequest = null;
        request?.abort();
        clearPreviews();
        loading.prop('hidden', true);
        setReady(false);
        opener?.focus();
        opener = null;
    }

    root.on('click', '[data-add-project]', openCreate);
    root.on('click', '[data-action-edit]', openEdit);
    $(files).on('change', function previewUploads() {
        const selection = preview.find('input:checked').val();
        renderGallery(selection?.startsWith('existing:') ? selection : '');
    });
    $form.on('submit', submitProject);
    $drawer.on('close', afterDrawerClose);
}
