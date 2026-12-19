export function initializeMemberEnrollment() {
    document.querySelectorAll('[data-member-enrollment]').forEach((root) => {
        const form = root.querySelector('[data-enrollment-form]');
        const button = form.querySelector('[data-enrollment-submit]');
        const summary = root.querySelector('[data-enrollment-errors]');
        let pending = false;
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (pending || !form.reportValidity()) return;
            pending = true;
            const label = button.textContent;
            button.disabled = true;
            button.textContent = 'Submitting your application…';
            form.setAttribute('aria-busy', 'true');
            summary.hidden = true;
            summary.replaceChildren();
            form.querySelectorAll('[data-enrollment-field-error]').forEach((node) => node.remove());
            form.querySelectorAll('[aria-invalid]').forEach((field) => {
                field.removeAttribute('aria-invalid');
                field.removeAttribute('aria-describedby');
            });
            try {
                const response = await fetch(form.action, {method: 'POST', body: new FormData(form), headers: {Accept: 'application/json'}, credentials: 'same-origin'});
                if (response.ok) {
                    const data = await response.json();
                    root.querySelector('[data-enrollment-success-message]').textContent = data.message;
                    form.reset();
                    form.hidden = true;
                    root.querySelector('[data-enrollment-success]').hidden = false;
                    root.querySelector('[data-enrollment-success-heading]').focus();
                    if (typeof window.Toastify === 'function') window.Toastify({text: 'Application received. Our team will be in touch.', duration: 6000, close: true, gravity: 'top', position: 'right', escapeMarkup: true, style: {background: '#102b50'}}).showToast();
                    return;
                }
                if (response.status === 422) {
                    const data = await response.json();
                    for (const [name, messages] of Object.entries(data.errors ?? {})) {
                        const field = form.elements.namedItem(name);
                        const message = document.createElement('p');
                        message.textContent = messages[0];
                        summary.append(message);
                        if (!field?.closest('.join-field')) continue;
                        const inline = document.createElement('p');
                        inline.textContent = messages[0];
                        inline.className = 'join-field-error';
                        inline.dataset.enrollmentFieldError = '';
                        inline.id = `${field.id}-error`;
                        field.setAttribute('aria-invalid', 'true');
                        field.setAttribute('aria-describedby', inline.id);
                        field.closest('.join-field').append(inline);
                    }
                } else {
                    summary.textContent = response.status === 429 ? 'Please wait a minute before trying again.' : response.status === 419
                        ? 'Your session has expired. Refresh the page and try again.' : 'We could not confirm your application. Your details are still here. Please try again or call 01711-796046.';
                }
                summary.hidden = false;
                (form.querySelector('[aria-invalid]') ?? summary).focus();
            } catch {
                summary.textContent = 'We could not connect. Your details are still here. Check your connection and try again.';
                summary.hidden = false;
                summary.focus();
            } finally {
                pending = false;
                button.disabled = false;
                button.textContent = label;
                form.removeAttribute('aria-busy');
            }
        });
    });
}
