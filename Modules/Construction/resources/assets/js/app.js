async function resizedPhoto(file) {
    if (!window.createImageBitmap || !['image/jpeg','image/png','image/webp'].includes(file.type)) return file;
    let bitmap;
    try {
        bitmap = await createImageBitmap(file);
        const scale = Math.min(1, 1600 / Math.max(bitmap.width, bitmap.height));
        const canvas = document.createElement('canvas');
        canvas.width = Math.max(1, Math.round(bitmap.width * scale));canvas.height = Math.max(1, Math.round(bitmap.height * scale));
        const context = canvas.getContext('2d');if (!context) return file;
        context.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
        const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/webp', .82));
        if (!blob || blob.size >= file.size) return file;
        return new File([blob], `site-photo.${blob.type === 'image/webp' ? 'webp' : 'png'}`, {type:blob.type});
    } catch { return file; }
    finally { bitmap?.close(); }
}

document.querySelectorAll('[data-construction-page]').forEach((root) => {
    const form = root.querySelector('[data-construction-editor]');if (!form) return;
    const drawer = form.closest('dialog');const submit = drawer.querySelector('[data-construction-submit]');
    const summary = drawer.querySelector('[data-construction-errors]');const loading = drawer.querySelector('[data-construction-loading]');
    const project = form.querySelector('[data-construction-project]');const milestone = form.querySelector('[data-construction-milestone]');
    const visibility = form.querySelector('[data-construction-visibility]');const photos = form.querySelector('[data-construction-photos]');
    const preview = form.querySelector('[data-construction-preview]');const gallery = form.querySelector('[data-construction-existing-photos]');
    let publishIds = [];let urls = [];let existingCount = 0;let editing = false;let saveUrl = form.action;let opener;let controller;let pending = false;
    function clearPreviews() { urls.forEach((url) => URL.revokeObjectURL(url));urls = [];preview?.replaceChildren(); }
    function clearErrors() {
        summary.replaceChildren();summary.hidden = true;
        form.querySelectorAll('[data-construction-field-error]').forEach((node) => node.remove());
        form.querySelectorAll('[aria-invalid]').forEach((input) => { input.removeAttribute('aria-invalid');input.removeAttribute('aria-describedby'); });
    }
    function projectChanged() {
        const canPublish = publishIds.includes(Number(project.value));
        visibility.querySelector('[value="1"]').disabled = !canPublish;if (!canPublish) visibility.value = '0';
        if (!milestone) return;
        [...milestone.options].forEach((option) => {
            if (!option.value) return;option.hidden = option.dataset.project !== project.value;option.disabled = option.hidden;
        });
        if (milestone.selectedOptions[0]?.disabled) milestone.value = '';
    }
    project.addEventListener('change',projectChanged);
    function existingPhotos(images) {
        existingCount = images.length;if (!gallery) return;gallery.replaceChildren();
        images.forEach((image,index) => {
            const label = document.createElement('label');label.className = 'overflow-hidden rounded-lg border border-slate-200';
            const photo = document.createElement('img');photo.src = image.url;photo.alt = `Existing site photo ${index+1}`;
            photo.className = 'aspect-4/3 w-full object-cover';photo.loading = 'lazy';
            const caption = document.createElement('span');caption.className = 'flex items-center gap-2 px-3 py-2 text-xs';
            const checkbox = document.createElement('input');checkbox.type = 'checkbox';checkbox.name = 'remove_images[]';checkbox.value = image.id;
            caption.append(checkbox,document.createTextNode('Remove photo'));label.append(photo,caption);gallery.append(label);
        });
    }
    async function open(button,url,isEdit) {
        controller?.abort();controller = new AbortController();const requestController = controller;
        opener = button;editing = isEdit;clearErrors();clearPreviews();existingPhotos([]);form.reset();project.disabled = false;
        root.querySelector('[data-construction-notice]')?.setAttribute('hidden','');
        drawer.querySelector('[data-construction-title]').textContent = `${isEdit ? 'Edit' : 'Add'} ${root.dataset.kind === 'milestones' ? 'milestone' : 'site update'}`;
        form.hidden = true;loading.hidden = false;submit.disabled = true;
        if (!drawer.open) drawer.showModal();
        try {
            const response = await fetch(url,{headers:{Accept:'application/json'},credentials:'same-origin',signal:requestController.signal});
            const result = await response.json();if (!response.ok) throw new Error(result.message || 'Unable to load construction details.');
            if (!drawer.open || requestController !== controller) return;
            project.replaceChildren(new Option('Choose project',''));result.projects.forEach((item) => project.add(new Option(item.name,item.id)));
            publishIds = result.publish_project_ids.map(Number);
            if (milestone) {
                milestone.replaceChildren(new Option('General project update',''));
                result.milestones.forEach((item) => {
                    const option = new Option(item.title + (item.published_at ? '' : ' (draft)'),item.id);option.dataset.project = item.project_id;milestone.add(option);
                });
            }
            for (const [name,value] of Object.entries(result.data)) {
                const input = form.elements.namedItem(name);if (input instanceof HTMLElement) input.value = value ?? '';
            }
            form.elements.namedItem('_method').value = isEdit ? 'PATCH' : 'POST';
            if (project.dataset.fixedProject) project.value = project.dataset.fixedProject;
            saveUrl = result.save_url;projectChanged();project.disabled = isEdit;existingPhotos(result.images);
            form.hidden = false;submit.disabled = false;
            form.querySelector('input:not([type="hidden"]):not(:disabled), select:not(:disabled):not([data-fixed-project]), textarea')?.focus();
        } catch (error) {
            if (error.name !== 'AbortError' && controller === requestController) { summary.textContent = error.message || 'Unable to load. Close and retry.';summary.hidden = false; }
        } finally { if (controller === requestController) loading.hidden = true; }
    }
    photos?.addEventListener('change',() => {
        clearPreviews();[...photos.files].slice(0,8).forEach((file) => {
            if (!['image/jpeg','image/png','image/webp'].includes(file.type)) return;
            const image = document.createElement('img');image.src = URL.createObjectURL(file);urls.push(image.src);
            image.alt = 'New site photo preview';image.className = 'aspect-4/3 w-full rounded-lg object-cover';preview.append(image);
        });
    });
    root.addEventListener('click',(event) => {
        const add = event.target.closest('[data-construction-add]');if (add) open(add,add.dataset.constructionAdd,false);
        const edit = event.target.closest('[data-action-edit][aria-controls="construction-drawer"]');if (edit) open(edit,edit.dataset.actionEdit,true);
    });
    drawer.addEventListener('close',() => { controller?.abort();clearPreviews();opener?.focus(); });
    form.addEventListener('submit',async (event) => {
        event.preventDefault();if (pending || form.hidden || !form.reportValidity()) return;
        clearErrors();const data = new FormData(form);data.set('project_id',project.value);
        if (!editing) { data.delete('lock_version');data.delete('_method'); }
        const files = photos ? [...photos.files] : [];
        const removed = form.querySelectorAll('[name="remove_images[]"]:checked').length;
        pending = true;const label = submit.textContent;submit.disabled = true;submit.textContent = 'Preparing & saving…';
        drawer.setAttribute('aria-busy','true');drawer.querySelectorAll('[data-dialog-close]').forEach((button) => { button.disabled = true; });form.querySelector('fieldset').disabled = true;
        try {
            if (photos) {
                if (files.length + existingCount - removed > 8) throw new Error('Keep a maximum of 8 photos, including existing photos.');
                data.delete('images[]');for (const file of files) data.append('images[]',await resizedPhoto(file));
            }
            const target = new URL(saveUrl,location.origin);if (root.dataset.projectFilter) target.searchParams.set('project',root.dataset.projectFilter);
            const response = await fetch(target,{method:'POST',body:data,headers:{Accept:'application/json'},credentials:'same-origin'});
            const result = await response.json().catch(() => ({}));
            if (response.ok) {
                if (root.hasAttribute('data-construction-standalone')) { location.assign(result.redirect);return; }
                if (root.hasAttribute('data-construction-refresh')) { location.reload();return; }
                drawer.close();const notice = root.querySelector('[data-construction-notice]');notice.textContent = result.message;notice.hidden = false;
                for (const [key,value] of Object.entries(result.stats)) {
                    const element = root.querySelector(`[data-construction-stat="${key}"]`);if (!element) continue;
                    element.textContent = new Intl.NumberFormat().format(value);
                    if (key === 'overdue') { element.classList.toggle('text-amber-700',Number(value)>0);element.classList.toggle('text-[#102b50]',Number(value)===0); }
                }
                try { const {reloadAdminTable} = await import('../../../../../resources/js/admin/data-table');reloadAdminTable('construction-table'); }
                catch { notice.textContent += ' Refresh the page to update the table.'; }
                return;
            }
            summary.textContent = response.status === 413 ? 'The photos exceed the server upload limit. Choose fewer or smaller photos.'
                : response.status === 419 ? 'Your session expired. Refresh the page and try again.' : result.message || 'Unable to save. Please try again.';
            for (const [name,messages] of Object.entries(result.errors ?? {})) {
                const field = form.elements.namedItem(name) ?? form.elements.namedItem(name.split('.')[0]+'[]');
                const message = document.createElement('p');message.textContent = messages[0];summary.append(message);
                if (!(field instanceof HTMLElement)) continue;
                const inline = document.createElement('p');inline.textContent = messages[0];inline.className = 'text-xs font-normal leading-5 text-red-700';inline.dataset.constructionFieldError = '';
                inline.id = 'construction-'+name.replaceAll('.','-')+'-error';field.setAttribute('aria-invalid','true');field.setAttribute('aria-describedby',inline.id);field.after(inline);
            }
            summary.hidden = false;form.querySelector('fieldset').disabled = false;(form.querySelector('[aria-invalid]:not(:disabled)') ?? summary).focus();
        } catch (error) { summary.textContent = error.message === 'Failed to fetch' ? 'Unable to confirm the save. Check your connection and review the record before retrying.' : error.message;summary.hidden = false;summary.focus(); }
        finally {
            pending = false;drawer.setAttribute('aria-busy','false');form.querySelector('fieldset').disabled = false;
            drawer.querySelectorAll('[data-dialog-close]').forEach((button) => { button.disabled = false; });submit.disabled = form.hidden;submit.textContent = label;
        }
    });
    if (root.dataset.constructionAutoOpen) open(null,root.dataset.constructionAutoOpen,root.dataset.constructionAutoEdit === '1');
});
