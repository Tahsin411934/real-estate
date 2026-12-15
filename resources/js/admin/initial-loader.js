export function finishPageLoading(tableId) {
    if (document.body.dataset.initialTable !== tableId) return;

    delete document.body.dataset.initialTable;
    document.querySelector('[data-admin-loader]')?.setAttribute('hidden', '');
}

export function createInitialLoader(region, tableId) {
    const content = region.querySelector('[data-load-content]');
    const error = region.querySelector('[data-load-error]');
    const errorMessage = error.querySelector('[data-load-error-message]');
    function startInitialLoad() {
        if (document.body.dataset.initialTable === tableId) {
            content.setAttribute('aria-busy', 'true');
        }
    }

    function finishInitialLoad() {
        content.removeAttribute('aria-busy');
        finishPageLoading(tableId);
    }

    function setError(message = '') {
        error.hidden = !message;
        errorMessage.textContent = message;
    }

    return { startInitialLoad, finishInitialLoad, setError };
}
