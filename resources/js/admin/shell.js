import $ from 'jquery';

export function initializeAdminShell() {
    const shell = $('[data-admin-shell]');
    if (!shell.length) return;

    const sidebar = shell.find('#admin-sidebar');
    const overlay = shell.find('[data-sidebar-overlay]');
    const toggle = shell.find('[data-sidebar-toggle]');
    const collapse = shell.find('[data-sidebar-collapse]');
    const search = shell.find('#admin-menu-search');
    const scrollArea = sidebar.find('[data-sidebar-scroll]')[0];
    const storageKey = shell[0].dataset.sidebarStorage;
    const groups = sidebar.find('[data-sidebar-group]');
    const desktop = window.matchMedia('(min-width: 64rem)');
    let mobileOpen = false;
    let saved = {};

    try {
        saved = JSON.parse(window.sessionStorage.getItem(storageKey) ?? '{}') ?? {};
    } catch {}

    let compact = saved.compact === true;
    let scrollTop = Number.isFinite(saved.scrollTop) ? saved.scrollTop : 0;
    const collapsedGroups = new Set(Array.isArray(saved.collapsedGroups) ? saved.collapsedGroups : []);
    const expandedGroups = new Set(Array.isArray(saved.expandedGroups) ? saved.expandedGroups : []);
    groups.filter('[data-sidebar-default-collapsed]').each(function defaultCollapsed() {
        if (!expandedGroups.has(this.dataset.sidebarGroup)) collapsedGroups.add(this.dataset.sidebarGroup);
    });

    function saveSidebar() {
        try {
            window.sessionStorage.setItem(storageKey, JSON.stringify({
                compact,
                scrollTop,
                collapsedGroups: [...collapsedGroups],
                expandedGroups: [...expandedGroups],
            }));
        } catch {}
    }

    function restoreScroll() {
        if (desktop.matches || mobileOpen) scrollArea.scrollTop = scrollTop;
    }

    function renderMobileToggle() {
        const label = mobileOpen ? 'Close sidebar' : 'Open sidebar';
        toggle.attr({ 'aria-expanded': String(mobileOpen), 'aria-label': label, title: label });
        toggle.find('[data-sidebar-mobile-icon="open"]').toggleClass('hidden', mobileOpen);
        toggle.find('[data-sidebar-mobile-icon="close"]').toggleClass('hidden', !mobileOpen);
    }

    function setMobileOpen(open, restoreFocus = true) {
        if (mobileOpen === open) return;
        mobileOpen = open;
        sidebar.toggleClass('max-lg:flex', open);
        overlay.toggleClass('hidden', !open).attr('aria-hidden', String(!open));
        shell.find('[data-admin-body]').prop('inert', open);
        renderMobileToggle();
        if (open) restoreScroll();
        if (!restoreFocus) return;
        (open ? sidebar.find('[data-sidebar-close]')[0] : toggle[0])?.focus();
    }

    function filterMenu() {
        const query = String(search.val()).trim().toLowerCase();

        groups.each(function filterGroup() {
            const group = $(this);
            const labelMatch = String(this.dataset.sidebarGroup).toLowerCase().includes(query);
            let matched = false;

            group.find('[data-sidebar-item]').each(function filterItem() {
                const visible = labelMatch || this.dataset.sidebarItem.toLowerCase().includes(query);
                this.hidden = !visible;
                matched ||= visible;
            });

            this.hidden = !matched;
            const button = group.find('[data-sidebar-group-toggle]');
            const expanded = !collapsedGroups.has(this.dataset.sidebarGroup) || Boolean(query) || (desktop.matches && compact);
            button.attr('aria-expanded', String(expanded));
            group.find('[data-sidebar-chevron]').toggleClass('rotate-180', expanded);
            group.find('[data-sidebar-group-body]').prop('hidden', !expanded);
        });
    }

    function toggleGroup() {
        const key = this.closest('[data-sidebar-group]').dataset.sidebarGroup;
        if (collapsedGroups.has(key)) { collapsedGroups.delete(key); expandedGroups.add(key); }
        else { collapsedGroups.add(key); expandedGroups.delete(key); }
        filterMenu();
        saveSidebar();
    }

    function renderCompact() {
        document.documentElement.dataset.adminSidebarCompact = String(compact);
        const label = compact ? 'Expand sidebar' : 'Collapse sidebar';
        collapse.attr({ 'aria-expanded': String(!compact), 'aria-label': label, title: label });
    }

    function toggleCompact() {
        compact = !compact;
        renderCompact();
        search.val('');
        filterMenu();
        saveSidebar();
    }

    function handleKeys(event) {
        if (!mobileOpen) return;
        if (event.key === 'Escape') {
            setMobileOpen(false);
            return;
        }
        if (event.key !== 'Tab') return;
        const controls = sidebar.find('a[href], button, input, select, textarea').filter(':visible').not(':disabled').get();
        const first = controls[0], last = controls.at(-1);
        const active = document.activeElement;
        if (!first || (sidebar[0].contains(active) && active !== (event.shiftKey ? first : last))) return;
        event.preventDefault();
        (event.shiftKey ? last : first).focus();
    }

    toggle.on('click', () => setMobileOpen(!mobileOpen));
    overlay.add(sidebar.find('[data-sidebar-close]')).on('click', () => setMobileOpen(false));
    collapse.on('click', toggleCompact);
    search.on('input', () => {
        filterMenu();
        if (!String(search.val()).trim()) restoreScroll();
    });
    groups.on('click', '[data-sidebar-group-toggle]', toggleGroup);
    $(document).on('keydown.adminSidebar', handleKeys);
    $(desktop).on('change', () => {
        const focused = document.activeElement;
        if (desktop.matches) {
            setMobileOpen(false, false);
            if (focused === toggle[0] || focused === sidebar.find('[data-sidebar-close]')[0]) collapse[0]?.focus();
        } else if (focused === collapse[0] || sidebar[0].contains(focused)) toggle[0]?.focus();
        renderMobileToggle();
        filterMenu();
        restoreScroll();
    });
    $(scrollArea).on('scroll', () => {
        if ((!desktop.matches && !mobileOpen) || String(search.val()).trim()) return;
        scrollTop = scrollArea.scrollTop;
        saveSidebar();
    });
    $(window).on('pagehide.adminSidebar', () => {
        if ((desktop.matches || mobileOpen) && !String(search.val()).trim()) {
            scrollTop = scrollArea.scrollTop;
        }
        saveSidebar();
    });
    renderCompact();
    renderMobileToggle();
    filterMenu();
    restoreScroll();
}
