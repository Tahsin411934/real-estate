import $ from 'jquery';
import DataTable from 'datatables.net-dt';
import 'datatables.net-buttons-dt';
import 'datatables.net-buttons/js/buttons.html5.mjs';
import 'datatables.net-buttons/js/buttons.print.mjs';
import 'datatables.net-buttons/js/buttons.colVis.mjs';
import 'datatables.net-dt/css/dataTables.dataTables.css';
import 'datatables.net-buttons-dt/css/buttons.dataTables.css';
import { createInitialLoader } from './initial-loader';

const buttonIcons = {
    Excel: ['#128153', 'M5 3h9l5 5v13H5zM14 3v5h5M9 12l5 5m0-5-5 5'],
    PDF: ['#ba3840', 'M5 3h9l5 5v13H5zM14 3v5h5M8 12h8m-8 4h6'],
    Print: ['#526278', 'M6 9V3h12v6m-12 8H4V9h16v8h-2m-12-3h12v7H6zM16 12h1'],
    Columns: ['#1d4e89', 'M3 5h18v14H3zM9 5v14m6-14v14'],
};

function buttonText(label) {
    const [color, path] = buttonIcons[label];
    return `<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="${color}" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="${path}"/></svg>${label}`;
}

async function loadExcelExporter() {
    const { default: JSZip } = await import('jszip');
    DataTable.Buttons.jszip(JSZip);
}

async function loadPdfExporter() {
    const [{ default: pdfMake }, { default: pdfFonts }] = await Promise.all([
        import('pdfmake/build/pdfmake.js'),
        import('pdfmake/build/vfs_fonts.js'),
    ]);
    pdfMake.addVirtualFileSystem(pdfFonts);
    DataTable.Buttons.pdfMake(pdfMake);
}

function fileButton(extend, label, title, exportOptions, loadExporter) {
    const exporter = DataTable.ext.buttons[extend];

    return {
        extend,
        text: buttonText(label),
        titleAttr: `Export the current page to ${label}`,
        title,
        exportOptions,
        available: () => Boolean(window.FileReader),
        async action(event, table, node, config, done) {
            const error = table.table().node().closest('[data-admin-table-region]').querySelector('[data-export-error]');
            error.hidden = true;

            try {
                await loadExporter();
                if (!exporter.available()) throw new Error('Export format unavailable');
                exporter.action.call(this, event, table, node, config, done);
            } catch {
                error.hidden = false;
                error.textContent = `Unable to export ${label}. Please try again.`;
                done();
            }
        },
    };
}

function tableButtons(title) {
    const exportOptions = { columns: ':not(.no-export):visible', modifier: { page: 'current' }, escapeExcelFormula: true };

    return [
        fileButton('excelHtml5', 'Excel', title, exportOptions, loadExcelExporter),
        fileButton('pdfHtml5', 'PDF', title, exportOptions, loadPdfExporter),
        { extend: 'print', text: buttonText('Print'), titleAttr: 'Print the current page', title, exportOptions },
        { extend: 'colvis', text: buttonText('Columns'), titleAttr: 'Show or hide columns' },
    ];
}

export function initializeAdminTables() {
    document.querySelectorAll('[data-admin-table]').forEach(initializeAdminTable);
}

export function reloadAdminTable(id) {
    const table = document.getElementById(id);
    if (table && $.fn.dataTable.isDataTable(table)) $(table).DataTable().ajax.reload(null, false);
}

function initializeAdminTable(element) {
    if ($.fn.dataTable.isDataTable(element)) return;

    const region = element.closest('[data-admin-table-region]');
    const loader = createInitialLoader(region, element.id);
    const title = element.caption.textContent.trim();
    const toolbar = [{ pageLength: { text: 'Show _MENU_ entries' } }];
    if (element.hasAttribute('data-export-buttons')) {
        toolbar.push({ buttons: tableButtons(title) });
    }
    let latestDraw;

    function loadRows(request, render) {
        const { draw } = request;
        latestDraw = draw;
        loader.setError();
        loader.startInitialLoad();

        function showLoadError() {
            if (draw === latestDraw) {
                loader.setError('Unable to load records.');
            }

            render({ draw, data: [], recordsTotal: 0, recordsFiltered: 0 });
        }

        return $.ajax({
            url: element.dataset.source,
            data: request,
            dataType: 'json',
            timeout: 30000,
        }).done(function renderRows(response) {
            if (response?.error || !Array.isArray(response?.data)) {
                showLoadError();
                return;
            }

            render(response);
        }).fail(showLoadError).always(loader.finishInitialLoad);
    }

    const table = $(element).DataTable({
        ajax: loadRows,
        processing: true,
        serverSide: true,
        scrollX: true,
        scrollY: element.dataset.scrollHeight || '',
        scrollCollapse: true,
        layout: {
            topStart: toolbar,
            topEnd: { search: { text: '_INPUT_', placeholder: 'Search records…' } },
            bottomStart: 'info',
            bottomEnd: { paging: { type: 'simple_numbers' } },
        },
        language: { paginate: { previous: 'Previous', next: 'Next' } },
        order: JSON.parse(element.dataset.order),
        columns: JSON.parse(element.dataset.columns),
    });
    region.querySelector('.dt-search input')?.setAttribute('aria-label', 'Search records');

    function retryLoad() {
        table.ajax.reload(null, false);
    }

    region.querySelector('[data-table-retry]').addEventListener('click', retryLoad);
}
