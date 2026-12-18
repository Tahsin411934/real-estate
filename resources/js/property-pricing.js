import $ from 'jquery';

export function initializePropertyPricing() {
    $(document).on('input', '[data-unit-field="area_sqft"], [data-unit-field="price_per_sqft"], [data-inventory-editor] [name="area_sqft"], [data-inventory-editor] [name="price_per_sqft"]', function () {
        const root = $(this).closest('tr').length ? $(this).closest('tr') : $(this).closest('form');
        if (root.find('[name="type"]').val() === 'land') return;
        const area = root.find('[data-unit-field="area_sqft"], [name="area_sqft"]').val();
        const rate = root.find('[data-unit-field="price_per_sqft"], [name="price_per_sqft"]').val();
        if (area !== '' && rate !== '' && Number.isFinite(Number(area)) && Number.isFinite(Number(rate))) {
            root.find('[data-unit-field="asking_price"], [name="asking_price"]').val((Number(area) * Number(rate)).toFixed(2));
        }
    });
}
