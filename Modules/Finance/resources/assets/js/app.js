import $ from 'jquery';
import { initializeInstallmentEditor } from './installment-editor';
import { initializePaymentActions } from './payment-actions';
initializeInstallmentEditor();
initializePaymentActions();
const ledgerFilters = $('[data-ledger-filters]');
if (ledgerFilters.length) {
    import('./ledger-filters').then(({ initializeLedgerFilters }) => initializeLedgerFilters(ledgerFilters))
        .catch(() => ledgerFilters.find('[data-ledger-filter-error]').text('Unable to load member search. Refresh the page.').prop('hidden', false));
}
