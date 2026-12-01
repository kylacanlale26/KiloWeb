(() => {
    const body = document.getElementById('account-table-body');
    if (!body) return;

    const $ = (selector) => document.querySelector(selector);
    const formDialog = $('#customer-form-dialog');
    const detailsDialog = $('#customer-details-dialog');
    const statusDialog = $('#customer-status-dialog');
    const form = $('#customer-form');
    const feedback = $('#account-feedback');
    const emptyState = $('#account-empty-state');
    const tableWrap = $('#account-table-wrap');
    const pagination = $('#account-pagination');
    const accountsUrl = document.getElementById('admin-layout').dataset.accountsUrl;
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const request = (url, method = 'GET', body = null) => fetch(url, {
        method,
        credentials: 'same-origin',
        headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
        ...(body ? { body: JSON.stringify(body) } : {}),
    });
    let accounts = [];
    let filteredAccounts = [];
    let currentPage = 1;
    let editingId = null;
    let selectedStatusId = null;

    const parseDate = (isoDate) => isoDate ? new Date(/^\d{4}-\d{2}-\d{2}$/.test(isoDate) ? `${isoDate}T00:00:00` : isoDate) : null;
    const formatDate = (isoDate) => {
        const date = parseDate(isoDate);
        return date ? date.toLocaleDateString('en-PH', { year: 'numeric', month: 'short', day: 'numeric' }) : '—';
    };
    const showMessage = (message, isError = false) => {
        feedback.textContent = message;
        feedback.className = `account-feedback${isError ? ' is-error' : ''}`;
        feedback.hidden = false;
        window.setTimeout(() => { feedback.hidden = true; }, 3500);
    };
    const dateInSelectedPeriod = (record) => {
        const fromValue = $('#account-date-from').value;
        const toValue = $('#account-date-to').value;
        return (!fromValue || record.registered >= fromValue) && (!toValue || record.registered <= toValue);
    };
    const updateSummary = () => {
        const activeCount = accounts.filter((account) => account.status === 'Active').length;
        const inactiveCount = accounts.filter((account) => account.status === 'Inactive').length;
        const newCount = accounts.filter(dateInSelectedPeriod).length;
        $('[data-account-summary="total"]').textContent = accounts.length.toLocaleString();
        $('[data-account-summary="active"]').textContent = activeCount.toLocaleString();
        $('[data-account-summary="inactive"]').textContent = inactiveCount.toLocaleString();
        $('[data-account-summary="new"]').textContent = newCount.toLocaleString();
    };

    const setStatusClass = (status) => `account-status-pill is-${status.toLowerCase()}`;
    const makeActionMenu = (account) => {
        const details = document.createElement('details');
        details.className = 'account-actions-menu';
        const summary = document.createElement('summary');
        summary.textContent = 'Actions';
        details.append(summary);
        const menu = document.createElement('div');
        menu.className = 'account-actions-options';
        [
            ['view', 'View Details', ''],
            ['edit', 'Edit Account', ''],
            ['status', 'Change Account Status', ''],
            ['delete', 'Delete Account', 'is-danger'],
        ].forEach(([action, label, style]) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = style;
            button.dataset.accountAction = action;
            button.dataset.customerId = String(account.id);
            button.textContent = label;
            menu.append(button);
        });
        details.append(menu);
        return details;
    };

    const render = () => {
        updateSummary();
        const pageSize = Number($('#account-page-size').value) || 10;
        const pageCount = Math.max(1, Math.ceil(filteredAccounts.length / pageSize));
        currentPage = Math.min(currentPage, pageCount);
        const start = (currentPage - 1) * pageSize;
        body.replaceChildren();

        filteredAccounts.slice(start, start + pageSize).forEach((account) => {
            const row = document.createElement('tr');
            const values = [
                { text: `CUS-${String(account.id).padStart(4, '0')}`, className: 'account-customer-id' },
                { text: account.name },
                { text: account.email },
                { text: account.phone || '—' },
                { text: formatDate(account.registered) },
                { text: account.lastLogin ? new Date(account.lastLogin).toLocaleString('en-PH', { dateStyle: 'medium', timeStyle: 'short' }) : 'Not available' },
            ];
            values.forEach(({ text, className = '' }) => {
                const cell = document.createElement('td');
                cell.textContent = text;
                if (className) cell.className = className;
                row.append(cell);
            });
            const statusCell = document.createElement('td');
            const status = document.createElement('span');
            status.className = setStatusClass(account.status);
            status.textContent = account.status;
            statusCell.append(status);
            row.append(statusCell);
            const actionCell = document.createElement('td');
            actionCell.append(makeActionMenu(account));
            row.append(actionCell);
            body.append(row);
        });

        const hasResults = filteredAccounts.length > 0;
        emptyState.hidden = hasResults;
        tableWrap.hidden = !hasResults;
        pagination.hidden = !hasResults;
        if (accounts.length && !hasResults) {
            emptyState.querySelector('h3').textContent = 'No Matching Customer Accounts';
            emptyState.querySelector('p').textContent = 'Try changing or clearing your search and filters.';
        } else {
            emptyState.querySelector('h3').textContent = 'No Customer Accounts Available';
            emptyState.querySelector('p').textContent = 'Customer accounts will appear here when available.';
        }
        const firstRecord = filteredAccounts.length ? start + 1 : 0;
        const lastRecord = Math.min(start + pageSize, filteredAccounts.length);
        $('#account-record-count').textContent = `Showing ${firstRecord}–${lastRecord} of ${filteredAccounts.length} customers`;
        $('#account-page-indicator').textContent = `Page ${currentPage} of ${pageCount}`;
        $('#account-previous-page').disabled = currentPage <= 1;
        $('#account-next-page').disabled = currentPage >= pageCount;
    };

    const applyFilters = () => {
        const query = $('#account-search').value.trim().toLocaleLowerCase();
        const selectedStatus = $('#account-status-filter').value;
        const sort = $('#account-sort').value;
        filteredAccounts = accounts.filter((account) => {
            const matchesSearch = !query || `cus-${String(account.id).padStart(4, '0')} ${account.name} ${account.email}`.toLocaleLowerCase().includes(query);
            const matchesStatus = selectedStatus === 'all' || account.status === selectedStatus;
            return matchesSearch && matchesStatus && dateInSelectedPeriod(account);
        });
        filteredAccounts.sort((a, b) => {
            if (sort === 'oldest') return a.registered.localeCompare(b.registered);
            if (sort === 'name-asc') return a.name.localeCompare(b.name);
            if (sort === 'name-desc') return b.name.localeCompare(a.name);
            return b.registered.localeCompare(a.registered);
        });
        currentPage = 1;
        render();
    };

    const resetFormError = () => {
        const error = $('#account-form-error');
        error.hidden = true;
        error.textContent = '';
    };
    const openEdit = (account) => {
        editingId = account.id;
        $('#customer-name').value = account.name;
        $('#customer-email').value = account.email;
        $('#customer-phone').value = account.phone;
        $('#customer-form-title').textContent = 'Edit Customer Account';
        $('#customer-form-submit').textContent = 'Save Changes';
        resetFormError();
        formDialog.showModal();
        $('#customer-name').focus();
    };
    const viewDetails = (account) => {
        const values = {
            id: `CUS-${String(account.id).padStart(4, '0')}`,
            name: account.name,
            email: account.email,
            phone: account.phone || 'Not provided',
            registered: formatDate(account.registered),
            lastLogin: account.lastLogin || 'Not available',
            status: account.status,
            totalTransactions: String(account.totalTransactions ?? 0),
            totalWeight: `${Number(account.totalWeightKg ?? 0).toFixed(3)} kg`,
            totalAmount: `₱${Number(account.totalAmountSpent ?? 0).toFixed(2)}`,
            recentTransactions: account.recentTransactions || 'No transaction records available.',
        };
        Object.entries(values).forEach(([key, value]) => {
            $(`[data-customer-detail="${key}"]`).textContent = value;
        });
        $('#customer-transactions-link').href = `/admin/transactions?customer_id=${encodeURIComponent(account.id)}`;
        detailsDialog.showModal();
    };

    document.querySelectorAll('[data-close-account-dialog]').forEach((button) => button.addEventListener('click', () => formDialog.close()));
    document.querySelectorAll('[data-close-account-details]').forEach((button) => button.addEventListener('click', () => detailsDialog.close()));
    document.querySelectorAll('[data-close-status-dialog]').forEach((button) => button.addEventListener('click', () => statusDialog.close()));
    [formDialog, detailsDialog, statusDialog].forEach((dialog) => dialog.addEventListener('click', (event) => {
        if (event.target === dialog) dialog.close();
    }));

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        resetFormError();
        const name = $('#customer-name').value.trim();
        const email = $('#customer-email').value.trim();
        const phone = $('#customer-phone').value.trim();
        const sameEmail = accounts.some((account) => account.email.toLocaleLowerCase() === email.toLocaleLowerCase() && account.id !== editingId);
        if (!name || !email) {
            $('#account-form-error').textContent = 'Name and email address are required.';
            $('#account-form-error').hidden = false;
            return;
        }
        if (sameEmail) {
            $('#account-form-error').textContent = 'That email address is already in use.';
            $('#account-form-error').hidden = false;
            return;
        }
        const accountExists = accounts.some((account) => account.id === editingId);
        if (!accountExists) return;
        try {
            const response = await request(`${accountsUrl}/${editingId}`, 'PUT', { name, email, phone });
            const result = await response.json();
            if (!response.ok) throw new Error(result.message || Object.values(result.errors || {}).flat()[0] || 'Unable to save customer details.');
            accounts = accounts.map((account) => account.id === editingId ? result : account);
            formDialog.close();
            applyFilters();
            showMessage('Customer details updated.');
        } catch (error) {
            $('#account-form-error').textContent = error.message || 'Unable to save customer details.';
            $('#account-form-error').hidden = false;
        }
    });

    body.addEventListener('click', (event) => {
        const button = event.target.closest('[data-account-action]');
        if (!button) return;
        const account = accounts.find((item) => String(item.id) === button.dataset.customerId);
        if (!account) return;
        button.closest('details')?.removeAttribute('open');
        switch (button.dataset.accountAction) {
            case 'view': viewDetails(account); break;
            case 'edit': openEdit(account); break;
            case 'status':
                selectedStatusId = account.id;
                $('#status-customer-label').textContent = `Choose a new status for ${account.name}.`;
                $('#customer-new-status').value = account.status;
                statusDialog.showModal();
                break;
            case 'delete':
                if (window.confirm(`Deactivate ${account.name}'s account? Their account and transaction history will be kept.`)) {
                    updateStatus(account, 'Inactive');
                }
                break;
            default: break;
        }
    });

    const updateStatus = async (account, nextStatus) => {
        try {
            const response = await request(`${accountsUrl}/${account.id}/status`, 'PATCH', { status: nextStatus });
            const result = await response.json();
            if (!response.ok) throw new Error(result.message || 'Unable to update account status.');
            accounts = accounts.map((item) => item.id === account.id ? { ...item, status: result.status } : item);
            statusDialog.close();
            applyFilters();
            showMessage(`Account status changed to ${result.status}.`);
        } catch (error) {
            showMessage(error.message || 'Unable to update account status.', true);
        }
    };

    $('#customer-status-form').addEventListener('submit', (event) => {
        event.preventDefault();
        const account = accounts.find((item) => item.id === selectedStatusId);
        const nextStatus = $('#customer-new-status').value;
        if (!account || !window.confirm(`Change ${account.name}'s account status to ${nextStatus}?`)) return;
        updateStatus(account, nextStatus);
    });

    $('#account-apply-filters').addEventListener('click', applyFilters);
    $('#account-clear-filters').addEventListener('click', () => {
        $('#account-search').value = '';
        $('#account-status-filter').value = 'all';
        $('#account-date-from').value = '';
        $('#account-date-to').value = '';
        $('#account-sort').value = 'newest';
        $('#account-page-size').value = '10';
        applyFilters();
    });
    ['account-search', 'account-status-filter', 'account-date-from', 'account-date-to', 'account-sort', 'account-page-size'].forEach((id) => {
        $(`#${id}`).addEventListener(id === 'account-search' ? 'input' : 'change', applyFilters);
    });
    $('#account-previous-page').addEventListener('click', () => { currentPage -= 1; render(); });
    $('#account-next-page').addEventListener('click', () => { currentPage += 1; render(); });

    request(accountsUrl).then(async (response) => {
        if (!response.ok) throw new Error('Could not load customer accounts.');
        accounts = await response.json();
        applyFilters();
    }).catch((error) => {
        showMessage(error.message || 'Could not load customer accounts.', true);
    });
})();
