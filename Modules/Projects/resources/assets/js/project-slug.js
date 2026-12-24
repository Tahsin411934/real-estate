export function initializeProjectSlug() {
    const form = document.getElementById('tenant-project-form');
    const name = form?.querySelector('[name="name"]');
    const slug = form?.querySelector('[name="slug"]');
    if (!name || !slug) return;

    const generate = () => {
        const value = name.value.normalize('NFKD').replace(/[\u0300-\u036f]/g, '')
            .toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '')
            .slice(0, slug.maxLength).replace(/-+$/g, '');
        return value === 'create' ? 'create-project' : value;
    };
    let customized = Boolean(slug.value && slug.value !== generate());
    name.addEventListener('input', () => { if (!customized) slug.value = generate(); });
    slug.addEventListener('input', () => { customized = Boolean(slug.value && slug.value !== generate()); });
    if (!slug.value) slug.value = generate();
}
