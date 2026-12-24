import { initializeProjectEditor } from './project-editor';
import { initializeProjectProfile } from './project-profile';
import { initializeInventoryEditor } from './inventory-editor';
import { initializeBuildingCreate } from './building-create';
import { initializePropertyPricing } from './property-pricing';
import { initializeSubscriptionPlans } from './subscription-plans';
import { initializeProjectSlug } from './project-slug';
initializeProjectEditor();
initializeProjectProfile();
initializeInventoryEditor();
initializeBuildingCreate();
initializePropertyPricing();
initializeSubscriptionPlans();
initializeProjectSlug();
document.querySelectorAll('[data-platform-project-select]').forEach(select => {
    select.addEventListener('change', () => select.form.requestSubmit());
});
