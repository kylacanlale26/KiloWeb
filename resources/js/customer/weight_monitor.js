(() => {
    const displays = [...document.querySelectorAll('[data-latest-weight-url]')];
    const formatter = new Intl.NumberFormat(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const rangeFormatter = new Intl.NumberFormat(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 3 });
    const divisors = { kg: 1000, g: 1, lb: 453.59237, t: 1_000_000 };
    const labels = { kg: 'kg', g: 'g', lb: 'lb', t: 't' };

    const refresh = async (display) => {
        try {
            const response = await fetch(display.dataset.latestWeightUrl, {
                headers: { Accept: 'application/json' }, cache: 'no-store', credentials: 'same-origin',
            });
            if (!response.ok) throw new Error(`HTTP ${response.status}`);
            const reading = await response.json();
            const weightKg = Number(reading.weight_kg);
            if (!Number.isFinite(weightKg)) return;

            display.dataset.weightGrams = String(weightKg * 1000);
            const unit = display.querySelector('[data-weight-unit][aria-pressed="true"]')?.dataset.weightUnit ?? 'kg';
            const output = display.querySelector('[data-weight-value]');
            if (output) output.textContent = formatter.format((weightKg * 1000) / divisors[unit]);

            const scope = display.closest('[data-weight-unit-scope]');
            const range = scope?.querySelector('[data-weight-range-display]');
            if (range) {
                range.dataset.weightMinGrams = String(Number(reading.range_min_kg || 0) * 1000);
                range.dataset.weightMaxGrams = String(Number(reading.range_max_kg || 0) * 1000);
                const rangeUnit = range.querySelector('[data-weight-unit-label]');
                const min = range.querySelector('[data-weight-min]');
                const max = range.querySelector('[data-weight-max]');
                if (min) min.textContent = rangeFormatter.format(Number(range.dataset.weightMinGrams) / divisors[unit]);
                if (max) max.textContent = rangeFormatter.format(Number(range.dataset.weightMaxGrams) / divisors[unit]);
                if (rangeUnit) rangeUnit.textContent = labels[unit];
            }

            scope?.querySelectorAll('[data-current-price]').forEach((price) => { price.textContent = formatter.format(Number(reading.price || 0)); });
            const status = scope?.querySelector('[data-current-scale-status]');
            const isOnline = reading.measured_at && Date.now() - Date.parse(reading.measured_at) < 10_000;
            const statusText = status?.querySelector('[data-status-text]');
            if (statusText) statusText.textContent = isOnline ? 'Connected' : 'Waiting for scale';
            const date = scope?.querySelector('[data-current-weight-date]');
            if (date) date.textContent = reading.measured_at ? new Date(reading.measured_at).toLocaleString('en-PH', { timeZone: 'Asia/Manila' }) : 'No reading yet';

            scope?.querySelectorAll('[data-weight-record-count]').forEach((count) => { count.textContent = reading.weight_record_count; });

            const savedPanel = scope?.querySelector('[data-latest-saved]');
            if (savedPanel) {
                const saved = reading.latest_saved;
                const savedValue = savedPanel.querySelector('.latest-weight-value');
                const emptyValue = savedPanel.querySelector('.latest-weight-placeholder');
                if (saved) {
                    savedPanel.dataset.weightGrams = String(Number(saved.weight_kg) * 1000);
                    if (savedValue) savedValue.hidden = false;
                    if (emptyValue) emptyValue.hidden = true;
                    const savedUnit = savedPanel.querySelector('[data-weight-unit][aria-pressed="true"]')?.dataset.weightUnit ?? 'kg';
                    const savedOutput = savedPanel.querySelector('[data-weight-value]');
                    if (savedOutput) savedOutput.textContent = formatter.format((Number(saved.weight_kg) * 1000) / divisors[savedUnit]);
                    const savedPrice = savedPanel.querySelector('[data-latest-saved-price]');
                    const savedDate = savedPanel.querySelector('[data-latest-saved-date]');
                    if (savedPrice) savedPrice.textContent = formatter.format(Number(saved.price));
                    if (savedDate) savedDate.textContent = new Date(saved.weighed_at).toLocaleString('en-PH', { timeZone: 'Asia/Manila' });
                }
            }

            const table = scope?.querySelector('[data-price-ranges-table]');
            if (table && Array.isArray(reading.price_ranges)) {
                table.replaceChildren();
                if (reading.price_ranges.length === 0) {
                    const row = document.createElement('tr');
                    row.className = 'weight-price-ranges-empty';
                    const cell = document.createElement('td');
                    cell.colSpan = 2;
                    cell.textContent = 'No active weight-price ranges.';
                    row.append(cell);
                    table.append(row);
                } else {
                    reading.price_ranges.forEach((item) => {
                        const row = document.createElement('tr');
                        const rangeCell = document.createElement('td');
                        rangeCell.textContent = `${rangeFormatter.format(item.min_kg)}–${rangeFormatter.format(item.max_kg)} kg`;
                        const priceCell = document.createElement('td');
                        priceCell.textContent = `₱${Number(item.price).toFixed(2)}${item.price_per_kg === null ? '' : ` (${Number(item.price_per_kg).toFixed(2)}/kg)`}`;
                        row.append(rangeCell, priceCell);
                        table.append(row);
                    });
                }
            }
        } catch (error) {
            const scope = display.closest('[data-weight-unit-scope]');
            const status = scope?.querySelector('[data-current-scale-status]');
            const statusText = status?.querySelector('[data-status-text]');
            if (statusText) statusText.textContent = 'Offline';
            console.error('Could not refresh scale reading:', error);
        }
    };

    displays.forEach((display) => {
        refresh(display);
        window.setInterval(() => refresh(display), 1000);
    });

    document.querySelectorAll('[data-save-weighing-url]').forEach((button) => {
        button.addEventListener('click', async () => {
            const feedback = document.querySelector('[data-weighing-feedback]');
            const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
            button.disabled = true;
            try {
                const response = await fetch(button.dataset.saveWeighingUrl, {
                    method: 'POST', credentials: 'same-origin',
                    headers: { Accept: 'application/json', 'X-CSRF-TOKEN': token },
                });
                const result = await response.json();
                if (!response.ok) throw new Error(result.message || 'Could not save this weighing.');
                document.querySelectorAll('[data-weight-record-count]').forEach((count) => { count.textContent = String(Number(count.textContent || 0) + 1); });
                if (feedback) { feedback.textContent = 'Weighing saved to Weight Records.'; feedback.hidden = false; }
            } catch (error) {
                if (feedback) { feedback.textContent = error.message; feedback.hidden = false; }
            } finally {
                button.disabled = false;
            }
        });
    });
})();
