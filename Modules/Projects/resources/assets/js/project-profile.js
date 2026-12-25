export function initializeProjectProfile() {
    const root = document.querySelector('[data-project-profile]');
    const form = root?.querySelector('[data-profile-form]');
    const edit = root?.querySelector('[data-profile-edit]');
    if (!form || !edit || root.dataset.profileBound) return;
    root.dataset.profileBound = '1';
    const fields = form.querySelector('[data-profile-fields]');
    const actions = form.querySelector('[data-profile-actions]');
    const cancel = form.querySelector('[data-profile-cancel]');
    const save = form.querySelector('[data-profile-save]');
    const error = root.querySelector('[data-profile-error]');
    const notice = root.querySelector('[data-project-notice]');
    const files = form.elements.namedItem('images[]');
    const gallery = form.querySelector('[data-gallery-preview]');
    let editing = false;
    let busy = false;
    let record;
    let urls = [];

    function clearErrors() {
        error.hidden = true;
        form.querySelectorAll('[data-project-error]').forEach(node => { node.textContent = ''; node.hidden = true; });
        form.querySelectorAll('[aria-invalid]').forEach(node => node.removeAttribute('aria-invalid'));
    }
    function setState() {
        fields.disabled = busy || !editing;
        edit.disabled = busy || editing;
        edit.setAttribute('aria-expanded', String(editing));
        actions.hidden = !editing;
        cancel.disabled = busy;
        save.disabled = busy;
        save.textContent = busy ? 'Saving…' : 'Save changes';
        form.setAttribute('aria-busy', String(busy));
    }
    function clearUrls() { urls.forEach(url => URL.revokeObjectURL(url)); urls = []; }
    function renderGallery(selection = '') {
        clearUrls(); gallery.replaceChildren();
        const images = (record?.images || []).map(image => ({...image, value:`existing:${image.id}`}));
        [...files.files].forEach((file,index) => {
            const url = URL.createObjectURL(file);urls.push(url);
            images.push({url,alt:file.name,value:`new:${index}`});
        });
        for (const image of images) {
            const item = document.createElement('li');item.className = 'overflow-hidden rounded-lg border border-slate-200';
            const label = document.createElement('label');label.className = 'block';
            const photo = document.createElement('img');photo.src = image.url;photo.alt = image.alt || '';photo.className = 'aspect-video w-full bg-slate-100 object-cover';photo.loading = 'lazy';
            const caption = document.createElement('span');caption.className = 'flex items-center gap-2 px-2 py-2 text-xs font-semibold';
            const radio = document.createElement('input');radio.type = 'radio';radio.name = 'cover';radio.value = image.value;
            radio.checked = selection ? selection === image.value : Boolean(image.cover);
            caption.append(radio,document.createTextNode('Main image'));label.append(photo,caption);item.append(label);gallery.append(item);
        }
    }
    function populate() {
        for (const [name,value] of Object.entries(record.data)) {
            const input = form.elements.namedItem(name);
            if (!(input instanceof HTMLElement)) continue;
            if (input.type === 'checkbox') input.checked = Boolean(value);
            else input.value = value ?? '';
        }
        files.value = '';renderGallery();
    }
    edit.addEventListener('click', async () => {
        if (busy || editing) return;
        clearErrors();notice.hidden = true;busy = true;setState();
        try {
            const response = await fetch(form.dataset.editUrl,{headers:{Accept:'application/json'},credentials:'same-origin'});
            if (!response.ok) throw new Error('Unable to load the current project. Please try again.');
            record = await response.json();
            if (!root.isConnected) return;
            populate();editing = true;
        } catch (failure) { error.textContent = failure.message;error.hidden = false; }
        finally {
            busy = false;setState();
            if (editing) {
                const target = new URLSearchParams(location.search).get('focus') === 'photo' ? files : form.elements.namedItem('name');
                target.focus();
                if (target === files) target.scrollIntoView({block:'center',behavior:'smooth'});
            }
        }
    });
    cancel.addEventListener('click', () => {
        if (busy) return;
        clearErrors();populate();editing = false;setState();edit.focus();
    });
    files.addEventListener('change', () => renderGallery(form.querySelector('[name="cover"]:checked')?.value));
    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (!editing || busy) return;
        clearErrors();const data = new FormData(form);
        data.set('_method','PATCH');data.set('version',record.version);data.set('publish',form.elements.namedItem('publish').checked ? '1' : '0');
        if (!files.files.length) data.delete('images[]');
        busy = true;setState();
        try {
            const response = await fetch(form.dataset.saveUrl,{method:'POST',body:data,headers:{Accept:'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content},credentials:'same-origin'});
            const result = await response.json().catch(() => null);
            if (!response.ok) {
                for (const [name,messages] of Object.entries(result?.errors || {})) {
                    const key = name.startsWith('images.') ? 'images' : name;
                    const input = form.elements.namedItem(key === 'images' ? 'images[]' : key);
                    if (input instanceof HTMLElement) input.setAttribute('aria-invalid','true');
                    form.querySelectorAll('[data-project-error]').forEach(node => { if (node.dataset.projectError === key) { node.textContent = messages[0];node.hidden = false; } });
                }
                throw new Error(result?.message || 'Unable to save. Review the fields and try again.');
            }
            // The write has committed. Never offer a duplicate upload if the following refresh fails.
            editing = false;clearUrls();setState();
            try {
                const refreshed = await fetch(location.href,{headers:{Accept:'text/html'},credentials:'same-origin'});
                if (!refreshed.ok) throw new Error('Refresh failed');
                const html = new DOMParser().parseFromString(await refreshed.text(),'text/html');
                const updated = html.querySelector('[data-project-profile]');
                if (!updated?.querySelector('[data-profile-form]')) throw new Error('Profile unavailable');
                root.replaceWith(updated);initializeProjectProfile();
                const projectCard = document.querySelector('[aria-label="Active project"]');
                const refreshedCard = html.querySelector('[aria-label="Active project"]');
                if (projectCard && refreshedCard) projectCard.replaceWith(refreshedCard);
                const saved = updated.querySelector('[data-project-notice]');saved.textContent = result?.message || 'Project updated.';saved.hidden = false;
                return;
            } catch {
                notice.textContent = 'Project saved. Refresh this page to load the updated details.';notice.hidden = false;
            }
        } catch (failure) { error.textContent = failure.message || 'Unable to save. Please try again.';error.hidden = false;error.focus(); }
        finally { busy = false;setState(); }
    });
    const params = new URL(location.href);
    if (params.searchParams.get('edit') === '1') {
        params.searchParams.delete('edit');
        history.replaceState(null, '', params);
        edit.click();
    }
}
