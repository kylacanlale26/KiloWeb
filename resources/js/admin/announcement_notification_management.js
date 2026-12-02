(() => {
    const tableBody = document.getElementById('announcement-table-body');
    if (!tableBody) return;

    const $ = (selector) => document.querySelector(selector);
    const form = $('#announcement-form');
    const formDialog = $('#announcement-form-dialog');
    const previewDialog = $('#announcement-preview-dialog');
    const feedback = $('#announcement-feedback');
    const emptyState = $('#announcement-empty-state');
    const tableWrap = $('#announcement-table-wrap');
    const pagination = $('#announcement-pagination');
    const allowedTypes = ['image/png', 'image/jpeg', 'image/webp', 'application/pdf'];
    const maxFileSize = 5 * 1024 * 1024;
    let announcements = [];
    const apiUrl = document.querySelector('[data-announcements-url]')?.dataset.announcementsUrl || '/admin/announcements/data';
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const api = async (url, options = {}) => {
        const response = await fetch(url, { ...options, credentials: 'same-origin', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf, ...(options.headers || {}) } });
        const data = await response.json().catch(() => ({}));
        if (!response.ok) throw new Error(data.message || Object.values(data.errors || {}).flat()[0] || 'Could not save announcement.');
        return data;
    };
    const statusUrl = (item) => `/admin/announcements/${item.id}/status`;
    const saveItem = (item) => { const index = announcements.findIndex((record) => String(record.id) === String(item.id)); if (index < 0) announcements.unshift(item); else announcements[index] = item; };
    let filtered = [];
    let page = 1;
    let editingId = null;
    let attachedAsset = null;
    let assetFromExisting = null;
    let keepAttachmentOnClose = false;

    const localDateTime = (date) => {
        const two = (number) => String(number).padStart(2, '0');
        return `${date.getFullYear()}-${two(date.getMonth() + 1)}-${two(date.getDate())}T${two(date.getHours())}:${two(date.getMinutes())}`;
    };
    const formatDate = (value, includeTime = false) => {
        if (!value) return '—';
        const date = new Date(value);
        if (Number.isNaN(date.getTime())) return '—';
        return date.toLocaleString('en-PH', includeTime
            ? { year: 'numeric', month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' }
            : { year: 'numeric', month: 'short', day: 'numeric' });
    };
    const effectiveStatus = (item) => {
        const now = Date.now();
        if (item.status === 'Archived') return 'Archived';
        if (item.expirationDate && new Date(`${item.expirationDate}T23:59:59`).getTime() < now && ['Published', 'Scheduled'].includes(item.status)) return 'Expired';
        if (item.status === 'Scheduled' && item.publicationAt && new Date(item.publicationAt).getTime() <= now) return 'Published';
        return item.status;
    };
    const syncStatuses = () => {
        announcements.forEach((item) => { item.status = effectiveStatus(item); });
    };
    const showMessage = (message, isError = false) => {
        feedback.textContent = message;
        feedback.className = `announcement-feedback${isError ? ' is-error' : ''}`;
        feedback.hidden = false;
        window.setTimeout(() => { feedback.hidden = true; }, 4000);
    };
    const summarize = () => {
        syncStatuses();
        const count = (status) => announcements.filter((item) => item.status === status).length;
        $('[data-announcement-summary="total"]').textContent = announcements.length.toLocaleString();
        $('[data-announcement-summary="published"]').textContent = count('Published').toLocaleString();
        $('[data-announcement-summary="scheduled"]').textContent = count('Scheduled').toLocaleString();
        $('[data-announcement-summary="draft"]').textContent = count('Draft').toLocaleString();
    };
    const inDateRange = (item) => {
        const field = $('#announcement-date-field').value === 'publication' ? item.publicationAt : item.createdAt;
        const value = field ? field.slice(0, 10) : '';
        const from = $('#announcement-date-from').value;
        const to = $('#announcement-date-to').value;
        return (!from || (value && value >= from)) && (!to || (value && value <= to));
    };
    const applyFilters = () => {
        syncStatuses();
        const search = $('#announcement-search').value.trim().toLocaleLowerCase();
        const status = $('#announcement-status-filter').value;
        const category = $('#announcement-category-filter').value;
        const sort = $('#announcement-sort').value;
        filtered = announcements.filter((item) => {
            const matchesSearch = !search || `${item.title} ${item.content}`.toLocaleLowerCase().includes(search);
            const matchesStatus = status === 'all' || item.status === status;
            const matchesCategory = category === 'all' || item.category === category;
            return matchesSearch && matchesStatus && matchesCategory && inDateRange(item);
        });
        filtered.sort((a, b) => {
            if (sort === 'oldest') return a.createdAt.localeCompare(b.createdAt);
            if (sort === 'title-asc') return a.title.localeCompare(b.title);
            if (sort === 'title-desc') return b.title.localeCompare(a.title);
            return b.createdAt.localeCompare(a.createdAt);
        });
        page = 1;
        render();
    };

    const makeActions = (item) => {
        const menu = document.createElement('details');
        menu.className = 'announcement-actions-menu';
        const summary = document.createElement('summary');
        summary.textContent = 'Actions';
        const options = document.createElement('div');
        options.className = 'announcement-actions-options';
        const actions = [['view', 'View'], ['edit', 'Edit']];
        if (item.status === 'Draft') actions.push(['publish', 'Publish']);
        if (item.status !== 'Archived') actions.push(['schedule', 'Schedule']);
        if (item.status === 'Published') actions.push(['unpublish', 'Unpublish']);
        if (item.status !== 'Archived') actions.push(['archive', 'Archive']);
        actions.push(['delete', 'Delete', 'is-danger']);
        actions.forEach(([action, label, extra = '']) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = `announcement-action-button ${extra}`.trim();
            button.dataset.announcementAction = action;
            button.dataset.announcementId = String(item.id);
            button.textContent = label;
            options.append(button);
        });
        menu.append(summary, options);
        return menu;
    };
    const render = () => {
        summarize();
        const pageSize = Number($('#announcement-page-size').value) || 10;
        const pageCount = Math.max(1, Math.ceil(filtered.length / pageSize));
        page = Math.min(page, pageCount);
        const start = (page - 1) * pageSize;
        tableBody.replaceChildren();
        filtered.slice(start, start + pageSize).forEach((item) => {
            const row = document.createElement('tr');
            const titleCell = document.createElement('td');
            titleCell.className = 'announcement-title-cell';
            const title = document.createElement('strong');
            title.textContent = item.title;
            const excerpt = document.createElement('span');
            excerpt.textContent = item.content;
            titleCell.append(title, excerpt);
            row.append(titleCell);

            const categoryCell = document.createElement('td');
            categoryCell.className = 'announcement-category';
            categoryCell.textContent = item.category;
            row.append(categoryCell);

            const audienceCell = document.createElement('td');
            audienceCell.className = 'announcement-category';
            audienceCell.textContent = item.recipientName
                ? `${item.recipientName}${item.recipientEmail ? ` (${item.recipientEmail})` : ''}`
                : 'All customers';
            row.append(audienceCell);

            [formatDate(item.createdAt), formatDate(item.publicationAt, true), formatDate(item.expirationDate)].forEach((text) => {
                const cell = document.createElement('td');
                cell.textContent = text;
                row.append(cell);
            });

            const statusCell = document.createElement('td');
            const status = document.createElement('span');
            status.className = `announcement-status is-${item.status.toLowerCase()}`;
            status.textContent = item.status;
            statusCell.append(status);
            row.append(statusCell);

            const actionCell = document.createElement('td');
            actionCell.append(makeActions(item));
            row.append(actionCell);
            tableBody.append(row);
        });

        const hasResults = filtered.length > 0;
        emptyState.hidden = hasResults;
        tableWrap.hidden = !hasResults;
        pagination.hidden = !hasResults;
        if (announcements.length && !hasResults) {
            emptyState.querySelector('h3').textContent = 'No Matching Announcements';
            emptyState.querySelector('p').textContent = 'Try changing or clearing your search and filters.';
        } else {
            emptyState.querySelector('h3').textContent = 'No Announcements Available';
            emptyState.querySelector('p').textContent = 'Create an announcement to share updates with customers.';
        }
        const first = filtered.length ? start + 1 : 0;
        const last = Math.min(start + pageSize, filtered.length);
        $('#announcement-record-count').textContent = `Showing ${first}–${last} of ${filtered.length} announcements`;
        $('#announcement-page-indicator').textContent = `Page ${page} of ${pageCount}`;
        $('#announcement-previous-page').disabled = page <= 1;
        $('#announcement-next-page').disabled = page >= pageCount;
    };

    const setAttachmentPreview = (container, asset) => {
        container.replaceChildren();
        container.hidden = !asset;
        if (!asset) return;
        if (asset.type.startsWith('image/')) {
            const image = document.createElement('img');
            image.src = asset.url;
            image.alt = asset.name;
            container.append(image);
        } else {
            const link = document.createElement('a');
            link.href = asset.url;
            link.target = '_blank';
            link.rel = 'noopener';
            link.textContent = asset.name;
            container.append(link);
        }
    };
    const setFormError = (message) => {
        const error = $('#announcement-form-error');
        error.textContent = message;
        error.hidden = false;
    };
    const clearFormError = () => {
        const error = $('#announcement-form-error');
        error.textContent = '';
        error.hidden = true;
    };
    const updatePublicationControls = () => {
        const option = $('#announcement-publication-option').value;
        const schedule = option === 'schedule';
        $('#announcement-schedule-fields').hidden = !schedule;
        $('#announcement-publication-date').required = schedule;
        $('#announcement-publication-time').required = schedule;
        $('#announcement-submit').textContent = option === 'schedule'
            ? 'Schedule Announcement'
            : (option === 'draft' ? 'Save Draft' : 'Publish Announcement');
        $('#announcement-save-draft').hidden = option === 'draft';
    };
    const openCreate = () => {
        editingId = null;
        form.reset();
        attachedAsset = null;
        assetFromExisting = null;
        setAttachmentPreview($('#announcement-attachment-preview'), null);
        $('#announcement-form-title').textContent = 'Create Announcement';
        $('#announcement-publication-option').value = 'draft';
        $('#announcement-publication-date').value = '';
        $('#announcement-publication-time').value = '';
        $('#announcement-expiration-date').value = '';
        clearFormError();
        updatePublicationControls();
        formDialog.showModal();
        $('#announcement-title').focus();
    };
    const openEdit = (item, schedule = false) => {
        editingId = item.id;
        attachedAsset = item.attachment || null;
        assetFromExisting = item.attachment?.url || null;
        $('#announcement-title').value = item.title;
        $('#announcement-content').value = item.content;
        $('#announcement-category').value = item.category;
        $('#announcement-recipient').value = item.recipientUserId ? String(item.recipientUserId) : '';
        $('#announcement-attachment').value = '';
        setAttachmentPreview($('#announcement-attachment-preview'), attachedAsset);
        $('#announcement-publication-option').value = schedule || item.status === 'Scheduled' ? 'schedule' : (item.status === 'Published' ? 'publish' : 'draft');
        $('#announcement-publication-date').value = item.publicationAt ? item.publicationAt.slice(0, 10) : '';
        $('#announcement-publication-time').value = item.publicationAt ? item.publicationAt.slice(11, 16) : '';
        $('#announcement-expiration-date').value = item.expirationDate || '';
        $('#announcement-form-title').textContent = 'Edit Announcement';
        clearFormError();
        updatePublicationControls();
        formDialog.showModal();
        $('#announcement-title').focus();
    };
    const showPreview = (item) => {
        $('#announcement-preview-title').textContent = item.title;
        $('#announcement-preview-category').textContent = item.category;
        $('#announcement-preview-date').textContent = item.publicationAt ? `Posted ${formatDate(item.publicationAt, true)}` : 'Not published';
        $('#announcement-preview-content').textContent = item.content;
        setAttachmentPreview($('#announcement-preview-attachment'), item.attachment);
        previewDialog.showModal();
    };

    document.querySelectorAll('[data-create-announcement]').forEach((button) => button.addEventListener('click', openCreate));
    document.querySelectorAll('[data-close-announcement-form]').forEach((button) => button.addEventListener('click', () => formDialog.close()));
    document.querySelectorAll('[data-close-announcement-preview]').forEach((button) => button.addEventListener('click', () => previewDialog.close()));
    [formDialog, previewDialog].forEach((dialog) => dialog.addEventListener('click', (event) => { if (event.target === dialog) dialog.close(); }));
    formDialog.addEventListener('close', () => {
        if (!keepAttachmentOnClose && attachedAsset?.url.startsWith('blob:') && attachedAsset.url !== assetFromExisting) URL.revokeObjectURL(attachedAsset.url);
        keepAttachmentOnClose = false;
        attachedAsset = null;
        assetFromExisting = null;
    });
    $('#announcement-publication-option').addEventListener('change', updatePublicationControls);
    $('#announcement-attachment').addEventListener('change', (event) => {
        const file = event.target.files?.[0];
        if (!file) return;
        if (!allowedTypes.includes(file.type)) {
            event.target.value = '';
            setFormError('Choose a PNG, JPEG, WebP image, or PDF attachment.');
            return;
        }
        if (file.size > maxFileSize) {
            event.target.value = '';
            setFormError('The attachment must be 5 MB or smaller.');
            return;
        }
        clearFormError();
        if (attachedAsset?.url.startsWith('blob:') && attachedAsset.url !== assetFromExisting) URL.revokeObjectURL(attachedAsset.url);
        attachedAsset = { name: file.name, type: file.type, url: URL.createObjectURL(file) };
        setAttachmentPreview($('#announcement-attachment-preview'), attachedAsset);
    });

    const saveAnnouncement = async (forceDraft = false) => {
        clearFormError();
        const title = $('#announcement-title').value.trim();
        const content = $('#announcement-content').value.trim();
        const category = $('#announcement-category').value;
        const option = forceDraft ? 'draft' : $('#announcement-publication-option').value;
        const pubDate = $('#announcement-publication-date').value;
        const pubTime = $('#announcement-publication-time').value;
        const expirationDate = $('#announcement-expiration-date').value;
        if (!title || !content || !category) { setFormError('Enter a title and content, and choose a category.'); return; }
        if (option === 'schedule' && (!pubDate || !pubTime || new Date(`${pubDate}T${pubTime}`).getTime() <= Date.now())) { setFormError('Choose a future publication date and time.'); return; }
        if (expirationDate && option === 'schedule' && new Date(`${expirationDate}T23:59:59`).getTime() <= new Date(`${pubDate}T${pubTime}`).getTime()) { setFormError('Expiration date must be after the publication date.'); return; }
        const body = new FormData();
        body.append('title', title); body.append('content', content); body.append('category', category); body.append('publication_option', option);
        body.append('recipient_user_id', $('#announcement-recipient').value);
        if (option === 'schedule') { body.append('publication_date', pubDate); body.append('publication_time', pubTime); }
        if (expirationDate) body.append('expiration_date', expirationDate);
        const file = $('#announcement-attachment').files?.[0]; if (file) body.append('attachment', file);
        const wasEditing = editingId !== null;
        if (wasEditing) body.append('_method', 'PUT');
        $('#announcement-submit').disabled = true;
        $('#announcement-save-draft').disabled = true;
        try {
            const saved = await api(wasEditing ? `/admin/announcements/${editingId}` : '/admin/announcements', { method: 'POST', body });
            saveItem(saved);
            keepAttachmentOnClose = true; formDialog.close(); applyFilters();
            showMessage(wasEditing ? 'Announcement updated.' : 'Announcement created.');
        } catch (error) { setFormError(error.message); }
        finally { $('#announcement-submit').disabled = false; $('#announcement-save-draft').disabled = false; }
    };
    form.addEventListener('submit', (event) => { event.preventDefault(); saveAnnouncement(false); });
    $('#announcement-save-draft').addEventListener('click', () => saveAnnouncement(true));

    const changeStatus = async (item, status) => { try { saveItem(await api(statusUrl(item), { method: 'PATCH', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ status }) })); applyFilters(); showMessage(`Announcement ${status.toLowerCase()}.`); } catch (error) { showMessage(error.message, true); } };

    tableBody.addEventListener('click', (event) => {
        const button = event.target.closest('[data-announcement-action]');
        if (!button) return;
        const item = announcements.find((announcement) => String(announcement.id) === button.dataset.announcementId);
        if (!item) return;
        button.closest('details')?.removeAttribute('open');
        switch (button.dataset.announcementAction) {
            case 'view': showPreview(item); break;
            case 'edit': openEdit(item); break;
            case 'schedule': openEdit(item, true); break;
            case 'publish':
                if (window.confirm(`Publish “${item.title}” now?`)) changeStatus(item, 'Published');
                break;
            case 'unpublish':
                if (window.confirm(`Unpublish “${item.title}”? It will no longer be shown as active.`)) changeStatus(item, 'Draft');
                break;
            case 'archive':
                if (window.confirm(`Archive “${item.title}”?`)) changeStatus(item, 'Archived');
                break;
            case 'delete':
                if (window.confirm(`Delete “${item.title}”?`)) api(`/admin/announcements/${item.id}`, { method: 'DELETE' }).then(() => { announcements = announcements.filter((record) => String(record.id) !== String(item.id)); applyFilters(); showMessage('Announcement deleted.'); }).catch((error) => showMessage(error.message, true));
                break;
            default: break;
        }
    });

    $('#announcement-apply-filters').addEventListener('click', applyFilters);
    $('#announcement-clear-filters').addEventListener('click', () => {
        $('#announcement-search').value = '';
        $('#announcement-status-filter').value = 'all';
        $('#announcement-category-filter').value = 'all';
        $('#announcement-date-field').value = 'created';
        $('#announcement-date-from').value = '';
        $('#announcement-date-to').value = '';
        $('#announcement-sort').value = 'newest';
        $('#announcement-page-size').value = '10';
        applyFilters();
    });
    $('#announcement-search').addEventListener('input', applyFilters);
    ['announcement-status-filter', 'announcement-category-filter', 'announcement-date-field', 'announcement-date-from', 'announcement-date-to', 'announcement-sort', 'announcement-page-size'].forEach((id) => {
        $(`#${id}`).addEventListener('change', applyFilters);
    });
    $('#announcement-previous-page').addEventListener('click', () => { page -= 1; render(); });
    $('#announcement-next-page').addEventListener('click', () => { page += 1; render(); });

    updatePublicationControls();
    api(apiUrl).then((records) => { announcements = records; applyFilters(); }).catch((error) => { applyFilters(); showMessage(error.message, true); });
    window.setInterval(() => { const before = announcements.map((item) => `${item.id}:${item.status}`).join('|'); syncStatuses(); if (before !== announcements.map((item) => `${item.id}:${item.status}`).join('|')) applyFilters(); }, 30000);
})();
