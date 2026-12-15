import $ from 'jquery';

export function initializeDialogs() {
    $('[data-dialog]').each(function bindDialog() {
        const dialog = this;
        const $dialog = $(dialog);

        function requestClose() {
            if (dialog.getAttribute('aria-busy') !== 'true') dialog.close();
        }

        $dialog.on('click', '[data-dialog-close]', requestClose);
        $dialog.on('click', (event) => { if (event.target === dialog) requestClose(); });
        $dialog.on('cancel', (event) => {
            event.preventDefault();
            requestClose();
        });
        if (dialog.hasAttribute('data-dialog-show') && !dialog.open) dialog.showModal();
    });

    $('[data-dialog-open]').on('click', function openDialog() {
        const dialog = document.getElementById(this.dataset.dialogOpen);
        if (dialog && !dialog.open) dialog.showModal();
    });
}
