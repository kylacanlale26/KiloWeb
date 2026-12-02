@extends('layouts.master')

@section('title', 'Announcement Management | KiloWeb')

@section('content')
<div class="admin-layout" id="admin-layout" data-announcements-url="{{ route('admin.announcements.data') }}">
    @include('components.admin_header')
    @include('components.sidebar', ['active' => 'announcements'])

    <main class="admin-main" id="admin-main">
        <div class="admin-main__content announcement-management-content">
            <header class="announcement-page-heading">
                <div>
                    <h1>Announcement Management</h1>
                    <p>Create and manage announcements to keep customers informed about updates, promotions, and important information.</p>
                </div>
                <button class="announcement-primary-button" type="button" data-create-announcement>Create Announcement</button>
            </header>

            <div class="announcement-feedback" id="announcement-feedback" role="status" hidden></div>

            <section class="announcement-summary-grid" aria-label="Announcement summary">
                <article class="announcement-summary-card"><span>Total Announcements</span><strong data-announcement-summary="total">0</strong></article>
                <article class="announcement-summary-card"><span>Published</span><strong data-announcement-summary="published">0</strong></article>
                <article class="announcement-summary-card"><span>Scheduled</span><strong data-announcement-summary="scheduled">0</strong></article>
                <article class="announcement-summary-card"><span>Drafts</span><strong data-announcement-summary="draft">0</strong></article>
            </section>

            <section class="announcement-list-panel" aria-labelledby="announcement-list-title">
                <div class="announcement-list-heading">
                    <h2 id="announcement-list-title">Announcements</h2>
                    <div class="announcement-filters" aria-label="Filter announcements">
                        <label class="visually-hidden" for="announcement-search">Search announcements</label>
                        <input id="announcement-search" type="search" placeholder="Search title or content" autocomplete="off">
                        <label class="visually-hidden" for="announcement-status-filter">Filter by status</label>
                        <select id="announcement-status-filter">
                            <option value="all">All statuses</option>
                            <option>Draft</option><option>Scheduled</option><option>Published</option><option>Expired</option><option>Archived</option>
                        </select>
                        <label class="visually-hidden" for="announcement-category-filter">Filter by category</label>
                        <select id="announcement-category-filter">
                            <option value="all">All categories</option>
                            <option>General</option><option>System Updates</option><option>Promotions</option><option>Maintenance</option><option>Important Notice</option><option>Rewards</option><option>Vouchers</option>
                        </select>
                        <label class="visually-hidden" for="announcement-date-field">Date filter field</label>
                        <select id="announcement-date-field" aria-label="Filter date by">
                            <option value="created">Date Created</option>
                            <option value="publication">Publication Date</option>
                        </select>
                        <label class="visually-hidden" for="announcement-date-from">Date from</label>
                        <input id="announcement-date-from" type="date" aria-label="Date from">
                        <label class="visually-hidden" for="announcement-date-to">Date to</label>
                        <input id="announcement-date-to" type="date" aria-label="Date to">
                        <label class="visually-hidden" for="announcement-sort">Sort announcements</label>
                        <select id="announcement-sort">
                            <option value="newest">Newest First</option>
                            <option value="oldest">Oldest First</option>
                            <option value="title-asc">Title (A–Z)</option>
                            <option value="title-desc">Title (Z–A)</option>
                        </select>
                        <label class="visually-hidden" for="announcement-page-size">Rows per page</label>
                        <select id="announcement-page-size"><option value="10">10 per page</option><option value="25">25 per page</option><option value="50">50 per page</option></select>
                        <button class="announcement-filter-button" id="announcement-apply-filters" type="button">Apply</button>
                        <button class="announcement-clear-filters" id="announcement-clear-filters" type="button">Clear Filters</button>
                    </div>
                </div>

                <div class="announcement-empty-state" id="announcement-empty-state" role="status">
                    <h3>No Announcements Available</h3>
                    <p>Create an announcement to share updates with customers.</p>
                    <button class="announcement-primary-button" type="button" data-create-announcement>Create Announcement</button>
                </div>

                <div class="announcement-table-wrap" id="announcement-table-wrap" hidden>
                    <table class="announcement-table">
                        <thead><tr>
                            <th scope="col">Announcement</th>
                            <th scope="col">Category</th>
                            <th scope="col">Publication</th>
                            <th scope="col">Audience</th>
                            <th scope="col">Date Created</th>
                            <th scope="col">Publication Date</th>
                            <th scope="col">Expiration Date</th>
                            <th scope="col">Status</th>
                            <th scope="col">Actions</th>
                        </tr></thead>
                        <tbody id="announcement-table-body"></tbody>
                    </table>
                </div>
                <footer class="announcement-pagination" id="announcement-pagination" hidden>
                    <span id="announcement-record-count"></span>
                    <div>
                        <button class="announcement-page-button" id="announcement-previous-page" type="button">Previous</button>
                        <span id="announcement-page-indicator">Page 1 of 1</span>
                        <button class="announcement-page-button" id="announcement-next-page" type="button">Next</button>
                    </div>
                </footer>
            </section>
        </div>
    </main>
