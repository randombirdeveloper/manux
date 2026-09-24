document.addEventListener('DOMContentLoaded', () => {
    const uiText = document.querySelector('[data-swal-config]')?.dataset || {};
    const escapeHtml = (value) => window.AdminUtils?.escapeHtml(value) || String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');

    const interpolate = (template, values) => window.AdminUtils?.interpolate(template, values) || Object.entries(values || {}).reduce(
        (result, [key, value]) => result.replaceAll(`:${key}`, String(value)),
        template || ''
    );

    function downloadBlob(content, filename, contentType) {
        const blob = new Blob([content], { type: contentType });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = filename;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
    }

    function exportTableData(container, format) {
        const table = container.querySelector('table');
        if (!table) return;

        const headers = [];
        table.querySelectorAll('thead th').forEach(th => {
            if (th.querySelector('[data-bulk-master]') || th.dataset.columnKey === 'actions') return;
            headers.push(th.innerText.trim());
        });

        const rows = [];
        table.querySelectorAll('tbody tr:not(.hidden)').forEach(tr => {
            if (tr.classList.contains('table-client-hidden')) return;
            const rowData = [];
            const tds = tr.querySelectorAll('td');
            tds.forEach((td, idx) => {
                const th = table.querySelectorAll('thead th')[idx];
                if (th && (th.querySelector('[data-bulk-master]') || th.dataset.columnKey === 'actions')) return;
                rowData.push(td.innerText.trim().replace(/\s+/g, ' '));
            });
            if (rowData.length > 0) rows.push(rowData);
        });

        const filename = 'table-export-' + new Date().toISOString().slice(0, 10);
        const locale = document.documentElement.lang || navigator.language;
        const createdAt = new Date().toLocaleString(locale);
        const reportTitle = escapeHtml(uiText.exportReportTitle || '');
        const reportHeading = escapeHtml(uiText.exportTableHeading || '');
        const createdAtText = escapeHtml(interpolate(uiText.exportCreatedAt, { date: createdAt }));

        if (format === 'csv' || format === 'excel') {
            let csvContent = '\uFEFF' + headers.map(h => `"${h.replace(/"/g, '""')}"`).join(';') + '\n';
            rows.forEach(r => {
                csvContent += r.map(v => `"${v.replace(/"/g, '""')}"`).join(';') + '\n';
            });
            downloadBlob(csvContent, filename + '.csv', 'text/csv;charset=utf-8;');
        } else if (format === 'docx') {
            const htmlDoc = `<html xmlns:o='urn:schemas-microsoft-microsoft-com:office:office' xmlns:w='urn:schemas-microsoft-microsoft-com:office:word' xmlns='http://www.w3.org/TR/REC-html40'>
            <head><meta charset='utf-8'><title>${reportTitle}</title>
            </head><body>
            <h2>${reportHeading} - ${escapeHtml(new Date().toLocaleDateString(locale))}</h2>
            <table>
                <thead><tr>${headers.map(h => `<th>${escapeHtml(h)}</th>`).join('')}</tr></thead>
                <tbody>${rows.map(r => `<tr>${r.map(v => `<td>${escapeHtml(v)}</td>`).join('')}</tr>`).join('')}</tbody>
            </table>
            </body></html>`;
            downloadBlob(htmlDoc, filename + '.docx', 'application/vnd.ms-word;');
        } else if (format === 'json') {
            const data = rows.map(row => {
                const obj = {};
                headers.forEach((h, i) => {
                    obj[h] = row[i] || '';
                });
                return obj;
            });
            downloadBlob(JSON.stringify(data, null, 2), filename + '.json', 'application/json;charset=utf-8;');
        } else if (format === 'txt') {
            let txtContent = headers.join('\t') + '\n';
            txtContent += '-'.repeat(80) + '\n';
            rows.forEach(r => {
                txtContent += r.join('\t') + '\n';
            });
            downloadBlob(txtContent, filename + '.txt', 'text/plain;charset=utf-8;');
        } else if (format === 'pdf') {
            const printWin = window.open('', '_blank');
            if (!printWin) return;
            const printDocument = printWin.document;
            printDocument.title = uiText.exportReportTitle || '';
            const heading = printDocument.createElement('h2');
            heading.textContent = uiText.exportTableHeading || '';
            const created = printDocument.createElement('p');
            created.textContent = interpolate(uiText.exportCreatedAt, { date: createdAt });
            const printableTable = printDocument.createElement('table');
            const printableHead = printDocument.createElement('thead');
            const headerRow = printDocument.createElement('tr');
            headers.forEach(header => {
                const cell = printDocument.createElement('th');
                cell.textContent = header;
                headerRow.appendChild(cell);
            });
            printableHead.appendChild(headerRow);
            const printableBody = printDocument.createElement('tbody');
            rows.forEach(row => {
                const printableRow = printDocument.createElement('tr');
                row.forEach(value => {
                    const cell = printDocument.createElement('td');
                    cell.textContent = value;
                    printableRow.appendChild(cell);
                });
                printableBody.appendChild(printableRow);
            });
            printableTable.append(printableHead, printableBody);
            printDocument.body.replaceChildren(heading, created, printableTable);
            setTimeout(() => {
                printWin.print();
                printWin.close();
            }, 100);
        }
    }

    document.addEventListener('click', (e) => {
        const exportToggle = e.target.closest('[data-table-export-toggle]');
        if (exportToggle) {
            e.stopPropagation();
            const container = exportToggle.closest('[data-table-export-container]');
            const dropdown = container?.querySelector('[data-table-export-dropdown]');
            if (dropdown) dropdown.classList.toggle('hidden');
            return;
        }

        const exportBtn = e.target.closest('[data-table-export], [data-table-export-btn]');
        if (exportBtn) {
            e.stopPropagation();
            const format = exportBtn.dataset.tableExport || exportBtn.dataset.format || 'csv';
            const container = exportBtn.closest('.data-table-container') || document.querySelector('.data-table-container');
            const dropdown = exportBtn.closest('[data-table-export-dropdown]');
            if (dropdown) dropdown.classList.add('hidden');

            if (!container) return;
            exportTableData(container, format);
            return;
        }

        if (!e.target.closest('[data-table-export-container]')) {
            document.querySelectorAll('[data-table-export-dropdown]').forEach(dd => dd.classList.add('hidden'));
        }
    });

    document.addEventListener('change', (e) => {
        const target = e.target;
        if (!target) return;
        const isExportField = target.name === 'table_export' || target.classList?.contains('data-table-export-select-field');
        if (!isExportField) return;

        const format = target.value;
        if (!format) return;

        const container = target.closest('.data-table-container, .admin-table-panel') || document.querySelector('.data-table-container, .admin-table-panel');
        if (container) {
            exportTableData(container, format);
        }

        const customSelectContainer = target.closest('[data-custom-select]');
        if (customSelectContainer) {
            customSelectContainer.dataset.selectValue = '[]';
            if (typeof window.syncCustomSelect === 'function') {
                window.syncCustomSelect(customSelectContainer, true);
            }
        } else if (target.tagName === 'SELECT') {
            target.value = '';
        }
    });

    window.exportTableData = exportTableData;
});
