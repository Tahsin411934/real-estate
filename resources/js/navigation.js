import $ from 'jquery';

export function initializeNavigation() {
    $('[data-menu-root]').each(function bindMenu() {
        const root = $(this);
        const button = root.find('[data-menu-toggle]');
        const panel = root.find('[data-menu-panel]');
        let open = false;

        function setOpen(value) {
            open = value;
            panel.toggleClass('is-open', value);
            if (root.is('nav')) panel.toggleClass('hidden', !value);
            button.attr('aria-expanded', String(value));
            if (button.attr('aria-label')) {
                button.attr('aria-label', value ? 'Close navigation menu' : 'Open navigation menu');
            }
        }

        button.on('click', () => setOpen(!open));
        panel.on('click', 'a', () => setOpen(false));
        $(document).on('click', (event) => {
            if (open && !panel[0].contains(event.target) && !button[0].contains(event.target)) {
                setOpen(false);
            }
        });
        root.on('keydown', (event) => {
            if (open && event.key === 'Escape') {
                setOpen(false);
                button[0].focus();
            }
        });
    });

    $('[data-password-toggle]').on('click', function togglePassword() {
        const input = document.getElementById(this.getAttribute('aria-controls'));
        if (!input) return;
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        $(this).attr('aria-pressed', String(show));
        $(this).find('[data-password-icon="show"]').toggleClass('hidden', show);
        $(this).find('[data-password-icon="hide"]').toggleClass('hidden', !show);
        if (this.hasAttribute('aria-label')) this.setAttribute('aria-label', `${show ? 'Hide' : 'Show'} password`);
    });

    $('[data-dropdown]').each(function bindDropdown() {
        const dropdown = $(this);
        const trigger = dropdown.find('[data-dropdown-trigger] button').first();
        const panel = dropdown.find('[data-dropdown-panel]');

        function setOpen(open) {
            trigger.attr('aria-expanded', String(open));
            panel.prop('hidden', !open);
        }

        setOpen(false);
        trigger.on('click', () => setOpen(panel.prop('hidden')));
        dropdown.on('keydown', (event) => {
            if (event.key === 'Escape' && !panel.prop('hidden')) {
                setOpen(false);
                trigger[0].focus();
            }
        });
        $(document).on('click', (event) => {
            if (!dropdown[0].contains(event.target)) setOpen(false);
        });
    });

    $('[data-dismiss-after]').each(function dismissStatus() {
        window.setTimeout(() => { this.hidden = true; }, Number(this.dataset.dismissAfter));
    });
}