</div>

<dialog class="announcement-dialog" id="announcement-form-dialog" aria-labelledby="announcement-form-title">
    <div class="announcement-dialog-heading">
        <h2 id="announcement-form-title">Create Announcement</h2>
        <button class="announcement-dialog-close" type="button" data-close-announcement-form aria-label="Close form">×</button>
    </div>
    <form id="announcement-form">
        <div class="announcement-form-error" id="announcement-form-error" role="alert" hidden></div>
        <fieldset>
            <legend>Announcement Information</legend>
            <label for="announcement-title">Announcement Title</label>
            <input id="announcement-title" name="title" type="text" maxlength="160" required>
            <label for="announcement-content">Announcement Content</label>
            <textarea id="announcement-content" name="content" rows="6" maxlength="5000" required></textarea>
            <label for="announcement-category">Category</label>
            <select id="announcement-category" name="category" required>
                <option value="">Select a category</option>
                <option>General</option><option>System Updates</option><option>Promotions</option><option>Maintenance</option><option>Important Notice</option><option>Rewards</option><option>Vouchers</option>
            </select>
            <label for="announcement-recipient">Send to Customer <span>(optional; leave as All customers to make this public)</span></label>
            <select id="announcement-recipient" name="recipient_user_id">
                <option value="">All customers</option>
                @foreach ($customers as $customer)
                    <option value="{{ $customer->id }}">{{ $customer->name }} — {{ $customer->email }} ({{ $customer->account_status }})</option>
                @endforeach
            </select>
        </fieldset>
        <fieldset>
            <legend>Publication Settings</legend>
            <label for="announcement-publication-option">Publication Option</label>
            <select id="announcement-publication-option" name="publication_option" required>
                <option value="draft">Save as Draft</option>
                <option value="publish">Publish Immediately</option>
                <option value="schedule">Schedule Publication</option>
                <option value="notification_only">Notification only</option>
            </select>
            <p class="announcement-notification-only-help" id="announcement-notification-only-help" hidden>The notification will appear in the customer’s notification list and will not appear on announcement pages.</p>
            <div class="announcement-schedule-fields" id="announcement-schedule-fields" hidden>
                <div>
                    <label for="announcement-publication-date">Publication Date</label>
                    <input id="announcement-publication-date" name="publication_date" type="date">
                </div>
                <div>
                    <label for="announcement-publication-time">Publication Time</label>
                    <input id="announcement-publication-time" name="publication_time" type="time">
                </div>
            </div>
            <label for="announcement-expiration-date">Expiration Date <span>(optional)</span></label>
            <input id="announcement-expiration-date" name="expiration_date" type="date">
        </fieldset>
        <div class="announcement-dialog-actions">
            <button class="announcement-secondary-button" type="button" data-close-announcement-form>Cancel</button>
            <button class="announcement-secondary-button" type="button" id="announcement-save-draft">Save Draft</button>
            <button class="announcement-primary-button" type="submit" id="announcement-submit">Publish Announcement</button>
        </div>
    </form>
</dialog>

<dialog class="announcement-dialog announcement-preview-dialog" id="announcement-preview-dialog" aria-labelledby="announcement-preview-dialog-title">
    <div class="announcement-dialog-heading">
        <h2 id="announcement-preview-dialog-title">Announcement Preview</h2>
        <button class="announcement-dialog-close" type="button" data-close-announcement-preview aria-label="Close preview">×</button>
    </div>
    <article class="announcement-customer-preview">
        <div class="announcement-preview-meta"><span id="announcement-preview-category"></span><time id="announcement-preview-date"></time></div>
        <h3 id="announcement-preview-title"></h3>
        <div class="announcement-preview-attachment" id="announcement-preview-attachment" hidden></div>
        <p id="announcement-preview-content"></p>
    </article>
    <div class="announcement-dialog-actions"><button class="announcement-secondary-button" type="button" data-close-announcement-preview>Close</button></div>
</dialog>
@endsection

@push('scripts')
    @vite('resources/js/app.js')
@endpush
