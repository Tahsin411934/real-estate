document.querySelectorAll('[data-project-team]').forEach(root => {
    const drawer=root.querySelector('#team-drawer');const form=root.querySelector('#project-team-form');
    const save=root.querySelector('[data-team-save]');const error=root.querySelector('[data-team-error]');const loading=root.querySelector('[data-team-loading]');
    const notice=root.querySelector('[data-team-notice]');let request;let opener;let updateUrl='';let version;let saving=false;
    async function open(button,url='') {
        if(saving)return;
        request?.abort();request=new AbortController();const active=request;opener=button;updateUrl=url;version=undefined;
        form.reset();error.hidden=true;notice.hidden=true;loading.hidden=!url;form.hidden=Boolean(url);save.disabled=Boolean(url);
        form.querySelectorAll('[type="password"]').forEach(input=>{input.required=!url;});
        root.querySelector('[data-team-title]').textContent=`${url ? 'Edit' : 'Add'} project ${root.dataset.kind==='users' ? 'user' : 'role'}`;
        drawer.showModal();if(!url){form.elements.name.focus();return;}
        try {
            const response=await fetch(url,{headers:{Accept:'application/json'},credentials:'same-origin',signal:request.signal});
            if(!response.ok)throw new Error('Unable to load this record. Close and try again.');
            const result=await response.json();if(!drawer.open || request!==active)return;
            for(const [name,value] of Object.entries(result.data)) {
                if(Array.isArray(value))form.querySelectorAll(`input[name="${name}[]"]`).forEach(input=>{input.checked=value.includes(Number(input.value));});
                else {const input=form.elements.namedItem(name);if(input instanceof HTMLElement)input.value=typeof value==='boolean' ? (value ? '1' : '0') : value ?? '';}
            }
            updateUrl=result.update_url;version=result.version;form.hidden=false;save.disabled=false;form.elements.name.focus();
        } catch(failure){if(failure.name!=='AbortError'){error.textContent=failure.message;error.hidden=false;}}
        finally{if(request===active)loading.hidden=true;}
    }
    root.querySelector('[data-team-add]').addEventListener('click',event=>open(event.currentTarget));
    root.addEventListener('click',event=>{const button=event.target.closest('[data-action-edit][aria-controls="team-drawer"]');if(button)open(button,button.dataset.actionEdit);});
    drawer.addEventListener('close',()=>{request?.abort();opener?.focus();});drawer.addEventListener('cancel',event=>{if(saving)event.preventDefault();});
    form.addEventListener('submit',async event=>{
        event.preventDefault();if(saving || form.hidden || !form.reportValidity())return;
        const data=Object.fromEntries(new FormData(form));
        for(const name of ['permissions','roles']) {
            if(form.querySelector(`input[name="${name}[]"]`))data[name]=[...form.querySelectorAll(`input[name="${name}[]"]:checked`)].map(input=>Number(input.value));
            delete data[name+'[]'];
        }
        if(version)data.version=version;saving=true;error.hidden=true;drawer.setAttribute('aria-busy','true');
        form.querySelector('fieldset').disabled=true;save.disabled=true;save.textContent='Saving…';drawer.querySelectorAll('[data-dialog-close]').forEach(button=>{button.disabled=true;});
        try {
            const response=await fetch(updateUrl || root.dataset.storeUrl,{method:updateUrl ? 'PATCH' : 'POST',body:JSON.stringify(data),credentials:'same-origin',headers:{'Content-Type':'application/json',Accept:'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content}});
            const result=await response.json().catch(()=>null);
            if(!response.ok)throw new Error(result?.errors ? Object.values(result.errors).flat().join(' ') : result?.message || 'Unable to save. Please retry.');
            drawer.close();notice.textContent=result.message;notice.hidden=false;
            try {const {reloadAdminTable}=await import('../../../../../resources/js/admin/data-table');reloadAdminTable('project-team-table');}
            catch {notice.textContent+=' Refresh the page to update the table.';}
        } catch(failure){error.textContent=failure.message;error.hidden=false;error.focus();}
        finally {saving=false;drawer.setAttribute('aria-busy','false');form.querySelector('fieldset').disabled=false;save.disabled=false;save.textContent='Save';drawer.querySelectorAll('[data-dialog-close]').forEach(button=>{button.disabled=false;});}
    });
});
