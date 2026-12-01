@extends('layouts.master')

@section('title', 'Account Management | KiloWeb')

@section('content')
<div class="admin-layout" id="admin-layout" data-accounts-url="{{ route('admin.accounts.index') }}">
    @include('components.admin_header')
    @include('components.sidebar', ['active' => 'account-management'])

    <main class="admin-main" id="admin-main">
        <div class="admin-main__content account-management-content">
            <header class="account-page-heading">
                <div>
                    <h1>Account Management</h1>
                    <p>Manage registered customer accounts and monitor their account information and access status.</p>
                </div>
            </header>

            <div class="account-feedback" id="account-feedback" role="status" hidden></div>

            <section class="account-summary-grid" aria-label="Customer account summary">
                <article class="account-summary-card"><span>Total Customers</span><strong data-account-summary="total">0</strong></article>
                <article class="account-summary-card"><span>Active Accounts</span><strong data-account-summary="active">0</strong></article>
                <article class="account-summary-card"><span>Inactive Accounts</span><strong data-account-summary="inactive">0</strong></article>
                <article class="account-summary-card"><span>New Registrations</span><strong data-account-summary="new">0</strong></article>
            </section>

            <section class="account-table-panel" aria-labelledby="customer-accounts-heading">
                <div class="account-table-heading">
                    <h2 id="customer-accounts-heading">Customer Accounts</h2>
                    <div class="account-filters" aria-label="Filter customer accounts">
                        <label class="visually-hidden" for="account-search">Search by customer ID, name, or email</label>
                        <input id="account-search" type="search" placeholder="Search ID, name, or email" autocomplete="off">
                        <label class="visually-hidden" for="account-status-filter">Account status</label>
                        <select id="account-status-filter">
                            <option value="all">All statuses</option>
                            <option value="Active">Active</option>
                            <option value="Inactive">Inactive</option>
                            <option value="Suspended">Suspended</option>
                        </select>
                        <label class="visually-hidden" for="account-date-from">Registration date from</label>
                        <input id="account-date-from" type="date" aria-label="Registration date from">
                        <label class="visually-hidden" for="account-date-to">Registration date to</label>
                        <input id="account-date-to" type="date" aria-label="Registration date to">
                        <label class="visually-hidden" for="account-sort">Sort customer accounts</label>
                        <select id="account-sort">
                            <option value="newest">Newest Registered</option>
                            <option value="oldest">Oldest Registered</option>
                            <option value="name-asc">Name (A–Z)</option>
                            <option value="name-desc">Name (Z–A)</option>
                        </select>
                        <label class="visually-hidden" for="account-page-size">Rows per page</label>
                        <select id="account-page-size">
                            <option value="10">10 per page</option>
                            <option value="25">25 per page</option>
                            <option value="50">50 per page</option>
                        </select>
                        <button class="account-filter-button" id="account-apply-filters" type="button">Apply</button>
                        <button class="account-clear-filters" id="account-clear-filters" type="button">Clear Filters</button>
                    </div>
                </div>

                <div class="account-empty-state" id="account-empty-state" role="status">
                    <h3>No Customer Accounts Available</h3>
                    <p>Customer accounts will appear here when available.</p>
                </div>

                <div class="account-table-wrap" id="account-table-wrap" hidden>
                    <table class="account-table">
                        <thead>
                            <tr>
                                <th scope="col">Customer ID</th>
                                <th scope="col">Full Name</th>
                                <th scope="col">Email Address</th>
                                <th scope="col">Contact Number</th>
                                <th scope="col">Date Registered</th>
                                <th scope="col">Last Login</th>
                                <th scope="col">Account Status</th>
                                <th scope="col">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="account-table-body"></tbody>
                    </table>
                </div>
                <footer class="account-pagination" id="account-pagination" hidden>
                    <span id="account-record-count"></span>
                    <div>
                        <button class="account-page-button" id="account-previous-page" type="button">Previous</button>
                        <span id="account-page-indicator">Page 1 of 1</span>
                        <button class="account-page-button" id="account-next-page" type="button">Next</button>
                    </div>
                </footer>
            </section>
        </div>
    </main>
