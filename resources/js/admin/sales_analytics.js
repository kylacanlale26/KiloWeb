(() => {
    const exportTable = document.getElementById('sales-export-data');
    const exportMenu = document.querySelector('.sales-export-menu');

    if (!exportTable || !exportMenu) return;

    const rows = [...exportTable.querySelectorAll('tr')].map((row) =>
        [...row.querySelectorAll('th, td')].map((cell) => cell.textContent.trim()),
    );
    const period = document.querySelector('.sales-analytics-heading time')?.textContent.trim() || 'report';
    const filename = `kiloweb-sales-analytics-${period.toLowerCase().replace(/[^a-z0-9]+/g, '-')}`;

    const toCsv = (data) => data.map((row) => row.map((value) => {
        const escaped = String(value).replaceAll('"', '""');
        return `"${escaped}"`;
    }).join(',')).join('\r\n');

    const download = (content, type, extension) => {
        const blob = new Blob([content], { type });
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = `${filename}.${extension}`;
        document.body.append(link);
        link.click();
        link.remove();
        window.setTimeout(() => URL.revokeObjectURL(url), 1000);
    };

    const xmlEscape = (value) => String(value)
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&apos;');

    const crc32 = (bytes) => {
        let crc = 0xffffffff;
        for (const byte of bytes) {
            crc ^= byte;
            for (let bit = 0; bit < 8; bit += 1) {
                crc = (crc >>> 1) ^ ((crc & 1) ? 0xedb88320 : 0);
            }
        }
        return (crc ^ 0xffffffff) >>> 0;
    };

    const createXlsx = (data) => {
        const encoder = new TextEncoder();
        const sheetRows = data.map((row, rowIndex) => {
            const cells = row.map((value, columnIndex) => {
                const cellRef = `${String.fromCharCode(65 + columnIndex)}${rowIndex + 1}`;
                return `<c r="${cellRef}" t="inlineStr"><is><t xml:space="preserve">${xmlEscape(value)}</t></is></c>`;
            }).join('');
            return `<row r="${rowIndex + 1}">${cells}</row>`;
        }).join('');

        const files = [
            ['[Content_Types].xml', `<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>`],
            ['_rels/.rels', `<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>`],
            ['xl/workbook.xml', `<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Sales Analytics" sheetId="1" r:id="rId1"/></sheets></workbook>`],
            ['xl/_rels/workbook.xml.rels', `<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>`],
            ['xl/worksheets/sheet1.xml', `<?xml version="1.0" encoding="UTF-8"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>${sheetRows}</sheetData></worksheet>`],
        ].map(([name, content]) => ({ name: encoder.encode(name), data: encoder.encode(content) }));

        const localParts = [];
        const centralParts = [];
        let offset = 0;

        const write16 = (view, at, value) => view.setUint16(at, value, true);
        const write32 = (view, at, value) => view.setUint32(at, value, true);

        for (const file of files) {
            const checksum = crc32(file.data);
            const localHeader = new Uint8Array(30);
            const localView = new DataView(localHeader.buffer);
            write32(localView, 0, 0x04034b50);
            write16(localView, 4, 20);
            write16(localView, 6, 0);
            write16(localView, 8, 0);
            write16(localView, 10, 0);
            write16(localView, 12, 0);
            write32(localView, 14, checksum);
            write32(localView, 18, file.data.length);
            write32(localView, 22, file.data.length);
            write16(localView, 26, file.name.length);
            write16(localView, 28, 0);
            localParts.push(localHeader, file.name, file.data);

            const centralHeader = new Uint8Array(46);
            const centralView = new DataView(centralHeader.buffer);
            write32(centralView, 0, 0x02014b50);
            write16(centralView, 4, 20);
            write16(centralView, 6, 20);
            write16(centralView, 8, 0);
            write16(centralView, 10, 0);
            write16(centralView, 12, 0);
            write16(centralView, 14, 0);
            write32(centralView, 16, checksum);
            write32(centralView, 20, file.data.length);
            write32(centralView, 24, file.data.length);
            write16(centralView, 28, file.name.length);
            write16(centralView, 30, 0);
            write16(centralView, 32, 0);
            write16(centralView, 34, 0);
            write16(centralView, 36, 0);
            write32(centralView, 38, 0);
            write32(centralView, 42, offset);
            centralParts.push(centralHeader, file.name);
            offset += localHeader.length + file.name.length + file.data.length;
        }

        const endRecord = new Uint8Array(22);
        const endView = new DataView(endRecord.buffer);
        write32(endView, 0, 0x06054b50);
        write16(endView, 4, 0);
        write16(endView, 6, 0);
        write16(endView, 8, files.length);
        write16(endView, 10, files.length);
        write32(endView, 12, centralParts.reduce((length, part) => length + part.length, 0));
        write32(endView, 16, offset);
        write16(endView, 20, 0);

        return new Blob([...localParts, ...centralParts, endRecord], {
            type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        });
    };

    exportMenu.querySelectorAll('[data-export-format]').forEach((button) => {
        button.addEventListener('click', () => {
            const format = button.dataset.exportFormat;
            if (format === 'pdf') {
                window.print();
            } else if (format === 'csv') {
                download(`\ufeff${toCsv(rows)}`, 'text/csv;charset=utf-8', 'csv');
            } else if (format === 'xlsx') {
                const blob = createXlsx(rows);
                const url = URL.createObjectURL(blob);
                const link = document.createElement('a');
                link.href = url;
                link.download = `${filename}.xlsx`;
                document.body.append(link);
                link.click();
                link.remove();
                window.setTimeout(() => URL.revokeObjectURL(url), 1000);
            }
            exportMenu.open = false;
        });
    });
})();
