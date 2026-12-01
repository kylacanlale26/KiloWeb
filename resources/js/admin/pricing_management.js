(() => {
    const modal = document.getElementById('weight-range-modal');
    const form = document.getElementById('weight-range-form');
    const tableBody = document.getElementById('pricing-table-body');
    if (!modal || !form || !tableBody) return;

    const $ = (selector) => document.querySelector(selector);
    const minInput = $('#range-min');
    const maxInput = $('#range-max');
    const priceInput = $('#range-price');
    const unitInput = $('#range-price-per-kg');
    const statusInput = $('#range-status');
    const feedback = $('#pricing-feedback');
    const emptyState = $('#pricing-empty-state');
    const tableWrap = $('#pricing-table-wrap');
    const pagination = $('#pricing-pagination');
    let ranges = [];
    let page = 1;
    let editingId = null;
    let filtered = [];
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const request = (url, method = 'GET', body = null) => fetch(url, {
        method,
        credentials: 'same-origin',
        headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
        ...(body ? { body: JSON.stringify(body) } : {}),
    });
    const rangesUrl = document.getElementById('admin-layout').dataset.rangesUrl;

    const money = (amount, digits = 2) => `₱${Number(amount).toLocaleString('en-PH', { minimumFractionDigits: digits, maximumFractionDigits: digits })}`;
    const formatKg = (weight) => Number(weight).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 3 });
    const showMessage = (message, isError = false) => {
        feedback.textContent = message;
        feedback.className = `pricing-feedback${isError ? ' is-error' : ''}`;
        feedback.hidden = false;
        window.setTimeout(() => { feedback.hidden = true; }, 3500);
    };
    const updateSummary = () => {
        const active = ranges.filter((item) => item.active);
        const prices = ranges.map((item) => item.price);
        $('[data-summary="count"]').textContent = ranges.length.toLocaleString();
        $('[data-summary="lowest"]').textContent = prices.length ? money(Math.min(...prices)) : '₱0.00';
        $('[data-summary="highest"]').textContent = prices.length ? money(Math.max(...prices)) : '₱0.00';
        $('[data-summary="status"]').textContent = active.length ? 'Active' : 'Inactive';
    };

    const filterRanges = () => {
        const query = $('#pricing-search').value.trim().toLowerCase();
        const state = $('#pricing-status-filter').value;
        const sort = $('#pricing-sort').value;
        filtered = ranges.filter((item) => {
            const matchesText = !query || `wr-${String(item.id).padStart(3, '0')} ${item.min_kg} ${item.max_kg} ${item.min_kg}-${item.max_kg}`.includes(query);
            const matchesStatus = state === 'all' || (state === 'active') === item.active;
            return matchesText && matchesStatus;
        });
        filtered.sort((a, b) => ({
            'weight-asc': a.min_kg - b.min_kg,
            'weight-desc': b.min_kg - a.min_kg,
            'price-asc': a.price - b.price,
            'price-desc': b.price - a.price,
        })[sort]);
        page = 1;
        render();
    };

    const render = () => {
        updateSummary();
        const pageSize = Number($('#pricing-per-page').value) || 10;
        const pageCount = Math.max(1, Math.ceil(filtered.length / pageSize));
        page = Math.min(page, pageCount);
        const visible = filtered.slice((page - 1) * pageSize, page * pageSize);
        tableBody.replaceChildren();
        visible.forEach((item) => {
            const row = document.createElement('tr');
            const values = [
                { text: `WR-${String(item.id).padStart(3, '0')}`, className: 'pricing-range-code' },
                { text: `${formatKg(item.min_kg)} kg` },
                { text: `${formatKg(item.max_kg)} kg` },
                { text: money(item.price), className: 'pricing-price' },
                { text: item.pricePerKg === null ? '—' : `${money(item.pricePerKg, 4)} / kg` },
                { text: item.active ? 'Active' : 'Inactive', className: `pricing-status-pill ${item.active ? 'is-active' : 'is-inactive'}` },
                { text: item.updatedAt },
            ];
            values.forEach(({ text, className = '' }) => {
                const cell = document.createElement('td');
                cell.textContent = text;
                if (className) cell.className = className;
                row.append(cell);
            });
            const actions = document.createElement('td');
            actions.className = 'pricing-actions';
            const edit = document.createElement('button');
            edit.type = 'button'; edit.className = 'pricing-edit-button'; edit.textContent = 'Edit';
            edit.addEventListener('click', () => openEdit(item.id));
            const remove = document.createElement('button');
            remove.type = 'button'; remove.className = 'pricing-delete-button'; remove.textContent = 'Delete';
            remove.addEventListener('click', async () => {
                if (!window.confirm('Delete this weight range?')) return;
                try {
                    const response = await request(`${rangesUrl}/${item.id}`, 'DELETE');
                    if (!response.ok) throw new Error('Delete failed');
                    ranges = ranges.filter((range) => range.id !== item.id);
                    filterRanges();
                    showMessage('Weight range deleted.');
                } catch {
                    showMessage('Unable to delete this range. Please try again.', true);
                }
            });
            actions.append(edit, remove);
            row.append(actions);
            tableBody.append(row);
        });

        const hasRanges = ranges.length > 0;
        const hasResults = filtered.length > 0;
        emptyState.hidden = hasResults;
        tableWrap.hidden = !hasResults;
        pagination.hidden = !hasResults;
        if (hasRanges && !hasResults) {
            emptyState.querySelector('h3').textContent = 'No Matching Weight Ranges';
            emptyState.querySelector('p').textContent = 'Try changing or clearing your filters.';
        } else {
            emptyState.querySelector('h3').textContent = 'No Weight Ranges Available';
            emptyState.querySelector('p').textContent = 'Add a weight range to configure pricing for future measurements.';
        }
        const first = filtered.length ? ((page - 1) * pageSize) + 1 : 0;
        const last = Math.min(page * pageSize, filtered.length);
        $('#pricing-record-count').textContent = `Showing ${first}–${last} of ${filtered.length}`;
        $('#pricing-page-indicator').textContent = `Page ${page} of ${pageCount}`;
        $('#pricing-previous-page').disabled = page <= 1;
        $('#pricing-next-page').disabled = page >= pageCount;
    };

    const clearError = () => {
        const errorBox = $('#pricing-form-errors');
        errorBox.hidden = true;
        errorBox.textContent = '';
    };
    const showError = (message) => {
        const errorBox = $('#pricing-form-errors');
        errorBox.textContent = message;
        errorBox.hidden = false;
    };
    const openAdd = () => {
        editingId = null;
        form.reset();
        statusInput.value = '1';
        clearError();
        $('#weight-range-modal-title').textContent = 'Add Weight Range';
        $('#weight-range-save-button').textContent = 'Save Weight Range';
        modal.showModal();
        minInput.focus();
    };
    const openEdit = (id) => {
        const item = ranges.find((range) => range.id === id);
        if (!item) return;
        editingId = id;
        minInput.value = Number(item.min_kg).toFixed(3);
        maxInput.value = Number(item.max_kg).toFixed(3);
        priceInput.value = item.price;
        unitInput.value = item.pricePerKg ?? '';
        statusInput.value = item.active ? '1' : '0';
        clearError();
        $('#weight-range-modal-title').textContent = 'Edit Weight Range';
        $('#weight-range-save-button').textContent = 'Save Changes';
        modal.showModal();
        minInput.focus();
    };

    document.querySelectorAll('[data-add-weight-range]').forEach((button) => button.addEventListener('click', openAdd));
    document.querySelectorAll('[data-close-pricing-modal]').forEach((button) => button.addEventListener('click', () => modal.close()));
    modal.addEventListener('click', (event) => { if (event.target === modal) modal.close(); });
    $('#pricing-apply-filters').addEventListener('click', filterRanges);
    $('#pricing-clear-filters').addEventListener('click', () => {
        $('#pricing-search').value = '';
        $('#pricing-status-filter').value = 'all';
        $('#pricing-sort').value = 'weight-asc';
        $('#pricing-per-page').value = '10';
        filterRanges();
    });
    $('#pricing-search').addEventListener('input', filterRanges);
    ['pricing-status-filter', 'pricing-sort', 'pricing-per-page'].forEach((id) => $(`#${id}`).addEventListener('change', filterRanges));
    $('#pricing-previous-page').addEventListener('click', () => { page -= 1; render(); });
    $('#pricing-next-page').addEventListener('click', () => { page += 1; render(); });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        clearError();
        const minKg = Number(minInput.value);
        const maxKg = Number(maxInput.value);
        const price = Number(priceInput.value);
        const active = statusInput.value === '1';
        if (!Number.isFinite(minKg) || !Number.isFinite(maxKg) || minKg < 0 || maxKg <= minKg) {
            showError('Enter valid kilogram values and make sure the maximum weight is greater than the minimum weight.');
            return;
        }
        if (!Number.isFinite(price) || price <= 0) {
            showError('Price must be a positive amount.');
            return;
        }
        const overlap = active && ranges.some((item) => item.active && item.id !== editingId && minKg <= item.max_kg && maxKg >= item.min_kg);
        if (overlap) {
            showError('This range overlaps an existing active range. Adjust the bounds or set this range to inactive.');
            return;
        }
        const payload = { min_weight_kg: minKg, max_weight_kg: maxKg, price, price_per_kg: unitInput.value ? Number(unitInput.value) : null, is_active: active };
        const wasAdding = editingId === null;
        try {
            const url = wasAdding ? rangesUrl : `${rangesUrl}/${editingId}`;
            const response = await request(url, wasAdding ? 'POST' : 'PUT', payload);
            const result = await response.json();
            if (!response.ok) throw new Error(result.message || 'Unable to save range.');
            if (wasAdding) ranges.push(result);
            else ranges = ranges.map((item) => item.id === editingId ? result : item);
            modal.close();
            filterRanges();
            showMessage(wasAdding ? 'Weight range saved.' : 'Weight range updated.');
        } catch (error) {
            showError(error.message || 'Unable to save range. Check your connection and try again.');
        }
    });

    request(rangesUrl).then(async (response) => {
        if (!response.ok) throw new Error('Could not load weight ranges.');
        ranges = await response.json();
        filterRanges();
    }).catch(() => showMessage('Could not load saved weight ranges. Reload the page to try again.', true));
})();
