import './bootstrap';
import $ from 'jquery';
import { initializeAdminShell } from './admin/shell';
import { initializeDialogs } from './admin/drawer';
import { initializeNavigation } from './navigation';
import { createInitialLoader } from './admin/initial-loader';
import '../../Modules/Projects/resources/assets/js/app';
import '../../Modules/AccessControl/resources/assets/js/app';
import '../../Modules/Members/resources/assets/js/app';
import '../../Modules/Sales/resources/assets/js/app';
import '../../Modules/Finance/resources/assets/js/app';
import '../../Modules/Ownership/resources/assets/js/app';
import '../../Modules/Materials/resources/assets/js/app';
import '../../Modules/Construction/resources/assets/js/app';
import '../../Modules/Dashboard/resources/assets/js/app';
import '../../Modules/Website/resources/assets/js/app';
initializeAdminShell();
initializeDialogs();
initializeNavigation();
$(document).on('submit', '[data-confirm-delete]', function confirmDelete(event) {
    if (!window.confirm('Delete this record?')) event.preventDefault();
});

if (document.querySelector('[data-admin-table]')) {
    import('./admin/data-table').then(({ initializeAdminTables }) => initializeAdminTables())
        .catch(function showTableStartupError() {
            document.querySelectorAll('[data-admin-table]').forEach((table) => {
                const region = table.closest('[data-admin-table-region]');
                const loader = createInitialLoader(region, table.id);
                loader.setError('Unable to start the table. Refresh the page to try again.');
                region.querySelector('[data-table-retry]').hidden = true;
                loader.finishInitialLoad();
            });
        });
}
