(() => {
    const source = document.getElementById('reports-source-data');
    if (!source) return;
    const $ = (selector) => document.querySelector(selector);
    let raw;
    try { raw = JSON.parse(source.textContent || '{}'); } catch { raw = {}; }
    const transactions = Array.isArray(raw.transactions) ? raw.transactions : [];
    const customers = Array.isArray(raw.customers) ? raw.customers : [];
    const weighings = Array.isArray(raw.weighings) ? raw.weighings : [];
    const tabs = [...document.querySelectorAll('[data-report-tab]')];
    const categories = {
        transactions: { title: 'Transaction Reports', chart: 'Transaction Volume Over Time', rows: () => transactionRows(), headers: ['Transaction ID', 'Customer Name', 'Customer ID', 'Weight Measured', 'Applied Weight Range', 'Applied Price', 'Total Amount', 'Transaction Date & Time', 'ESP32 Device ID', 'Transaction Status'] },
        sales: { title: 'Sales Reports', chart: 'Revenue Trends', rows: () => transactionRows().filter((row) => row.status.toLowerCase() === 'completed'), headers: ['Transaction ID', 'Customer Name', 'Customer ID', 'Weight Measured', 'Applied Weight Range', 'Applied Price', 'Total Amount', 'Transaction Date & Time', 'ESP32 Device ID', 'Transaction Status'] },
        weighing: { title: 'Weighing Reports', chart: 'Measurements by Weight Range', rows: () => weighingRows(), headers: ['Record ID', 'Transaction ID', 'Customer Name', 'Measured Weight', 'Matching Weight Range', 'Applied Price', 'ESP32 Device ID', 'Date & Time'] },
        customers: { title: 'Customer Reports', chart: 'Top Customers by Transaction Count', rows: () => customerRows(), headers: ['Customer ID', 'Customer Name', 'Total Transactions', 'Total Weight Processed', 'Total Amount Spent', 'Most Recent Transaction'] },
    };
    let currentCategory = 'transactions';
    let generatedRows = [];
    let generatedHeaders = [];
    let hasGenerated = false;
    let tablePage = 1;

    const transactionRows = () => transactions.map((item) => ({
        id: item.id ?? '', customerId: item.customerId ?? '', customerName: item.customerName ?? '',
        weightGrams: Number(item.weightGrams) || 0, weightRange: item.weightRange || '', price: Number(item.price) || 0,
        date: item.date || '', deviceId: item.deviceId || '', status: item.status || 'Unknown',
    }));
    const weighingRows = () => (weighings.length ? weighings : transactions.map((item, index) => ({
        id: item.id || `Record ${index + 1}`, transactionId: item.id || '', customerName: item.customerName || '',
        weightGrams: item.weightGrams, weightRange: item.weightRange, price: item.price, deviceId: item.deviceId, date: item.date,
    }))).map((item) => ({ ...item, weightGrams: Number(item.weightGrams) || 0, price: Number(item.price) || 0 }));
    const customerRows = () => {
        const byCustomer = new Map();
        transactionRows().forEach((item) => {
            const key = String(item.customerId || item.customerName || '');
            if (!key) return;
            const aggregate = byCustomer.get(key) || { id: item.customerId, name: item.customerName, count: 0, grams: 0, amount: 0, recent: '' };
            aggregate.count += 1;
            aggregate.grams += item.weightGrams;
            if (item.status.toLowerCase() === 'completed') aggregate.amount += item.price;
            if (item.date && item.date > aggregate.recent) aggregate.recent = item.date;
            byCustomer.set(key, aggregate);
        });
        return customers.map((customer) => {
            const aggregate = byCustomer.get(String(customer.id)) || { count: 0, grams: 0, amount: 0, recent: '' };
            return { ...aggregate, id: customer.id, name: customer.name, status: customer.status, registered: customer.registered };
        }).filter((customer) => customer.id || customer.name);
    };
    const money = (value) => `₱${Number(value || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
    const dateText = (value) => {
        if (!value) return '—';
        const date = new Date(value);
        return Number.isNaN(date.getTime()) ? value : date.toLocaleString('en-PH', { year: 'numeric', month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' });
    };
    const localDate = (date) => {
        const pad = (n) => String(n).padStart(2, '0');
        return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
    };
    const setRange = (period) => {
        const now = new Date();
        let start = new Date(now);
        if (period === 'week') {
            start.setDate(now.getDate() - ((now.getDay() + 6) % 7));
        } else if (period === 'month') {
            start = new Date(now.getFullYear(), now.getMonth(), 1);
        } else if (period === 'year') {
            start = new Date(now.getFullYear(), 0, 1);
        }
        if (period !== 'custom') {
            $('#report-start-date').value = localDate(start);
            $('#report-end-date').value = localDate(now);
        }
        document.querySelectorAll('.reports-custom-date').forEach((node) => { node.hidden = period !== 'custom'; });
    };
    const updateFilterVisibility = () => {
        const key = $('#report-category').value;
        document.querySelectorAll('[data-report-filter]').forEach((node) => {
            const type = node.dataset.reportFilter;
            node.hidden = type === 'status' ? !['transactions', 'sales'].includes(key)
                : type === 'customer' ? !['transactions', 'sales', 'customers'].includes(key)
                    : type === 'weight' ? !['transactions', 'sales', 'weighing'].includes(key)
                        : type === 'device' ? !['transactions', 'weighing'].includes(key) : false;
        });
        tabs.forEach((tab) => {
            const active = tab.dataset.reportTab === key;
            tab.classList.toggle('is-active', active);
            tab.setAttribute('aria-selected', String(active));
        });
        currentCategory = key;
        $('#report-preview-title').textContent = categories[key].title;
        $('#report-chart-title').textContent = categories[key].chart;
    };
    const updateOptions = () => {
        const weights = new Set([...transactionRows(), ...weighingRows()].map((row) => row.weightRange).filter(Boolean));
        const devices = new Set([...transactionRows(), ...weighingRows()].map((row) => row.deviceId).filter(Boolean));
        const weightSelect = $('#report-weight-range');
        const deviceSelect = $('#report-device');
        const keepWeight = weightSelect.value;
        const keepDevice = deviceSelect.value;
        weightSelect.replaceChildren(new Option('All ranges', 'all'), ...[...weights].sort().map((value) => new Option(value, value)));
        deviceSelect.replaceChildren(new Option('All devices', 'all'), ...[...devices].sort().map((value) => new Option(value, value)));
        weightSelect.value = [...weightSelect.options].some((option) => option.value === keepWeight) ? keepWeight : 'all';
        deviceSelect.value = [...deviceSelect.options].some((option) => option.value === keepDevice) ? keepDevice : 'all';
    };
    const filteredRecords = () => {
        const from = $('#report-start-date').value;
        const to = $('#report-end-date').value;
        const customer = $('#report-customer').value.trim().toLocaleLowerCase();
        const weight = $('#report-weight-range').value;
        const device = $('#report-device').value;
        const status = $('#report-status').value;
        const records = categories[currentCategory].rows();
        return records.filter((item) => {
            const dateValue = currentCategory === 'customers' ? item.registered : item.date;
            const day = dateValue ? String(dateValue).slice(0, 10) : '';
            const inRange = (!from || (day && day >= from)) && (!to || (day && day <= to));
            const customerMatches = !customer || `${item.customerName || item.name || ''} ${item.customerId || item.id || ''}`.toLocaleLowerCase().includes(customer);
            const weightMatches = weight === 'all' || item.weightRange === weight;
            const deviceMatches = device === 'all' || item.deviceId === device;
            const statusMatches = status === 'all' || currentCategory === 'customers' || item.status === status;
            return inRange && customerMatches && weightMatches && deviceMatches && statusMatches;
        });
    };
    const summaryItems = (rows) => {
        if (currentCategory === 'transactions') {
            const completed = rows.filter((row) => row.status.toLowerCase() === 'completed');
            return [
                ['Total Transactions', rows.length.toLocaleString()],
                ['Completed Transactions', completed.length.toLocaleString()],
                ['Cancelled Transactions', rows.filter((row) => row.status.toLowerCase() === 'cancelled').length.toLocaleString()],
                ['Total Transaction Amount', money(completed.reduce((sum, row) => sum + row.price, 0))],
            ];
        }
        if (currentCategory === 'sales') {
            const revenue = rows.reduce((sum, row) => sum + row.price, 0);
            const grams = rows.reduce((sum, row) => sum + row.weightGrams, 0);
            return [['Total Revenue', money(revenue)], ['Completed Transactions', rows.length.toLocaleString()], ['Average Transaction Value', money(rows.length ? revenue / rows.length : 0)], ['Total Weight Processed', `${(grams / 1000).toFixed(2)} kg`]];
        }
        if (currentCategory === 'weighing') {
            const grams = rows.reduce((sum, row) => sum + row.weightGrams, 0);
            const weightCounts = rows.reduce((map, row) => map.set(row.weightRange || 'Unassigned', (map.get(row.weightRange || 'Unassigned') || 0) + 1), new Map());
            const popular = [...weightCounts].sort((a, b) => b[1] - a[1])[0]?.[0] || '—';
            return [['Total Weighing Records', rows.length.toLocaleString()], ['Total Weight Measured', `${(grams / 1000).toFixed(2)} kg`], ['Average Weight per Transaction', `${(rows.length ? grams / rows.length / 1000 : 0).toFixed(2)} kg`], ['Most Used Weight Range', popular]];
        }
        const completedTransactions = transactionRows().filter((row) => row.status.toLowerCase() === 'completed');
        return [['Registered Customers', rows.length.toLocaleString()], ['Active Customers', rows.filter((row) => row.status.toLowerCase() === 'active').length.toLocaleString()], ['Customers with Transactions', new Set(completedTransactions.map((row) => row.customerId)).size.toLocaleString()], ['New Registrations', rows.length.toLocaleString()]];
    };
    const displayRows = (rows) => {
        if (currentCategory === 'transactions' || currentCategory === 'sales') return rows.map((row) => [row.id, row.customerName, row.customerId, `${(row.weightGrams / 1000).toFixed(2)} kg (${row.weightGrams.toLocaleString()} g)`, row.weightRange || '—', money(row.price), money(row.price), dateText(row.date), row.deviceId || '—', row.status]);
        if (currentCategory === 'weighing') return rows.map((row) => [row.id, row.transactionId || '—', row.customerName || '—', `${(row.weightGrams / 1000).toFixed(2)} kg (${row.weightGrams.toLocaleString()} g)`, row.weightRange || '—', money(row.price), row.deviceId || '—', dateText(row.date)]);
        return rows.map((row) => [row.id, row.name, row.count || 0, `${((row.grams || 0) / 1000).toFixed(2)} kg`, money(row.amount), row.recent ? dateText(row.recent) : '—']);
    };
    const chartValues = (rows) => {
        const map = new Map();
        if (currentCategory === 'transactions') rows.forEach((row) => map.set(row.status || 'Unknown', (map.get(row.status || 'Unknown') || 0) + 1));
        else if (currentCategory === 'sales') rows.forEach((row) => {
            if (row.status.toLowerCase() !== 'completed') return;
            const key = row.date ? String(row.date).slice(0, 10) : 'Unknown date';
            map.set(key, (map.get(key) || 0) + row.price);
        });
        else if (currentCategory === 'weighing') rows.forEach((row) => map.set(row.weightRange || 'Unassigned', (map.get(row.weightRange || 'Unassigned') || 0) + 1));
        else rows.forEach((row) => map.set(row.name || String(row.id), row.count || 0));
        return [...map].sort((a, b) => b[1] - a[1]).slice(0, 12);
    };
    const renderChart = (rows) => {
        const chart = $('#report-chart');
        chart.replaceChildren();
        const values = chartValues(rows);
        if (!values.length) {
            const empty = document.createElement('div'); empty.className = 'reports-chart-empty'; empty.textContent = 'Chart will appear when matching records are available.'; chart.append(empty); return;
        }
        const max = Math.max(...values.map(([, value]) => value), 1);
        values.forEach(([label, value]) => {
            const bar = document.createElement('div'); bar.className = 'reports-chart-bar';
            const track = document.createElement('div'); track.className = 'reports-chart-bar__track';
            const fill = document.createElement('span'); fill.className = 'reports-chart-bar__fill';
            fill.style.height = `${Math.max(3, (value / max) * 100)}%`;
            fill.title = `${label}: ${currentCategory === 'sales' ? money(value) : value}`;
            track.append(fill);
            const caption = document.createElement('span'); caption.className = 'reports-chart-bar__label'; caption.textContent = label;
            bar.append(track, caption); chart.append(bar);
        });
    };
    const render = (rows, showEmpty = true) => {
        $('#report-preview-title').textContent = categories[currentCategory].title;
        $('#report-chart-title').textContent = categories[currentCategory].chart;
        const from = $('#report-start-date').value || 'Any date';
        const to = $('#report-end-date').value || 'Any date';
        $('#report-preview-period').textContent = `${from} – ${to}`;
        const summaries = summaryItems(rows);
        const summaryGrid = $('#report-summary-grid'); summaryGrid.replaceChildren();
        summaries.forEach(([label, value]) => {
            const card = document.createElement('article'); card.className = 'reports-summary-card';
            const caption = document.createElement('span'); caption.textContent = label;
            const amount = document.createElement('strong'); amount.textContent = value;
            card.append(caption, amount); summaryGrid.append(card);
        });
        renderChart(rows);
        generatedHeaders = categories[currentCategory].headers;
        const rowsForTable = displayRows(rows);
        generatedRows = rowsForTable;
        const head = $('#reports-result-head'); const body = $('#reports-result-body');
        head.replaceChildren(); body.replaceChildren();
        const headerRow = document.createElement('tr');
        generatedHeaders.forEach((value) => { const cell = document.createElement('th'); cell.scope = 'col'; cell.textContent = value; headerRow.append(cell); });
        head.append(headerRow);
        const pageSize = Number($('#reports-table-page-size').value) || 10;
        const pageCount = Math.max(1, Math.ceil(rowsForTable.length / pageSize));
        tablePage = Math.min(tablePage, pageCount);
        rowsForTable.slice((tablePage - 1) * pageSize, tablePage * pageSize).forEach((values) => {
            const row = document.createElement('tr');
            values.forEach((value, index) => {
                const cell = document.createElement('td'); cell.textContent = value;
                if (generatedHeaders[index] === 'Transaction Status') {
                    const badge = document.createElement('span'); badge.className = `reports-status is-${String(value).toLowerCase()}`; badge.textContent = value; cell.replaceChildren(badge);
                }
                row.append(cell);
            });
            body.append(row);
        });
        const noRows = rows.length === 0;
        $('#reports-result-empty').hidden = !(showEmpty && noRows);
        summaryGrid.hidden = noRows;
        $('#reports-result-table-wrap').hidden = noRows;
        $('#reports-table-pagination').hidden = noRows;
        $('#reports-chart-panel').hidden = noRows;
        $('#reports-total-records').textContent = `${rowsForTable.length.toLocaleString()} records included`;
        $('#reports-table-page-indicator').textContent = `Page ${tablePage} of ${pageCount}`;
        $('#reports-table-previous').disabled = tablePage <= 1;
        $('#reports-table-next').disabled = tablePage >= pageCount;
    };
    const generate = () => {
        const error = $('#reports-validation-message');
        error.hidden = true; error.textContent = '';
        const from = $('#report-start-date').value; const to = $('#report-end-date').value;
        if (from && to && from > to) { error.textContent = 'Start date must not be later than the end date.'; error.hidden = false; return; }
        updateFilterVisibility();
        const rows = filteredRecords();
        render(rows, true);
        $('#reports-total-records').textContent = `${rows.length.toLocaleString()} records included`;
        hasGenerated = true;
        $('#report-generated-at').textContent = `Generated ${new Date().toLocaleString('en-PH')}`;
        $('#reports-error').hidden = true;
    };

    const exportData = () => {
        if (!hasGenerated) { $('#reports-error').textContent = 'Generate a report before exporting.'; $('#reports-error').hidden = false; return; }
        const meta = [
            ['KiloWeb', ''],
            [categories[currentCategory].title, ''],
            ['Selected Date Range', `${$('#report-start-date').value || 'Any date'} – ${$('#report-end-date').value || 'Any date'}`],
            ['Generated', new Date().toLocaleString('en-PH')],
            [], generatedHeaders,
            ...generatedRows,
        ];
        return meta;
    };
    const csvText = (rows) => rows.map((row) => row.map((value) => `"${String(value ?? '').replaceAll('"', '""')}"`).join(',')).join('\r\n');
    const xmlEscape = (value) => String(value ?? '').replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;').replaceAll('"', '&quot;').replaceAll("'", '&apos;');
    const crc32 = (bytes) => { let crc = 0xffffffff; for (const byte of bytes) { crc ^= byte; for (let i = 0; i < 8; i += 1) crc = (crc >>> 1) ^ ((crc & 1) ? 0xedb88320 : 0); } return (crc ^ 0xffffffff) >>> 0; };
    const createXlsx = (rows) => {
        const encoder = new TextEncoder();
        const sheetRows = rows.map((row, rowIndex) => `<row r="${rowIndex + 1}">${row.map((value, columnIndex) => `<c r="${String.fromCharCode(65 + columnIndex)}${rowIndex + 1}" t="inlineStr"><is><t xml:space="preserve">${xmlEscape(value)}</t></is></c>`).join('')}</row>`).join('');
        const files = [
            ['[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>'],
            ['_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>'],
            ['xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="KiloWeb Report" sheetId="1" r:id="rId1"/></sheets></workbook>'],
            ['xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>'],
            ['xl/worksheets/sheet1.xml', `<?xml version="1.0" encoding="UTF-8"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>${sheetRows}</sheetData></worksheet>`],
        ].map(([name, content]) => ({ name: encoder.encode(name), data: encoder.encode(content) }));
        const local = []; const central = []; let offset = 0;
        const u16 = (view, pos, value) => view.setUint16(pos, value, true); const u32 = (view, pos, value) => view.setUint32(pos, value, true);
        files.forEach((file) => {
            const crc = crc32(file.data); const localHeader = new Uint8Array(30); const lv = new DataView(localHeader.buffer);
            u32(lv, 0, 0x04034b50); u16(lv, 4, 20); u16(lv, 6, 0); u16(lv, 8, 0); u16(lv, 10, 0); u16(lv, 12, 0); u32(lv, 14, crc); u32(lv, 18, file.data.length); u32(lv, 22, file.data.length); u16(lv, 26, file.name.length); u16(lv, 28, 0); local.push(localHeader, file.name, file.data);
            const centralHeader = new Uint8Array(46); const cv = new DataView(centralHeader.buffer);
            u32(cv, 0, 0x02014b50); u16(cv, 4, 20); u16(cv, 6, 20); u16(cv, 8, 0); u16(cv, 10, 0); u16(cv, 12, 0); u16(cv, 14, 0); u32(cv, 16, crc); u32(cv, 20, file.data.length); u32(cv, 24, file.data.length); u16(cv, 28, file.name.length); u16(cv, 30, 0); u16(cv, 32, 0); u16(cv, 34, 0); u16(cv, 36, 0); u32(cv, 38, 0); u32(cv, 42, offset); central.push(centralHeader, file.name); offset += localHeader.length + file.name.length + file.data.length;
        });
        const end = new Uint8Array(22); const ev = new DataView(end.buffer); u32(ev, 0, 0x06054b50); u16(ev, 4, 0); u16(ev, 6, 0); u16(ev, 8, files.length); u16(ev, 10, files.length); u32(ev, 12, central.reduce((sum, part) => sum + part.length, 0)); u32(ev, 16, offset); u16(ev, 20, 0);
        return new Blob([...local, ...central, end], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
    };
    const download = (blob, extension) => { const url = URL.createObjectURL(blob); const link = document.createElement('a'); link.href = url; link.download = `kiloweb-${currentCategory}-report.${extension}`; link.click(); URL.revokeObjectURL(url); };
    document.querySelectorAll('[data-report-export]').forEach((button) => button.addEventListener('click', () => {
        const rows = exportData(); if (!rows) return;
        if (button.dataset.reportExport === 'pdf') { window.print(); return; }
        if (button.dataset.reportExport === 'csv') download(new Blob([`\ufeff${csvText(rows)}`], { type: 'text/csv;charset=utf-8' }), 'csv');
        if (button.dataset.reportExport === 'xlsx') download(createXlsx(rows), 'xlsx');
        $('#reports-error').hidden = true;
    }));

    $('#report-period').addEventListener('change', (event) => setRange(event.target.value));
    $('#report-category').addEventListener('change', () => { updateFilterVisibility(); generate(); });
    tabs.forEach((tab) => tab.addEventListener('click', () => { $('#report-category').value = tab.dataset.reportTab; updateFilterVisibility(); generate(); }));
    $('#reports-apply').addEventListener('click', generate);
    $('#reports-generate-top').addEventListener('click', () => $('#reports-apply').click());
    $('#reports-table-page-size').addEventListener('change', () => { tablePage = 1; render(filteredRecords()); });
    $('#reports-table-previous').addEventListener('click', () => { tablePage -= 1; render(filteredRecords()); });
    $('#reports-table-next').addEventListener('click', () => { tablePage += 1; render(filteredRecords()); });
    $('#reports-reset').addEventListener('click', () => {
        $('#report-period').value = 'month'; setRange('month'); $('#report-category').value = 'transactions';
        $('#report-status').value = 'all'; $('#report-customer').value = ''; $('#report-weight-range').value = 'all'; $('#report-device').value = 'all';
        updateFilterVisibility(); generate();
    });
    const syncRecordCount = () => {
        $('#reports-total-records').textContent = `${generatedRows.length.toLocaleString()} records included`;
    };
    $('#reports-apply').addEventListener('click', () => window.requestAnimationFrame(syncRecordCount));
    window.addEventListener('load', syncRecordCount, { once: true });
    updateOptions();
    $('#report-period').value = 'month'; setRange('month'); updateFilterVisibility(); generate(); syncRecordCount();
})();
