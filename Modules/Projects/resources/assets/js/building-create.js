import $ from 'jquery';

export function initializeBuildingCreate() {
    const form = $('[data-building-create]');
    if (!form.length) return;
    const templates = form.find('[data-unit-templates]');
    const preview = form.find('[data-building-preview]');
    const section = form.find('[data-building-preview-section]');
    const submit = form.find('[data-create-building-submit]');
    const message = form.find('[data-building-error]');
    const initial = form.find('[data-building-initial]').length ? JSON.parse(form.find('[data-building-initial]').text()) : null;
    const saveLabel = initial ? 'Save Changes' : 'Create Building';
    const fields = [
        ['code', 'Unit code', 'text', '', 40],
        ['area_sqft', 'Area (sq ft)', 'number', '0.01'],
        ['bedrooms', 'Bedrooms', 'number', '1'],
        ['bathrooms', 'Bathrooms', 'number', '1'],
        ['price_per_sqft', 'Rate / sq ft (BDT)', 'number', '0.01'],
        ['asking_price', 'Base price (BDT)', 'number', '0.01'],
        ['land_share_quantity', 'Land shares', 'number', '0.0001'],
    ];
    let floors = [];
    let saving = false;

    function showError(text = '') {
        message.text(text).prop('hidden', !text);
        if (text) message.trigger('focus');
    }

    function invalidatePreview() {
        if (initial) return;
        floors = [];
        preview.empty();
        section.prop('hidden', true);
        submit.prop('disabled', true);
    }

    function input(field, label, type, step, max, value, template = false) {
        const element = $('<input>', { type, value, 'aria-label': label })
            .attr('data-unit-field', field).addClass('project-form-input min-w-24');
        if (max) element.attr('maxlength', max);
        if (step) element.attr({ step, min: field === 'area_sqft' ? '0.01' : field === 'land_share_quantity' ? '0.0001' : '0' });
        if (['code', 'area_sqft'].includes(field) && !(initial && template)) element.prop('required', true);
        if (template) element.attr('data-generation-field', '');
        return element;
    }

    function addTemplate() {
        if (templates.children().length >= 12) return;
        const row = $('<tr>');
        const defaults = [String.fromCharCode(65 + templates.children().length), '', 3, 2, '', '', ''];
        fields.forEach(([field, label, type, step, max], index) => {
            row.append($('<td>').addClass('p-2').append(input(field, label, type, step, max, defaults[index], true)));
        });
        row.append($('<td>').addClass('p-2').append(
            $('<button>', { type: 'button', 'aria-label': 'Remove unit template', 'data-remove-template': '' })
                .addClass('row-action-btn text-red-700').append($('<i>').addClass('fa-solid fa-trash').attr('aria-hidden', 'true')),
        ));
        templates.append(row);
        invalidatePreview();
    }

    function values(row) {
        const result = {};
        row.find('[data-unit-field]').each(function readValue() {
            result[this.dataset.unitField] = this.value === '' ? null : this.value;
        });
        return result;
    }

    function generate() {
        showError();
        if (!form[0].reportValidity()) return;
        const start = Number(form.find('#create-start-level').val());
        const count = Number(form.find('#create-floor-count').val());
        const code = form.find('[name="code"]').val().trim();
        const units = templates.children().map(function templateValues() { return values($(this)); }).get();
        if (!units.length || start + count - 1 > 200 || units.some(unit => !unit.code || Number(unit.area_sqft) <= 0)) {
            showError('Choose at least one unit template and floor levels up to 200.');
            return;
        }
        if (new Set(units.map(unit => unit.code)).size !== units.length) {
            showError('Each unit template needs a different suffix.');
            return;
        }
        if (initial) {
            floors = readFloors();
            if (floors.some(floor => Number(floor.level) >= start && Number(floor.level) < start + count)) {
                showError('The generated range includes an existing floor. Choose unused levels.');
                return;
            }
        } else {
            invalidatePreview();
        }
        for (let index = 0; index < count; index++) {
            const level = start + index;
            floors.push({
                level, label: level === 0 ? 'Ground floor' : level < 0 ? 'Basement ' + Math.abs(level) : 'Floor ' + level,
                units: units.map(unit => ({ ...unit, code: code + '-' + level + '-' + unit.code })),
            });
        }
        renderPreview();
    }

    function renderPreview() {
        preview.empty();
        for (const [index, floor] of floors.entries()) {
            const group = $('<div>').attr('data-preview-floor', index);
            const label = $('<label>').addClass('mb-3 grid max-w-sm gap-1 text-sm font-semibold').text('Floor label · level ' + floor.level);
            label.append($('<input>', { value: floor.label, maxlength: 80, required: true })
                .attr('data-floor-label', '').addClass('project-form-input'));
            const table = $('<table>').addClass('w-full text-left text-sm');
            const heading = $('<tr>');
            fields.forEach(([, title]) => heading.append($('<th>').addClass('p-2 font-semibold').text(title)));
            table.append($('<thead>').addClass('bg-slate-50').append(heading));
            const body = $('<tbody>');
            floor.units.forEach(unit => {
                const row = $('<tr>').attr('data-preview-unit', '');
                if (unit.id) row.attr('data-unit-id', unit.id);
                if (unit.land_share_locked) row.attr('data-share-locked', '');
                fields.forEach(([field, title, type, step, max]) => {
                    const control = input(field, title, type, step, max, unit[field]);
                    if (field === 'land_share_quantity' && unit.land_share_locked) {
                        control.prop('readOnly', true).attr('title', 'Shares already allocated. Update the Land Share Registry.').addClass('bg-slate-100 text-slate-500');
                    }
                    row.append($('<td>').addClass('p-2').append(control));
                });
                if (!unit.id) {
                    row.append($('<td>').addClass('p-2').append(
                        $('<button>', { type: 'button', 'data-remove-floor-unit': '', 'aria-label': 'Remove flat' })
                            .addClass('row-action-btn text-red-700')
                            .append($('<i>').addClass('fa-solid fa-trash').attr('aria-hidden', 'true')),
                    ));
                } else {
                    row.append($('<td>'));
                }
                body.append(row);
            });
            heading.append($('<th>').addClass('p-2').text('Actions'));
            table.append(body);
            group.append(label, $('<div>').addClass('overflow-x-auto').append(table));
            group.append($('<button>', { type: 'button', 'data-add-floor-unit': index })
                .addClass('mt-3 rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold').text('Add flat to this floor'));
            preview.append(group);
        }
        form.find('[data-building-summary]').text('1 building · ' + floors.length + ' floors · ' + floors.reduce((sum, floor) => sum + floor.units.length, 0) + ' flats');
        section.prop('hidden', false);
        submit.prop('disabled', false);
    }

    function readFloors() {
        return preview.children().map(function readFloor(index) {
            const floor = {
                level: floors[index].level,
                label: $(this).find('[data-floor-label]').val(),
                units: $(this).find('[data-preview-unit]').map(function readUnit() {
                    const unit = values($(this));
                    if (this.dataset.unitId) unit.id = Number(this.dataset.unitId);
                    if (this.hasAttribute('data-share-locked')) unit.land_share_locked = true;
                    // Presentation-only locks are not submitted as inventory fields.
                    return unit;
                }).get(),
            };
            if (floors[index].id) floor.id = floors[index].id;
            return floor;
        }).get();
    }

    function save(event) {
        event.preventDefault();
        if (saving || (!initial && !floors.length)) return;
        showError();
        const data = {
            project_id: form.find('[name="project_id"]').val(),
            code: form.find('[name="code"]').val().trim(),
            name: form.find('[name="name"]').val().trim(),
            floors: readFloors().map(floor => ({ ...floor, units: floor.units.map(({ land_share_locked, ...unit }) => unit) })),
        };
        if (initial) data.version = initial.version;
        saving = true;
        form.find('[data-building-fields]').prop('disabled', true);
        form.find('[data-building-cancel]').attr({ 'aria-disabled': 'true', tabindex: '-1' });
        submit.prop('disabled', true).text('Saving…');
        $.ajax({
            url: form[0].dataset.storeUrl, method: initial ? 'PATCH' : 'POST', data: JSON.stringify(data),
            contentType: 'application/json', dataType: 'json',
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'), Accept: 'application/json' },
        }).done(function created(result) {
            window.location.assign(result.redirect);
        }).fail(function failed(response) {
            const result = response.responseJSON;
            showError(Object.values(result?.errors ?? {}).flat().join(' ') || result?.message || 'Unable to create building. Try again.');
            saving = false;
            form.find('[data-building-fields]').prop('disabled', false);
            form.find('[data-building-cancel]').removeAttr('aria-disabled tabindex');
            submit.prop('disabled', false).text(saveLabel);
        });
    }

    form.on('click', '[data-add-template]', addTemplate);
    form.on('click', '[data-remove-template]', function removeTemplate() {
        $(this).closest('tr').remove();
        invalidatePreview();
    });
    form.on('input change', '[data-generation-field]', invalidatePreview);
    form.on('click', '[data-generate-building]', generate);
    form.on('click', '[data-add-floor-unit]', function addFloorUnit() {
        floors = readFloors();
        const floor = floors[Number(this.dataset.addFloorUnit)];
        if (floor.units.length >= (initial ? 100 : 12)) {
            showError('The maximum number of flats for this floor has been reached.');
            return;
        }
        const codes = new Set(floors.flatMap(item => item.units.map(unit => unit.code)));
        const prefix = form.find('[name="code"]').val().trim() + '-' + floor.level + '-';
        let suffix = floor.units.length + 1;
        while (codes.has(prefix + suffix)) suffix++;
        floor.units.push({
            code: prefix + suffix,
            area_sqft: '', bedrooms: 3, bathrooms: 2, price_per_sqft: null, asking_price: null, land_share_quantity: null,
        });
        renderPreview();
    });
    form.on('click', '[data-remove-floor-unit]', function removeFloorUnit() {
        floors = readFloors();
        const group = $(this).closest('[data-preview-floor]');
        const floor = floors[Number(group.attr('data-preview-floor'))];
        if (!initial && floor.units.length === 1) {
            showError('Keep at least one flat on each generated residential floor.');
            return;
        }
        const index = group.find('[data-preview-unit]').index($(this).closest('[data-preview-unit]'));
        floor.units.splice(index, 1);
        renderPreview();
    });
    form.on('click', '[data-building-cancel]', function cancel(event) { if (saving) event.preventDefault(); });
    form.on('submit', save);
    addTemplate();
    if (initial) {
        floors = initial.floors;
        renderPreview();
        const nextLevel = floors.length ? Math.max(...floors.map(floor => Number(floor.level))) + 1 : 1;
        form.find('#create-start-level').val(Math.min(nextLevel, 200));
        form.find('#create-floor-count').val(1);
    }
}
