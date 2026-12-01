@extends('layouts.master')

@section('title', 'Weight & Pricing | KiloWeb')

@section('content')
<div class="admin-layout" id="admin-layout" data-ranges-url="{{ route('admin.weight-pricing.ranges.index') }}">
    @include('components.admin_header')
    @include('components.sidebar', ['active' => 'weight-pricing'])

    <main class="admin-main" id="admin-main">
        <div class="admin-main__content pricing-management-content">
            <header class="pricing-page-heading">
                <div>
                    <h1>Weight &amp; Pricing</h1>
                    <p>Manage the predefined weight ranges and corresponding prices used by the digital weighing scale.</p>
                </div>
                <button class="pricing-primary-button" type="button" data-add-weight-range>Add Weight Range</button>
            </header>

            <div class="pricing-feedback" id="pricing-feedback" role="status" hidden></div>

            <section class="pricing-summary-grid" aria-label="Weight pricing summary">
                <article class="pricing-summary-card"><span>Total Weight Ranges</span><strong data-summary="count">0</strong></article>
                <article class="pricing-summary-card"><span>Lowest Price</span><strong data-summary="lowest">₱0.00</strong></article>
                <article class="pricing-summary-card"><span>Highest Price</span><strong data-summary="highest">₱0.00</strong></article>
                <article class="pricing-summary-card"><span>Pricing Status</span><strong class="pricing-summary-status" data-summary="status">Inactive</strong></article>
            </section>

            <section class="pricing-table-panel" aria-labelledby="pricing-ranges-heading">
                <div class="pricing-table-heading">
                    <h2 id="pricing-ranges-heading">Weight Ranges</h2>
                    <div class="pricing-filters">
                        <label class="visually-hidden" for="pricing-search">Search range ID or weight range</label>
                        <input id="pricing-search" type="search" placeholder="Search range ID or weight range">
                        <label class="visually-hidden" for="pricing-status-filter">Filter by status</label>
                        <select id="pricing-status-filter">
                            <option value="all">All statuses</option>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                        <label class="visually-hidden" for="pricing-sort">Sort weight ranges</label>
                        <select id="pricing-sort">
                            <option value="weight-asc">Weight (Ascending)</option>
                            <option value="weight-desc">Weight (Descending)</option>
                            <option value="price-asc">Price (Lowest to Highest)</option>
                            <option value="price-desc">Price (Highest to Lowest)</option>
                        </select>
                        <label class="visually-hidden" for="pricing-per-page">Rows per page</label>
                        <select id="pricing-per-page">
                            <option value="10">10 per page</option>
                            <option value="25">25 per page</option>
                            <option value="50">50 per page</option>
                        </select>
                        <button class="pricing-filter-button" type="button" id="pricing-apply-filters">Apply</button>
                        <button class="pricing-clear-filters" type="button" id="pricing-clear-filters">Clear Filters</button>
                    </div>
                </div>

                <div class="pricing-empty-state" id="pricing-empty-state">
                    <h3>No Weight Ranges Available</h3>
                    <p>Add a weight range to configure pricing for future measurements.</p>
                    <button class="pricing-primary-button" type="button" data-add-weight-range>Add Weight Range</button>
                </div>

                <div class="pricing-table-wrap" id="pricing-table-wrap" hidden>
                    <table class="pricing-table">
                        <thead>
                            <tr>
                                <th scope="col">Range ID</th>
                                <th scope="col">Minimum Weight</th>
                                <th scope="col">Maximum Weight</th>
                                <th scope="col">Price</th>
                                <th scope="col">Price per Unit</th>
                                <th scope="col">Status</th>
                                <th scope="col">Date Updated</th>
                                <th scope="col">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="pricing-table-body"></tbody>
                    </table>
                </div>
                <div class="pricing-pagination" id="pricing-pagination" hidden>
                    <span id="pricing-record-count"></span>
                    <div>
                        <button class="pricing-page-button" type="button" id="pricing-previous-page">Previous</button>
                        <span id="pricing-page-indicator">Page 1 of 1</span>
                        <button class="pricing-page-button" type="button" id="pricing-next-page">Next</button>
                    </div>
                </div>
            </section>

            <dialog class="pricing-modal" id="weight-range-modal" aria-labelledby="weight-range-modal-title">
                <div class="pricing-modal-heading">
                    <h2 id="weight-range-modal-title">Add Weight Range</h2>
                    <button class="pricing-modal-close" type="button" data-close-pricing-modal aria-label="Close dialog">×</button>
                </div>
                <form id="weight-range-form">
                    <div class="pricing-form-errors" id="pricing-form-errors" hidden role="alert"></div>
                    <label for="range-min">Minimum Weight (kg)</label>
                    <input id="range-min" name="min_weight_kg" type="number" min="0" step="0.001" required>
                    <label for="range-max">Maximum Weight (kg)</label>
                    <input id="range-max" name="max_weight_kg" type="number" min="0.001" step="0.001" required>
                    <label for="range-price">Price (₱)</label>
                    <input id="range-price" name="price" type="number" min="0.01" step="0.01" required>
                    <label for="range-price-per-kg">Price per Unit (₱ / kg, optional)</label>
                    <input id="range-price-per-kg" name="price_per_kg" type="number" min="0.0001" step="0.0001">
                    <label for="range-status">Status</label>
                    <select id="range-status" name="is_active" required>
                        <option value="1">Active</option>
                        <option value="0">Inactive</option>
                    </select>
                    <div class="pricing-modal-actions">
                        <button class="pricing-cancel-button" type="button" data-close-pricing-modal>Cancel</button>
                        <button class="pricing-primary-button" type="submit" id="weight-range-save-button">Save Weight Range</button>
                    </div>
                </form>
            </dialog>
        </div>
    </main>
</div>
@endsection

@push('scripts')
    @vite('resources/js/app.js')
@endpush
