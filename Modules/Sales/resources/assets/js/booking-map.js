import $ from 'jquery';
import select2 from 'select2/dist/js/select2.full.js';

export function initializeBookingMap(root) {
    if (!$.fn.select2) select2(window, $);
    const form = root.find('#booking-create-form');
    const project = form.find('[name="project_id"]');
    const member = form.find('[name="member_id"]');
    const building = form.find('#booking-building');
    const selected = form.find('[name="property_id"]');
    const price = form.find('[name="agreed_price"]');
    const plan = root.find('[data-property-plan]');
    const planMessage = root.find('[data-plan-message]');
    const submit = root.find('[data-booking-submit]');
    const message = root.find('[data-booking-error]');
    const details = root.find('[data-property-details]');
    const tileClasses = {
        available: 'border-emerald-300 bg-emerald-50 text-emerald-950 hover:border-emerald-600',
        booked: 'border-amber-300 bg-amber-50 text-amber-950',
        sold: 'border-slate-300 bg-slate-200 text-slate-700',
        selected: 'border-[#102b50] bg-[#102b50] text-white ring-2 ring-amber-400',
    };
    let properties = new Map();
    let projectRequest;
    let layoutRequest;
    let projectSequence = 0;
    let layoutSequence = 0;
    let saving = false;

    project.select2({ width: '100%', placeholder: 'Choose project' });
    building.select2({ width: '100%', placeholder: 'Choose building or land' });
    member.select2({
        width: '100%', placeholder: 'Search name or member code',
        ajax: {
            url: root[0].dataset.optionsUrl, dataType: 'json', delay: 250,
            data: params => ({ project_id: project.val(), member_search: params.term ?? '' }),
            processResults: result => ({ results: result.members.map(row => ({ id: row.id, text: row.full_name + ' · ' + row.member_code })) }),
        },
    });
    form.find('label[for]').each(function labelSelect() {
        const select = form.find('#' + this.htmlFor);
        if (!select.hasClass('select2-hidden-accessible')) return;
        this.id = this.htmlFor + '-label';
        select.next('.select2').find('[role="combobox"]').attr('aria-labelledby', this.id);
    });

    function showError(response) {
        const result = response.responseJSON;
        message.text(Object.values(result?.errors ?? {}).flat().join(' ') || result?.message || 'Unable to complete this request. Try again.').prop('hidden', false);
    }

    function ready() {
        submit.prop('disabled', saving || !selected.val() || !member.val());
    }

    function clearSelection() {
        selected.val('');
        price.val('');
        root.find('[data-selected-property]').text('No property selected');
        ready();
    }

    function clearPlan(text) {
        layoutSequence++;
        layoutRequest?.abort();
        properties.clear();
        plan.empty();
        details.empty();
        root.find('[data-property-help]').prop('hidden', false);
        clearSelection();
        planMessage.text(text);
    }

    function inspect(row) {
        root.find('[data-property-help]').prop('hidden', true);
        details.empty();
        for (const [label, value] of [
            ['Code', row.code], ['Status', row.status], ['Area', row.area_sqft + ' sq ft'],
            ['Bedrooms', row.bedrooms], ['Bathrooms', row.bathrooms],
            ['Asking price', row.asking_price ? '৳' + Number(row.asking_price).toLocaleString('en-BD') : '—'],
            ['Member', row.member_name], ['Member code', row.member_code], ['Booking', row.booking_number],
            ['Recorded by', row.booked_by], ['Agreed price (BDT)', row.agreed_price],
            ['Booked on', row.booked_at],
        ]) {
            if (value === null || value === undefined) continue;
            details.append($('<dt>').addClass('text-slate-600').text(label), $('<dd>').addClass('break-words font-semibold').text(value));
        }
    }

    function paintTiles() {
        plan.find('[data-property-tile]').each(function paint() {
            const row = properties.get(this.dataset.propertyTile);
            const active = String(row.id) === selected.val();
            $(this).attr('aria-pressed', String(active))
                .attr('class', 'min-h-16 min-w-0 cursor-pointer rounded-lg border px-2 py-2 text-center text-xs font-bold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700 ' + tileClasses[active ? 'selected' : row.status]);
        });
    }

    function renderLayout(result) {
        plan.empty();
        properties = new Map(result.properties.map(row => [String(row.id), row]));
        const groups = building.val() === 'land' ? [{ id: null, label: 'Land / Plots' }] : result.floors;
        for (const floor of groups) {
            const rows = result.properties.filter(row => String(row.building_floor_id ?? '') === String(floor.id ?? ''));
            const section = $('<section>').addClass('rounded-xl border border-slate-200 p-3 sm:p-4');
            section.append($('<h3>').addClass('mb-3 text-sm font-bold text-slate-700').text(floor.label + ' · ' + rows.length + ' properties'));
            const tiles = $('<div>').addClass('grid grid-cols-2 gap-2 sm:grid-cols-4 lg:grid-cols-6');
            for (const row of rows) {
                const button = $('<button>', { type: 'button' }).attr({
                    'data-property-tile': row.id,
                    'aria-label': row.code + ' · ' + row.status + (row.status === 'available' ? ' · Select property' : ' · View details'),
                    title: [row.code, row.status, row.area_sqft + ' sq ft', row.member_name, row.booking_number].filter(Boolean).join(' · '),
                });
                button.append($('<span>').addClass('block break-all').text(row.code),
                    $('<span>').addClass('mt-1 block text-[10px] font-medium capitalize').text(row.status));
                tiles.append(button);
            }
            if (!rows.length) tiles.append($('<p>').addClass('col-span-full text-xs text-slate-500').text('No flats recorded on this floor.'));
            plan.append(section.append(tiles));
        }
        paintTiles();
        planMessage.text(result.properties.length ? 'Select an available property. Booked and sold properties can be inspected.' : 'No properties recorded for this selection.');
    }

    project.on('change', function changeProject() {
        const current = ++projectSequence;
        projectRequest?.abort();
        member.empty().append(new Option('', '')).prop('disabled', true).trigger('change');
        building.empty().append(new Option('', '')).prop('disabled', true).trigger('change.select2');
        clearPlan('Choose a building to view its flats.');
        if (!project.val()) return;
        projectRequest = $.ajax({ url: root[0].dataset.optionsUrl, data: { project_id: project.val() }, dataType: 'json', timeout: 30000 })
            .done(function populate(result) {
                if (current !== projectSequence) return;
                for (const row of result.buildings) building.append(new Option(row.name + ' · ' + row.code, row.id));
                building.append(new Option('Land / Plots', 'land')).prop('disabled', false).trigger('change.select2');
                member.prop('disabled', false);
            }).fail(function failed(response, status) { if (status !== 'abort') showError(response); });
    });
    building.on('change', function changeBuilding() {
        clearPlan('Loading property plan…');
        const current = layoutSequence;
        if (!building.val()) { planMessage.text('Choose a building or land.'); return; }
        message.empty().prop('hidden', true);
        layoutRequest = $.ajax({
            url: root[0].dataset.layoutUrl, dataType: 'json', timeout: 30000,
            data: { project_id: project.val(), building_id: building.val() === 'land' ? '' : building.val() },
        }).done(function loaded(result) { if (current === layoutSequence) renderLayout(result); })
            .fail(function failed(response, status) { if (current === layoutSequence && status !== 'abort') { showError(response); planMessage.text('Unable to load the property plan. Select the building again to retry.'); } });
    });
    member.on('change', ready);
    plan.on('mouseenter focusin', '[data-property-tile]', function hover() { inspect(properties.get(this.dataset.propertyTile)); });
    plan.on('click', '[data-property-tile]', function selectProperty() {
        const row = properties.get(this.dataset.propertyTile);
        inspect(row);
        if (saving || row.status !== 'available') return;
        selected.val(row.id);
        price.val(row.asking_price ?? '');
        root.find('[data-selected-property]').text('Selected · ' + row.code);
        paintTiles();
        ready();
    });
    form.on('submit', function save(event) {
        event.preventDefault();
        if (saving || !selected.val() || !member.val()) return;
        const data = Object.fromEntries(new FormData(form[0]));
        saving = true;
        ready();
        message.empty().prop('hidden', true);
        project.add(member).add(building).prop('disabled', true);
        form.find('fieldset').prop('disabled', true);
        $.ajax({
            url: root[0].dataset.storeUrl, method: 'POST', data: JSON.stringify(data), contentType: 'application/json', dataType: 'json',
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'), Accept: 'application/json' },
        }).done(result => window.location.assign(result.redirect)).fail(function failed(response) {
            if (response.responseJSON?.errors?.property_id) building.trigger('change');
            showError(response);
        }).always(function finished() {
            saving = false;
            form.find('fieldset').prop('disabled', false);
            project.add(member).add(building).prop('disabled', false);
            ready();
        });
    });
    root.on('click', '[data-booking-leave]', function leave(event) { if (saving) event.preventDefault(); });
    if (project[0]?.dataset.fixedProject) project.val(project[0].dataset.fixedProject).trigger('change');
}
