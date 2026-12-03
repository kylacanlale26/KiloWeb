(() => {
    const displays = [...document.querySelectorAll('[data-latest-weight-url]')];
    const formatter = new Intl.NumberFormat(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const rangeFormatter = new Intl.NumberFormat(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 3 });
    const divisors = { kg: 1000, g: 1, lb: 453.59237, t: 1_000_000 };
    const labels = { kg: 'kg', g: 'g', lb: 'lb', t: 't' };
    let currentPriceRanges = [];
    let capturedNetKg = null;
    let grossCapturedAt = null;
    let tareCapturedAt = null;
    const formatReadingDate = (value) => value
        ? new Date(value).toLocaleString('en-PH', { timeZone: 'Asia/Manila' })
        : 'No reading yet';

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
            display.dataset.measuredAt = reading.measured_at || '';
            const scope = display.closest('[data-weight-unit-scope]');
            const unit = scope?.querySelector('[data-weight-unit][aria-pressed="true"]')?.dataset.weightUnit ?? 'kg';
            const output = display.querySelector('[data-weight-value]');
            if (output) output.textContent = formatter.format((weightKg * 1000) / divisors[unit]);

            const tareDisplay = document.querySelector('.monitor-tare-weight');
            const tareOutput = tareDisplay?.querySelector('[data-tare-value]');
            if (tareDisplay && tareKg === null && tareOutput) {
                tareDisplay.dataset.weightGrams = String(weightKg * 1000);
                tareDisplay.dataset.weightCaptured = 'true';
                tareOutput.textContent = formatter.format((weightKg * 1000) / divisors[unit]);
            }
            const formattedDate = formatReadingDate(reading.measured_at);
            const grossDate = document.querySelector('[data-gross-reading-date]');
            if (grossDate && grossCapturedAt === null) grossDate.textContent = formattedDate;
            const tareDate = document.querySelector('[data-tare-reading-date]');
            if (tareDate && tareCapturedAt === null) tareDate.textContent = formattedDate;

            currentPriceRanges = Array.isArray(reading.price_ranges) ? reading.price_ranges : [];
            const effectiveWeightKg = capturedNetKg ?? weightKg;
            const matchingRange = currentPriceRanges.find((item) => effectiveWeightKg >= Number(item.min_kg) && effectiveWeightKg <= Number(item.max_kg));
            const range = scope?.querySelector('[data-weight-range-display]');
            if (range) {
                range.dataset.weightMinGrams = String(Number(matchingRange?.min_kg || 0) * 1000);
                range.dataset.weightMaxGrams = String(Number(matchingRange?.max_kg || 0) * 1000);
                const rangeUnit = range.querySelector('[data-weight-unit-label]');
                const min = range.querySelector('[data-weight-min]');
                const max = range.querySelector('[data-weight-max]');
                if (min) min.textContent = rangeFormatter.format(Number(range.dataset.weightMinGrams) / divisors[unit]);
                if (max) max.textContent = rangeFormatter.format(Number(range.dataset.weightMaxGrams) / divisors[unit]);
                if (rangeUnit) rangeUnit.textContent = labels[unit];
            }

            const computedPrice = matchingRange
                ? Number(matchingRange.price_per_kg) * effectiveWeightKg
                : 0;
            scope?.querySelectorAll('[data-current-price]').forEach((price) => { price.textContent = formatter.format(computedPrice); });
            const status = scope?.querySelector('[data-current-scale-status]');
            const isOnline = reading.measured_at && Date.now() - Date.parse(reading.measured_at) < 10_000;
            const statusText = status?.querySelector('[data-status-text]');
            if (statusText) statusText.textContent = isOnline ? 'Connected' : 'Waiting for scale';
            status?.classList.toggle('is-online', Boolean(isOnline));
            const date = scope?.querySelector('[data-current-weight-date]');
            if (date) date.textContent = formattedDate;

            scope?.querySelectorAll('[data-weight-record-count]').forEach((count) => { count.textContent = reading.weight_record_count; });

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
                        priceCell.textContent = `₱${Number(item.price_per_kg).toFixed(0)} / kg`;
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
            status?.classList.remove('is-online');
            console.error('Could not refresh scale reading:', error);
        }
    };

    displays.forEach((display) => {
        refresh(display);
        window.setInterval(() => refresh(display), 1000);
    });

    const grossButton = document.querySelector('[data-capture-gross]');
    const tareButton = document.querySelector('[data-capture-tare]');
    const saveButton = document.querySelector('[data-save-weighing-url]');
    let grossKg = null;
    let tareKg = null;
    const renderCapturedWeights = () => {
        const grossSummary = document.querySelector('[data-gross-summary]');
        const tareSummary = document.querySelector('[data-tare-summary]');
        const netSummary = document.querySelector('[data-net-summary]');
        const unit = document.querySelector('[data-weight-unit][aria-pressed="true"]')?.dataset.weightUnit ?? 'kg';
        const updateCapturedDisplay = (output, weightKg) => {
            const card = output?.closest('[data-weight-display]');
            if (!card || !output) return;
            card.dataset.weightCaptured = String(weightKg !== null);
            card.dataset.weightGrams = weightKg === null ? '0' : String(weightKg * 1000);
            output.textContent = weightKg === null ? '—' : formatter.format((weightKg * 1000) / divisors[unit]);
        };
        updateCapturedDisplay(grossSummary, grossKg);
        updateCapturedDisplay(tareSummary, tareKg);
        updateCapturedDisplay(netSummary, grossKg === null || tareKg === null || tareKg > grossKg ? null : Math.max(0, grossKg - tareKg));
        capturedNetKg = grossKg === null || tareKg === null || tareKg > grossKg ? null : Math.max(0, grossKg - tareKg);
        if (tareKg !== null) updateCapturedDisplay(document.querySelector('[data-tare-value]'), tareKg);
        const grossDate = document.querySelector('[data-gross-reading-date]');
        const tareDate = document.querySelector('[data-tare-reading-date]');
        if (grossDate && grossCapturedAt) grossDate.textContent = formatReadingDate(grossCapturedAt);
        if (tareDate && tareCapturedAt) tareDate.textContent = formatReadingDate(tareCapturedAt);
        if (saveButton) saveButton.disabled = grossKg === null || tareKg === null || tareKg > grossKg;
    };
    const showSavedNotification = (message) => {
        const panel = document.querySelector('.customer-notification-popover');
        const details = document.getElementById('customer-notifications');
        if (!panel || !details) return;
        panel.querySelector('.customer-notification-empty')?.remove();
        let list = panel.querySelector('ul');
        if (!list) { list = document.createElement('ul'); panel.append(list); }
        const item = document.createElement('li');
        item.className = 'is-unread';
        const link = document.createElement('a'); link.href = '/customer/announcement';
        const title = document.createElement('strong'); title.textContent = 'Weighing successful';
        const body = document.createElement('p'); body.textContent = message;
        const time = document.createElement('time'); time.textContent = new Date().toLocaleString('en-PH', { timeZone: 'Asia/Manila' });
        link.append(title, body, time); item.append(link); list.prepend(item);
        if (!panel.querySelector('form[action="/customer/notifications/read"]')) {
            const form = document.createElement('form'); form.method = 'POST'; form.action = '/customer/notifications/read';
            const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
            if (csrf) { const input = document.createElement('input'); input.type = 'hidden'; input.name = '_token'; input.value = csrf; form.append(input); }
            const markRead = document.createElement('button'); markRead.className = 'customer-notification-mark-read'; markRead.type = 'submit'; markRead.textContent = 'Mark all as read';
            form.append(markRead); panel.insertBefore(form, list);
        }
        let badge = details.querySelector('.customer-header__notification-count');
        if (!badge) { badge = document.createElement('span'); badge.className = 'customer-header__notification-count'; details.querySelector('summary')?.append(badge); }
        const count = [...list.children].filter((entry) => entry.classList.contains('is-unread')).length;
        badge.textContent = count > 99 ? '99+' : String(count);
        const icon = details.querySelector('.customer-header__notification-icon');
        icon?.classList.add('is-active');
        details.querySelector('summary')?.setAttribute('aria-label', 'Notifications, unread items');
    };
    const currentReading = () => {
        const reading = document.querySelector('[data-latest-weight-url]');
        const measuredAt = Date.parse(reading?.dataset.measuredAt || '');
        if (!reading || !Number.isFinite(measuredAt) || Date.now() - measuredAt >= 10_000) {
            const feedback = document.querySelector('[data-weighing-feedback]');
            if (feedback) { feedback.textContent = 'Waiting for a live scale reading.'; feedback.hidden = false; }
            return null;
        }
        return { weightKg: Number(reading.dataset.weightGrams || 0) / 1000, measuredAt: reading.dataset.measuredAt };
    };
    grossButton?.addEventListener('click', () => {
        const reading = currentReading();
        grossKg = reading?.weightKg ?? null;
        grossCapturedAt = reading?.measuredAt ?? null;
        renderCapturedWeights();
    });
    tareButton?.addEventListener('click', () => {
        const reading = currentReading();
        tareKg = reading?.weightKg ?? null;
        tareCapturedAt = reading?.measuredAt ?? null;
        renderCapturedWeights();
    });

    document.querySelectorAll('[data-save-weighing-url]').forEach((button) => {
        button.addEventListener('click', async () => {
            const feedback = document.querySelector('[data-weighing-feedback]');
            const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
            button.disabled = true;
            try {
                const response = await fetch(button.dataset.saveWeighingUrl, {
                    method: 'POST', credentials: 'same-origin',
                    headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token },
                    body: JSON.stringify({ gross_weight_kg: grossKg, tare_weight_kg: tareKg }),
                });
                const result = await response.json();
                if (!response.ok) throw new Error(result.message || 'Could not save this weighing.');
                document.querySelectorAll('[data-weight-record-count]').forEach((count) => { count.textContent = String(Number(count.textContent || 0) + 1); });
                if (feedback) { feedback.textContent = 'Weighing saved to Weight Records.'; feedback.hidden = false; }
                showSavedNotification(`Your weighing was saved successfully. Net weight: ${Number(result.net_weight_kg).toFixed(3)} kg.`);
                grossKg = null; tareKg = null; capturedNetKg = null; grossCapturedAt = null; tareCapturedAt = null; renderCapturedWeights();
            } catch (error) {
                if (feedback) { feedback.textContent = error.message; feedback.hidden = false; }
            } finally {
                renderCapturedWeights();
            }
        });
    });
})();
