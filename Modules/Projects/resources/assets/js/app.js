import { initializeProjectEditor } from './project-editor';
import { initializeProjectProfile } from './project-profile';
import { initializeInventoryEditor } from './inventory-editor';
import { initializeBuildingCreate } from './building-create';
import { initializePropertyPricing } from './property-pricing';
import { initializeSubscriptionPlans } from './subscription-plans';
initializeProjectEditor();
initializeProjectProfile();
initializeInventoryEditor();
initializeBuildingCreate();
initializePropertyPricing();
initializeSubscriptionPlans();
document.querySelectorAll('[data-platform-project-select]').forEach(select => {
    select.addEventListener('change', () => select.form.requestSubmit());
});
