import $ from 'jquery';

export function initializeContactForm() {
    $('[data-contact-form]').each(function () {
        const form = this;
        const button = form.querySelector('[type="submit"]');
        const originalLabel = button.innerHTML;
        const toast = document.querySelector('[data-contact-toast]');
        let timer;
        let pending = false;

        function notify(message, error = false) {
            if (typeof window.Toastify === 'function') {
                window.Toastify({
                    text: message,
                    duration: error ? 10000 : 7000,
                    close: true,
                    gravity: 'top',
                    position: 'right',
                    stopOnFocus: true,
                    escapeMarkup: true,
                    ariaLive: error ? 'assertive' : 'polite',
                    className: error ? 'buildself-toast is-error' : 'buildself-toast',
                    style: { background: '#102b50' },
                }).showToast();
                return;
            }
            clearTimeout(timer);
            toast.querySelector('[data-contact-toast-message]').textContent = message;
            toast.classList.toggle('is-error', error);
            toast.hidden = false;
            timer = setTimeout(() => { toast.hidden = true; }, error ? 10000 : 7000);
        }

        toast.querySelector('[data-contact-toast-close]').addEventListener('click', () => {
            clearTimeout(timer);
            toast.hidden = true;
        });

        $(form).on('submit', function (event) {
            event.preventDefault();
            if (pending || !form.reportValidity()) return;
            pending = true;
            button.disabled = true;
            button.textContent = 'Sending…';
            form.setAttribute('aria-busy', 'true');
            form.querySelectorAll('.contact-field-error').forEach((node) => node.remove());
            form.querySelectorAll('[aria-invalid]').forEach((field) => {
                field.removeAttribute('aria-invalid');
                field.removeAttribute('aria-describedby');
            });
            document.querySelectorAll('.contact-success, .contact-error-summary').forEach((node) => node.remove());

            $.ajax({
                url: form.action,
                method: 'POST',
                data: $(form).serialize(),
                headers: { Accept: 'application/json' },
                dataType: 'json',
            }).done((data) => {
                form.reset();
                notify(data.message);
            }).fail((xhr) => {
                if (xhr.status === 422) {
                    Object.entries(xhr.responseJSON?.errors || {}).forEach(([name, messages]) => {
                        const field = form.elements.namedItem(name);
                        if (!field || !field.closest('.contact-field')) return;
                        const error = document.createElement('p');
                        error.className = 'contact-field-error';
                        error.id = field.id + '-error';
                        error.textContent = messages[0];
                        field.setAttribute('aria-invalid', 'true');
                        field.setAttribute('aria-describedby', error.id);
                        field.after(error);
                    });
                    form.querySelector('[aria-invalid]')?.focus();
                    notify('Please check the highlighted fields.', true);
                } else if (xhr.status === 429) {
                    notify('Too many attempts. Please wait a minute before submitting again.', true);
                } else if (xhr.status === 419) {
                    notify('Your session has expired. Refresh the page and try again.', true);
                } else {
                    notify('Unable to confirm submission. Please keep your details and contact our team if this continues.', true);
                }
            }).always(() => {
                pending = false;
                button.disabled = false;
                button.innerHTML = originalLabel;
                form.removeAttribute('aria-busy');
            });
        });
    });
}
