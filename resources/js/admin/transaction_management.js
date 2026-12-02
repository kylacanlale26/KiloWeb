(() => {
    const table = document.getElementById('transaction-table');
    if (!table) return;

    const allRows = [...table.querySelectorAll('.transaction-record-row')];
    const search = document.getElementById('transaction-search');
    const dateFrom = document.getElementById('transaction-date-from');
    const dateTo = document.getElementById('transaction-date-to');
    const emptyState = document.getElementById('transaction-empty-state');
    const tableWrap = document.getElementById('transaction-table-wrap');
    const footer = document.getElementById('transaction-table-footer');
    const recordCount = document.getElementById('transaction-record-count');
    const pageSize = document.getElementById('transaction-page-size');
    const pageIndicator = document.getElementById('transaction-page-indicator');
    const previousPage = document.getElementById('transaction-previous-page');
    const nextPage = document.getElementById('transaction-next-page');
    const detailsDialog = document.getElementById('transaction-details-dialog');
    const customerIdFilter = new URLSearchParams(window.location.search).get('customer_id');
    let filteredRows = [...allRows];
    let currentPage = 1;

    const parseDate = (value) => {
        if (!value) return null;
        const normalized = value.includes('T') ? value : value.replace(' ', 'T');
        const timestamp = new Date(normalized).getTime();
        return Number.isNaN(timestamp) ? null : timestamp;
    };
    const manilaDate = (timestamp) => {
        const parts = new Intl.DateTimeFormat('en', {
            timeZone: 'Asia/Manila', year: 'numeric', month: '2-digit', day: '2-digit',
        }).formatToParts(new Date(timestamp)).reduce((result, part) => {
            result[part.type] = part.value;
            return result;
        }, {});
        return `${parts.year}-${parts.month}-${parts.day}`;
    };

    const applyFilters = () => {
        const query = search.value.trim().toLocaleLowerCase();
        filteredRows = allRows.filter((row) => {
            const searchable = row.textContent.toLocaleLowerCase().includes(query);
            const customerMatches = !customerIdFilter || row.dataset.customerId === customerIdFilter;
            const timestamp = parseDate(row.dataset.date);
            const transactionDay = timestamp === null ? null : manilaDate(timestamp);
            const dateMatches = (!dateFrom.value || (transactionDay !== null && transactionDay >= dateFrom.value))
                && (!dateTo.value || (transactionDay !== null && transactionDay <= dateTo.value));
            return searchable && customerMatches && dateMatches;
        });

        currentPage = 1;
        renderPage();
    };

    const renderPage = () => {
        const size = Number(pageSize.value) || 10;
        const totalPages = Math.max(1, Math.ceil(filteredRows.length / size));
        currentPage = Math.min(currentPage, totalPages);
        const start = (currentPage - 1) * size;
        const visibleRows = new Set(filteredRows.slice(start, start + size));

        allRows.forEach((row) => {
            row.hidden = !visibleRows.has(row);
        });

        const noMatches = filteredRows.length === 0;
        tableWrap.hidden = noMatches;
        emptyState.hidden = !noMatches;
        footer.hidden = noMatches;

        if (noMatches && allRows.length > 0) {
            emptyState.querySelector('h3').textContent = 'No Matching Transactions';
            emptyState.querySelector('p').textContent = 'Try changing your search or date filters.';
        } else if (allRows.length === 0) {
            emptyState.querySelector('h3').textContent = 'No Transactions Available';
            emptyState.querySelector('p').textContent = 'There are currently no recorded weighing transactions.';
        }

        const firstRecord = filteredRows.length ? start + 1 : 0;
        const lastRecord = Math.min(start + size, filteredRows.length);
        recordCount.textContent = `Showing ${firstRecord}–${lastRecord} of ${filteredRows.length} transactions`;
        pageIndicator.textContent = `Page ${currentPage} of ${totalPages}`;
        previousPage.disabled = currentPage <= 1;
        nextPage.disabled = currentPage >= totalPages;
    };

    const openDetails = (row) => {
        const weightGrams = Number(row.dataset.weightGrams || 0);
        const dateText = row.cells[5]?.textContent.trim() || '—';
        const status = row.dataset.status || 'No status';
        const values = {
            transactionId: row.dataset.transactionId || '—',
            date: dateText,
            status: status === 'No status' ? status : status.charAt(0).toUpperCase() + status.slice(1),
            customerName: row.dataset.customerName || '—',
            customerId: row.dataset.customerId || '—',
            customerEmail: row.dataset.customerEmail || 'Not provided',
            deviceId: row.dataset.deviceId || 'Not provided',
            weight: `${(weightGrams / 1000).toFixed(2)} kg (${Math.round(weightGrams).toLocaleString()} g)`,
            weightRange: row.dataset.weightRange || 'Not provided',
            rate: row.dataset.pricePerRange
                ? `₱${Number(row.dataset.pricePerRange).toFixed(2)}/kg`
                : 'Not applicable',
            totalPrice: `₱${Number(row.dataset.totalPrice || 0).toFixed(2)}`,
        };

        Object.entries(values).forEach(([key, value]) => {
            const target = detailsDialog.querySelector(`[data-detail="${key}"]`);
            if (target) target.textContent = value;
        });
        detailsDialog.showModal();
    };

    const exportRows = () => {
        const header = [...table.querySelectorAll('thead th')].slice(0, 7).map((cell) => cell.textContent.trim());
        const data = filteredRows.map((row) => [...row.cells].slice(0, 7).map((cell) => cell.textContent.trim()));
        return [header, ...data];
    };

    const csvText = (rows) => rows.map((row) => row.map((value) => `"${String(value).replaceAll('"', '""')}"`).join(',')).join('\r\n');
    const xmlEscape = (value) => String(value).replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;').replaceAll('"', '&quot;').replaceAll("'", '&apos;');

    const crc32 = (bytes) => {
        let crc = 0xffffffff;
        for (const byte of bytes) {
            crc ^= byte;
            for (let bit = 0; bit < 8; bit += 1) crc = (crc >>> 1) ^ ((crc & 1) ? 0xedb88320 : 0);
        }
        return (crc ^ 0xffffffff) >>> 0;
    };

    const makeXlsx = (rows) => {
        const encoder = new TextEncoder();
        const sheetRows = rows.map((row, rowIndex) => `<row r="${rowIndex + 1}">${row.map((value, columnIndex) => {
            const cell = `${String.fromCharCode(65 + columnIndex)}${rowIndex + 1}`;
            return `<c r="${cell}" t="inlineStr"><is><t xml:space="preserve">${xmlEscape(value)}</t></is></c>`;
        }).join('')}</row>`).join('');
        const files = [
            ['[Content_Types].xml', `<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>`],
            ['_rels/.rels', `<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>`],
            ['xl/workbook.xml', `<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Transactions" sheetId="1" r:id="rId1"/></sheets></workbook>`],
            ['xl/_rels/workbook.xml.rels', `<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>`],
            ['xl/worksheets/sheet1.xml', `<?xml version="1.0" encoding="UTF-8"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>${sheetRows}</sheetData></worksheet>`],
        ].map(([name, content]) => ({ name: encoder.encode(name), data: encoder.encode(content) }));

        const local = [];
        const central = [];
        let offset = 0;
        const u16 = (view, pos, value) => view.setUint16(pos, value, true);
        const u32 = (view, pos, value) => view.setUint32(pos, value, true);

        files.forEach((file) => {
            const crc = crc32(file.data);
            const localHeader = new Uint8Array(30);
            const localView = new DataView(localHeader.buffer);
            u32(localView, 0, 0x04034b50); u16(localView, 4, 20); u16(localView, 6, 0); u16(localView, 8, 0);
            u16(localView, 10, 0); u16(localView, 12, 0); u32(localView, 14, crc); u32(localView, 18, file.data.length);
            u32(localView, 22, file.data.length); u16(localView, 26, file.name.length); u16(localView, 28, 0);
            local.push(localHeader, file.name, file.data);

            const centralHeader = new Uint8Array(46);
            const centralView = new DataView(centralHeader.buffer);
            u32(centralView, 0, 0x02014b50); u16(centralView, 4, 20); u16(centralView, 6, 20); u16(centralView, 8, 0);
            u16(centralView, 10, 0); u16(centralView, 12, 0); u16(centralView, 14, 0); u32(centralView, 16, crc);
            u32(centralView, 20, file.data.length); u32(centralView, 24, file.data.length); u16(centralView, 28, file.name.length);
            u16(centralView, 30, 0); u16(centralView, 32, 0); u16(centralView, 34, 0); u16(centralView, 36, 0);
            u32(centralView, 38, 0); u32(centralView, 42, offset);
            central.push(centralHeader, file.name);
            offset += localHeader.length + file.name.length + file.data.length;
        });

        const end = new Uint8Array(22);
        const endView = new DataView(end.buffer);
        u32(endView, 0, 0x06054b50); u16(endView, 4, 0); u16(endView, 6, 0); u16(endView, 8, files.length);
        u16(endView, 10, files.length); u32(endView, 12, central.reduce((sum, part) => sum + part.length, 0));
        u32(endView, 16, offset); u16(endView, 20, 0);
        return new Blob([...local, ...central, end], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
    };

    const download = (blob, extension) => {
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = `kiloweb-transactions-${new Date().toISOString().slice(0, 10)}.${extension}`;
        document.body.append(link);
        link.click();
        link.remove();
        window.setTimeout(() => URL.revokeObjectURL(url), 1000);
    };

    table.addEventListener('click', (event) => {
        const button = event.target.closest('[data-view-transaction]');
        if (button) openDetails(button.closest('.transaction-record-row'));
    });

    detailsDialog.querySelectorAll('[data-close-details]').forEach((button) => {
        button.addEventListener('click', () => detailsDialog.close());
    });

    detailsDialog.addEventListener('click', (event) => {
        if (event.target === detailsDialog) detailsDialog.close();
    });

    search.addEventListener('input', applyFilters);
    dateFrom.addEventListener('change', applyFilters);
    dateTo.addEventListener('change', applyFilters);
    pageSize.addEventListener('change', renderPage);
    previousPage.addEventListener('click', () => { currentPage -= 1; renderPage(); });
    nextPage.addEventListener('click', () => { currentPage += 1; renderPage(); });

    document.querySelectorAll('[data-transaction-export]').forEach((button) => {
        button.addEventListener('click', () => {
            const format = button.dataset.transactionExport;
            const rows = exportRows();
            if (format === 'pdf') {
                const allHidden = allRows.map((row) => row.hidden);
                allRows.forEach((row) => { row.hidden = !filteredRows.includes(row); });
                window.addEventListener('afterprint', () => allRows.forEach((row, index) => { row.hidden = allHidden[index]; }), { once: true });
                window.print();
            } else if (format === 'csv') {
                download(new Blob([`\ufeff${csvText(rows)}`], { type: 'text/csv;charset=utf-8' }), 'csv');
            } else if (format === 'xlsx') {
                download(makeXlsx(rows), 'xlsx');
            }
            button.closest('details').open = false;
        });
    });

    if (customerIdFilter) search.value = customerIdFilter;
    applyFilters();
})();
