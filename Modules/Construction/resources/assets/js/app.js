async function resizedPhoto(file) {
    if (!window.createImageBitmap || !['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) return file;
    let bitmap;
    try {
        bitmap = await createImageBitmap(file);
        const scale = Math.min(1, 1600 / Math.max(bitmap.width, bitmap.height));
        const canvas = document.createElement('canvas');
        canvas.width = Math.max(1, Math.round(bitmap.width * scale));
        canvas.height = Math.max(1, Math.round(bitmap.height * scale));
        const context = canvas.getContext('2d');
        if (!context) return file;
        context.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
        const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/webp', .82));
        if (!blob || blob.size >= file.size) return file;
        const extension = blob.type === 'image/webp' ? 'webp' : 'png';
        return new File([blob], `site-photo.${extension}`, {type: blob.type});
    } catch { return file; }
    finally { bitmap?.close(); }
}

document.querySelectorAll('[data-construction-editor]').forEach((form) => {
    const project = form.querySelector('[data-construction-project]');
    const milestone = form.querySelector('[data-construction-milestone]');
    const visibility = form.querySelector('[data-construction-visibility]');
    const publishIds = JSON.parse(form.dataset.publishProjects);
    const photos = form.querySelector('[data-construction-photos]');
    const preview = form.querySelector('[data-construction-preview]');
    const summary = form.querySelector('[data-construction-errors]');
    const button = form.querySelector('[data-construction-submit]');
    let pending = false;
    let urls = [];
    function projectChanged() {
        const canPublish = publishIds.includes(Number(project.value));
        visibility.querySelector('[value="1"]').disabled = !canPublish;
        if (!canPublish) visibility.value = '0';
        if (!milestone) return;
        [...milestone.options].forEach((option) => {
            if (!option.value) return;
            const available = option.dataset.project === project.value;
            option.hidden = !available;
            option.disabled = !available;
        });
        if (milestone.selectedOptions[0]?.disabled) milestone.value = '';
    }
    project.addEventListener('change', projectChanged);
    projectChanged();
    photos?.addEventListener('change', () => {
        urls.forEach((url) => URL.revokeObjectURL(url));urls = [];
        preview.replaceChildren();
        [...photos.files].slice(0, 8).forEach((file) => {
            if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) return;
            const image = document.createElement('img');
            image.src = URL.createObjectURL(file);urls.push(image.src);
            image.alt = 'New site photo preview';image.className = 'aspect-4/3 w-full rounded-lg object-cover';
            preview.append(image);
        });
    });
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (pending || !form.reportValidity()) return;
        pending = true;
        const label = button.textContent;
        button.disabled = true;button.textContent = 'Preparing & saving…';form.setAttribute('aria-busy', 'true');
        summary.hidden = true;summary.textContent = '';
        form.querySelectorAll('[aria-invalid]').forEach((field) => field.removeAttribute('aria-invalid'));
        try {
            const data = new FormData(form);
            if (photos) {
                const files = [...photos.files];
                const removed = form.querySelectorAll('[name="remove_images[]"]:checked').length;
                if (files.length + Number(form.dataset.existingImages) - removed > 8) throw new Error('Keep a maximum of 8 photos, including existing photos.');
                data.delete('images[]');
                for (const file of files) data.append('images[]', await resizedPhoto(file));
            }
            const response = await fetch(form.action, {method: 'POST', body: data, headers: {Accept:'application/json'}, credentials:'same-origin'});
            const result = await response.json().catch(() => ({}));
            if (response.ok) { window.location.assign(result.redirect);return; }
            if (response.status === 422 && result.errors) {
                Object.entries(result.errors).forEach(([name, messages]) => {
                    const item = document.createElement('p');item.textContent = messages[0];summary.append(item);
                    const field = form.elements.namedItem(name) ?? form.elements.namedItem(name.split('.')[0] + '[]');
                    if (field instanceof HTMLElement) field.setAttribute('aria-invalid','true');
                });
            } else summary.textContent = response.status === 413 ? 'These photos exceed the server upload limit. Choose fewer or smaller photos.'
                : response.status === 419 ? 'Your session expired. Refresh the page and try again.'
                    : result.message || 'Unable to save. Your entries are still here; please try again.';
            summary.hidden = false;(form.querySelector('[aria-invalid]') ?? summary).focus();
        } catch (error) {
            summary.textContent = error.message === 'Failed to fetch' ? 'Unable to connect. Check your connection and try again.' : error.message;
            summary.hidden = false;summary.focus();
        } finally {
            pending = false;button.disabled = false;button.textContent = label;form.removeAttribute('aria-busy');
        }
    });
});