</div>

<dialog class="account-dialog" id="customer-form-dialog" aria-labelledby="customer-form-title">
    <div class="account-dialog-heading">
        <h2 id="customer-form-title">Edit Customer Account</h2>
        <button class="account-dialog-close" type="button" data-close-account-dialog aria-label="Close dialog">×</button>
    </div>
    <form id="customer-form">
        <div class="account-form-error" id="account-form-error" role="alert" hidden></div>
        <label for="customer-name">Full Name</label>
        <input id="customer-name" name="name" type="text" maxlength="120" required autocomplete="name">
        <label for="customer-email">Email Address</label>
        <input id="customer-email" name="email" type="email" maxlength="255" required autocomplete="email">
        <label for="customer-phone">Contact Number</label>
        <input id="customer-phone" name="phone" type="tel" maxlength="40" autocomplete="tel">
        <div class="account-dialog-actions">
            <button class="account-secondary-button" type="button" data-close-account-dialog>Cancel</button>
        <button class="account-primary-button" id="customer-form-submit" type="submit">Save Changes</button>
        </div>
    </form>
</dialog>

<dialog class="account-dialog account-details-dialog" id="customer-details-dialog" aria-labelledby="customer-details-title">
    <div class="account-dialog-heading">
        <h2 id="customer-details-title">Customer Account Details</h2>
        <button class="account-dialog-close" type="button" data-close-account-details aria-label="Close details">×</button>
    </div>
    <div class="account-details-body">
        <section>
            <h3>Personal Information</h3>
            <dl>
                <dt>Customer ID</dt><dd data-customer-detail="id">—</dd>
                <dt>Full Name</dt><dd data-customer-detail="name">—</dd>
                <dt>Email Address</dt><dd data-customer-detail="email">—</dd>
                <dt>Contact Number</dt><dd data-customer-detail="phone">—</dd>
            </dl>
        </section>
        <section>
            <h3>Account Information</h3>
            <dl>
                <dt>Date Registered</dt><dd data-customer-detail="registered">—</dd>
                <dt>Last Login</dt><dd data-customer-detail="lastLogin">Not available</dd>
                <dt>Account Status</dt><dd data-customer-detail="status">—</dd>
            </dl>
        </section>
        <section>
            <h3>Transaction Overview</h3>
            <dl>
                <dt>Total Transactions</dt><dd data-customer-detail="totalTransactions">0</dd>
                <dt>Total Weight Processed</dt><dd data-customer-detail="totalWeight">0 kg</dd>
                <dt>Total Amount Spent</dt><dd data-customer-detail="totalAmount">₱0.00</dd>
                <dt>Recent Transactions</dt><dd data-customer-detail="recentTransactions">No transaction records available.</dd>
            </dl>
        </section>
    </div>
    <div class="account-dialog-actions">
        <button class="account-secondary-button" type="button" data-close-account-details>Close</button>
        <a class="account-primary-button" id="customer-transactions-link" href="{{ url('/admin/transactions') }}">View Customer Transactions</a>
    </div>
</dialog>

<dialog class="account-dialog account-status-dialog" id="customer-status-dialog" aria-labelledby="customer-status-title">
    <div class="account-dialog-heading">
        <h2 id="customer-status-title">Change Account Status</h2>
        <button class="account-dialog-close" type="button" data-close-status-dialog aria-label="Close status dialog">×</button>
    </div>
    <form id="customer-status-form">
        <p class="account-dialog-note" id="status-customer-label"></p>
        <label for="customer-new-status">Account Status</label>
        <select id="customer-new-status" required>
            <option>Active</option>
            <option>Inactive</option>
            <option>Suspended</option>
        </select>
        <div class="account-dialog-actions">
            <button class="account-secondary-button" type="button" data-close-status-dialog>Cancel</button>
            <button class="account-primary-button" type="submit">Update Status</button>
        </div>
    </form>
</dialog>
@endsection

@push('scripts')
    @vite('resources/js/app.js')
@endpush
