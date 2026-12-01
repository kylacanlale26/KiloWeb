@extends('layouts.master')

@section('title', 'Reports | KiloWeb')

@section('content')
@php
    $reportTransactions = collect($transactions ?? []);
    $reportCustomers = collect($customers ?? []);
    $reportWeighings = collect($weighingRecords ?? []);
    $reportPayload = [
        'transactions' => $reportTransactions->map(function ($row) {
            $grams = data_get($row, 'weight_grams');
            if ($grams === null) $grams = (float) data_get($row, 'weight_kg', data_get($row, 'weight', 0)) * 1000;
            $date = data_get($row, 'created_at') ?? data_get($row, 'date_time');
            return [
                'id' => data_get($row, 'transaction_id', data_get($row, 'id', '')),
                'customerId' => data_get($row, 'customer_id', data_get($row, 'customer.id', '')),
                'customerName' => data_get($row, 'customer_name', data_get($row, 'customer.name', '')),
                'weightGrams' => (float) $grams,
                'weightRange' => data_get($row, 'weight_range', data_get($row, 'applied_weight_price_range', '')),
                'price' => (float) data_get($row, 'total_price', data_get($row, 'price', 0)),
                'date' => $date instanceof \DateTimeInterface ? $date->format(DATE_ATOM) : (string) $date,
                'deviceId' => data_get($row, 'device_id', data_get($row, 'scale_device_id', '')),
                'status' => ucfirst(strtolower((string) data_get($row, 'status', 'Unknown'))),
            ];
        })->values(),
        'customers' => $reportCustomers->map(function ($row) {
            return [
                'id' => data_get($row, 'customer_id', data_get($row, 'id', '')),
                'name' => data_get($row, 'name', data_get($row, 'full_name', '')),
                'status' => ucfirst(strtolower((string) data_get($row, 'status', 'Unknown'))),
                'registered' => (string) data_get($row, 'created_at', data_get($row, 'registered_at', '')),
            ];
        })->values(),
        'weighings' => $reportWeighings->map(function ($row) {
            $grams = data_get($row, 'weight_grams');
            if ($grams === null) $grams = (float) data_get($row, 'weight_kg', data_get($row, 'weight', 0)) * 1000;
            return [
                'id' => data_get($row, 'id', data_get($row, 'record_id', '')),
                'transactionId' => data_get($row, 'transaction_id', ''),
                'customerName' => data_get($row, 'customer_name', data_get($row, 'customer.name', '')),
                'weightGrams' => (float) $grams,
                'weightRange' => data_get($row, 'weight_range', data_get($row, 'applied_weight_price_range', '')),
                'price' => (float) data_get($row, 'total_price', data_get($row, 'price', 0)),
                'deviceId' => data_get($row, 'device_id', data_get($row, 'scale_device_id', '')),
                'date' => ($date = data_get($row, 'created_at') ?? data_get($row, 'date_time')) instanceof \DateTimeInterface ? $date->format(DATE_ATOM) : (string) $date,
            ];
        })->values(),
    ];
@endphp

