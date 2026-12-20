import $ from 'jquery';

export function initializeInventoryEditor() {
    const root = $('[data-inventory-editor]');
    const drawer = root.find('#inventory-drawer')[0];
    if (!drawer) return;
    const form = root.find('#inventory-form')[0];
    const project = $(form.elements.namedItem('project_id'));
    const building = root.find('#inventory-building');
    const floor = root.find('#inventory-floor');
    const type = root.find('#inventory-type');
    const message = root.find('[data-inventory-error]');
    const submit = root.find('[data-inventory-submit]');
    const base = root[0].dataset.baseUrl;
    const recordLabel = root[0].dataset.kind === 'properties' ? 'Property' : 'Floor';
    let floors = [];
    let recordId;
    let version;
    let opener;
    let busy = false;
    let request;
    let optionsRequest;

    function error(text = '') {
        message.text(text).prop('hidden', !text);
    }

    function setBusy(value) {
        busy = value;
        $(drawer).attr('aria-busy', String(value));
        $(form).find('fieldset').prop('disabled', value);
        $(drawer).find('[data-dialog-close]').prop('disabled', value);
        submit.prop('disabled', value).text(value ? 'Please wait…' : 'Save');
    }

    function selectOptions(select, rows, label, placeholder) {
        select.empty().append(new Option(placeholder, ''));
        rows.forEach(row => select.append(new Option(row[label], row.id)));
    }

    function updateFloors() {
        selectOptions(floor, floors.filter(row => String(row.building_id) === building.val()), 'label', 'Choose floor');
    }

    function updateType() {
        const land = type.val() === 'land';
        root.find('[data-building-field], [data-floor-field], [data-flat-field]').prop('hidden', land);
        if (type.length) {
            floor.prop('required', !land).prop('disabled', land);
            root.find('[data-flat-field] input').prop('disabled', land);
        }
    }

    function loadOptions(projectId) {
        optionsRequest?.abort();
        floors = [];
        selectOptions(building, [], 'name', 'Choose building');
        updateFloors();
        if (!projectId || !building.length) return $.Deferred().resolve().promise();
        optionsRequest = $.getJSON(base + '/options', { project: projectId });
        return optionsRequest.then(function populateOptions(result) {
            floors = result.floors;
            selectOptions(building, result.buildings, 'name', 'Choose building');
        });
    }

    function reset(button) {
        opener = button;
        recordId = null;
        version = '';
        form.reset();
        project.prop('disabled', false);
        building.prop('disabled', false);
        type.prop('disabled', false);
        floors = [];
        selectOptions(building, [], 'name', 'Choose building');
        updateFloors();
        updateType();
        error();
        root.find('[data-inventory-notice]').prop('hidden', true);
        root.find('[data-inventory-title]').text('Add ' + recordLabel);
        setBusy(false);
        drawer.showModal();
    }

    function openCreate() {
        reset(this);
        if (project[0]?.dataset.fixedProject) {
            project.val(project[0].dataset.fixedProject);
            loadOptions(project.val()).fail(() => error('Unable to load this project’s buildings. Close and retry.'));
            $(form).find('input:visible, select:visible').first().trigger('focus');
        } else project.trigger('focus');
    }

    function openEdit() {
        reset(this);
        recordId = this.dataset.actionEdit.split('/').at(-2);
        root.find('[data-inventory-title]').text('Edit ' + recordLabel);
        setBusy(true);
        request = $.getJSON(this.dataset.actionEdit);
        request.done(function populate(result) {
            version = result.version;
            $(form).find('[name]').each(function setValue() { this.value = result.data[this.name] ?? ''; });
            loadOptions(result.data.project_id).done(function populateParents() {
                if (!drawer.open) return;
                const selectedFloor = floors.find(row => row.id === Number(result.data.building_floor_id));
                building.val(result.data.building_id ?? selectedFloor?.building_id ?? '');
                updateFloors();
                floor.val(result.data.building_floor_id ?? '');
                setBusy(false);
                updateType();
            }).fail(function optionsFailed(_, status) {
                if (status !== 'abort') {
                    setBusy(false);
                    submit.prop('disabled', true);
                    error('Unable to load parent records. Close and retry.');
                }
            });
        }).fail(function loadFailed(_, status) {
            if (status !== 'abort') {
                setBusy(false);
                submit.prop('disabled', true);
                error('Unable to load this record. Close and retry.');
            }
        });
    }

    function save(event) {
        event.preventDefault();
        if (busy) return;
        const fields = Object.fromEntries(new FormData(form));
        if (recordId) fields.version = version;
        error();
        setBusy(true);
        request = $.ajax({
            url: base + (recordId ? '/' + recordId : ''),
            method: recordId ? 'PATCH' : 'POST',
            data: JSON.stringify(fields),
            contentType: 'application/json',
            dataType: 'json',
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'), Accept: 'application/json' },
        }).done(function saved(result) {
            root.find('[data-inventory-notice]').text(result.message).prop('hidden', false);
            drawer.close();
            import('../../../../../resources/js/admin/data-table').then(({ reloadAdminTable }) => reloadAdminTable('inventory-table'));
        }).fail(function failed(response, status) {
            if (status === 'abort') return;
            const result = response.responseJSON;
            error(Object.values(result?.errors ?? {}).flat().join(' ') || result?.message || 'Unable to save. Try again.');
        }).always(function ready() {
            setBusy(false);
            updateType();
        });
    }

    project.on('change', function projectChanged() {
        setBusy(true);
        loadOptions(this.value).fail(function failed(_, status) {
            if (status !== 'abort') error('Unable to load buildings and floors.');
        }).always(function ready() { setBusy(false); updateType(); });
    });
    building.on('change', updateFloors);
    type.on('change', updateType);
    root.on('click', '[data-inventory-add]', openCreate);
    root.on('click', '[data-action-edit]', openEdit);
    $(form).on('submit', save);
    $(drawer).on('close', function closed() {
        request?.abort();
        optionsRequest?.abort();
        opener?.focus();
    });
}
