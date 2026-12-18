import './bootstrap';
import { initializePropertyPricing } from './property-pricing';
import { initializeHeroVideo } from './hero-video';
import { initializeContactForm } from './contact-form';
import $ from 'jquery';

import { initializeAdminShell } from './admin/shell';
import { initializeDialogs } from './admin/drawer';
import { initializeNavigation } from './navigation';
import { initializeProjectEditor } from '../../Modules/Projects/resources/assets/js/project-editor';
import { initializeInventoryEditor } from '../../Modules/Projects/resources/assets/js/inventory-editor';
import { initializeBuildingCreate } from '../../Modules/Projects/resources/assets/js/building-create';
import { initializeMemberEditor } from './admin/member-editor';
import { initializeBookingEditor } from './admin/booking-editor';
import { initializeAgreementForm } from './admin/agreement-form';
import { initializeInstallmentEditor } from './admin/installment-editor';
import { initializePaymentActions } from './admin/payment-actions';
import { initializeOwnershipEditor } from './admin/ownership-editor';
import { createInitialLoader } from './admin/initial-loader';

initializeAdminShell();
initializePropertyPricing();
initializeHeroVideo();
initializeContactForm();
initializeDialogs();
initializeNavigation();
initializeProjectEditor();
initializeInventoryEditor();
initializeBuildingCreate();
initializeMemberEditor();
initializeBookingEditor();
initializeAgreementForm();
initializeInstallmentEditor();
initializePaymentActions();
initializeOwnershipEditor();
const ledgerFilters = $('[data-ledger-filters]');
if (ledgerFilters.length) {
    import('./admin/ledger-filters').then(({ initializeLedgerFilters }) => initializeLedgerFilters(ledgerFilters))
        .catch(() => ledgerFilters.find('[data-ledger-filter-error]').text('Unable to load member search. Refresh the page.').prop('hidden', false));
}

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

document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-promo-video]');
    if (!button) return;
    const frame = document.createElement('iframe');
    frame.src = 'https://www.youtube-nocookie.com/embed/' + button.dataset.promoVideo + '?autoplay=1&rel=0';
    frame.title = 'BuildSelf promotional video';
    frame.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
    frame.allowFullscreen = true;
    frame.referrerPolicy = 'strict-origin-when-cross-origin';
    button.replaceWith(frame);
    frame.focus();
});

document.querySelectorAll('.home-faq-item').forEach((item) => {
    const summary = item.querySelector('summary');
    item.addEventListener('toggle', () => summary.setAttribute('aria-expanded', String(item.open)));
});