<div class="admin-layout" id="admin-layout">
    @include('components.admin_header')
    @include('components.sidebar', ['active' => 'reports'])

    <main class="admin-main" id="admin-main">
        <div class="admin-main__content reports-content">
            <header class="reports-page-heading">
                <div><h1>Reports</h1><p>Generate and review reports on transactions, sales, weighing activities, and customer records.</p></div>
                <button class="reports-primary-button" id="reports-generate-top" type="button">Generate Report</button>
            </header>

            <section class="reports-filter-panel" aria-labelledby="reports-filter-heading">
                <h2 id="reports-filter-heading">Report Filters</h2>
                <div class="reports-filter-grid">
                    <div><label for="report-period">Date Range</label><select id="report-period"><option value="today">Today</option><option value="week">This Week</option><option value="month">This Month</option><option value="year">This Year</option><option value="custom">Custom Date Range</option></select></div>
                    <div class="reports-custom-date"><label for="report-start-date">Start Date</label><input id="report-start-date" type="date"></div>
                    <div class="reports-custom-date"><label for="report-end-date">End Date</label><input id="report-end-date" type="date"></div>
                    <div><label for="report-category">Report Category</label><select id="report-category"><option value="transactions">Transaction Reports</option><option value="sales">Sales Reports</option><option value="weighing">Weighing Reports</option><option value="customers">Customer Reports</option></select></div>
                    <div data-report-filter="status"><label for="report-status">Transaction Status</label><select id="report-status"><option value="all">All statuses</option><option>Completed</option><option>Cancelled</option></select></div>
                    <div data-report-filter="customer"><label for="report-customer">Customer</label><input id="report-customer" type="search" placeholder="Name or customer ID"></div>
                    <div data-report-filter="weight"><label for="report-weight-range">Weight Range</label><select id="report-weight-range"><option value="all">All ranges</option></select></div>
                    <div data-report-filter="device"><label for="report-device">ESP32 Device</label><select id="report-device"><option value="all">All devices</option></select></div>
                    <div class="reports-filter-actions"><button class="reports-primary-button" id="reports-apply" type="button">Generate Report</button><button class="reports-secondary-button" id="reports-reset" type="button">Reset Filters</button></div>
                </div>
                <p class="reports-validation-message" id="reports-validation-message" role="alert" hidden></p>
            </section>

            <nav class="reports-category-tabs" aria-label="Report categories" role="tablist">
                <button type="button" role="tab" aria-selected="true" class="is-active" data-report-tab="transactions">Transaction Reports</button>
                <button type="button" role="tab" aria-selected="false" data-report-tab="sales">Sales Reports</button>
                <button type="button" role="tab" aria-selected="false" data-report-tab="weighing">Weighing Reports</button>
                <button type="button" role="tab" aria-selected="false" data-report-tab="customers">Customer Reports</button>
            </nav>

            <section class="reports-preview" id="reports-preview" aria-live="polite">
                <header class="reports-preview-heading">
                    <div><p class="reports-eyebrow">KiloWeb</p><h2 id="report-preview-title">Transaction Reports</h2><p id="report-preview-period">Select a date range and generate a report.</p></div>
                    <div class="reports-preview-tools"><span id="report-generated-at"></span><details class="reports-export-menu"><summary>Export Report</summary><div><button type="button" data-report-export="csv">CSV</button><button type="button" data-report-export="xlsx">Excel (XLSX)</button><button type="button" data-report-export="pdf">PDF / Print</button></div></details></div>
                </header>
                <div class="reports-summary-grid" id="report-summary-grid"></div>
                <section class="reports-chart-panel" id="report-chart-panel"><h3 id="report-chart-title">Report Overview</h3><div class="reports-chart" id="report-chart"></div></section>
                <div class="reports-result-empty" id="reports-result-empty" hidden><h3>No Records Available for the Selected Date Range</h3><p>Change the selected dates or filters and generate the report again.</p></div>
                <div class="reports-result-table-wrap" id="reports-result-table-wrap" hidden><table class="reports-result-table"><thead id="reports-result-head"></thead><tbody id="reports-result-body"></tbody></table></div>
                <div class="reports-table-pagination" id="reports-table-pagination" hidden>
                    <label for="reports-table-page-size">Rows per page</label>
                    <select id="reports-table-page-size"><option value="10">10</option><option value="25">25</option><option value="50">50</option></select>
                    <span id="reports-table-page-indicator">Page 1 of 1</span>
                    <button type="button" id="reports-table-previous" disabled>Previous</button>
                    <button type="button" id="reports-table-next" disabled>Next</button>
                </div>
                <footer class="reports-preview-footer"><span id="reports-total-records" aria-live="polite">0 records included</span><span id="reports-error" role="status" hidden></span></footer>
            </section>
        </div>
    </main>
</div>
<script type="application/json" id="reports-source-data">@json($reportPayload)</script>
@endsection

@push('scripts')
    @vite('resources/js/app.js')
@endpush
