@extends('layouts.master')

@section('title', 'Transaction Management | KiloWeb')

@section('content')
@php
    $incomingTransactions = $transactions ?? [];
    $transactionRecords = $incomingTransactions instanceof \Illuminate\Contracts\Pagination\Paginator
        ? collect($incomingTransactions->items())
        : collect($incomingTransactions);
@endphp

<div class="admin-layout" id="admin-layout">
    @include('components.admin_header')
    @include('components.sidebar', ['active' => 'transactions'])

    <main class="admin-main" id="admin-main">
        <div class="admin-main__content transaction-management-content">
            <header class="transaction-page-heading">
                <div>
                    <h1>Transaction Management</h1>
                    <p>View and manage all customer weighing transactions.</p>
                </div>
            </header>

            <section class="transaction-records-panel" aria-labelledby="transaction-records-heading">
                <div class="transaction-panel-heading">
                    <h2 id="transaction-records-heading">Transaction Records</h2>
                    <details class="transaction-export-menu">
                        <summary>Export Transactions</summary>
                        <div class="transaction-export-options" role="group" aria-label="Export format">
                            <button type="button" data-transaction-export="pdf">PDF</button>
                            <button type="button" data-transaction-export="csv">CSV</button>
                            <button type="button" data-transaction-export="xlsx">Excel (XLSX)</button>
                        </div>
                    </details>
                </div>

                <div class="transaction-filters" aria-label="Filter transactions">
                    <label class="visually-hidden" for="transaction-search">Search transactions</label>
                    <input id="transaction-search" type="search" placeholder="Search by transaction, customer, or status" autocomplete="off">
                    <label for="transaction-date-from">From</label>
                    <input id="transaction-date-from" type="date">
                    <label for="transaction-date-to">To</label>
                    <input id="transaction-date-to" type="date">
                </div>

                @if ($transactionRecords->isEmpty())
                    <div class="transaction-empty-state" id="transaction-empty-state" role="status">
                        <h3>No Transactions Available</h3>
                        <p>There are currently no recorded weighing transactions.</p>
                    </div>
                @else
                    <div class="transaction-empty-state" id="transaction-empty-state" role="status" hidden>
                        <h3>No Transactions Available</h3>
                        <p>There are currently no matching weighing transactions.</p>
                    </div>
                @endif

                <div class="transaction-table-wrap" id="transaction-table-wrap" @if ($transactionRecords->isEmpty()) hidden @endif>
                    <table class="transaction-table" id="transaction-table">
                        <thead>
                            <tr>
                                <th scope="col">Transaction ID</th>
                                <th scope="col">Customer Name</th>
                                <th scope="col">Customer ID</th>
                                <th scope="col">Gross Weight</th>
                                <th scope="col">Tare Weight</th>
                                <th scope="col">Net Weight</th>
                                <th scope="col">Total Price</th>
                                <th scope="col">Date &amp; Time</th>
                                <th scope="col">Status</th>
                                <th scope="col">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($transactionRecords as $transaction)
                                @php
                                    $transactionId = data_get($transaction, 'transaction_id', data_get($transaction, 'id', '—'));
                                    $customerName = data_get($transaction, 'customer_name', data_get($transaction, 'customer.name', '—'));
                                    $customerId = data_get($transaction, 'customer_id', data_get($transaction, 'customer.id', '—'));
                                    $customerEmail = data_get($transaction, 'customer_email', data_get($transaction, 'customer.email', ''));
                                    $fallbackWeight = (float) data_get($transaction, 'weight_kg', data_get($transaction, 'weight', 0));
                                    $grossKg = (float) data_get($transaction, 'gross_weight_kg', $fallbackWeight);
                                    $tareKg = (float) data_get($transaction, 'tare_weight_kg', 0);
                                    $netKg = (float) data_get($transaction, 'net_weight_kg', $fallbackWeight);
                                    $transactionPrice = (float) data_get($transaction, 'total_price', data_get($transaction, 'price', 0));
                                    $transactionDate = data_get($transaction, 'created_at') ?? data_get($transaction, 'date_time');
                                    if ($transactionDate instanceof \DateTimeInterface) {
                                        $transactionDate = \Carbon\CarbonImmutable::instance($transactionDate)->setTimezone('Asia/Manila');
                                    }
                                    $transactionDateValue = $transactionDate instanceof \DateTimeInterface ? $transactionDate->format(DATE_ATOM) : (string) $transactionDate;
                                    $transactionStatus = strtolower((string) data_get($transaction, 'status', ''));
                                    $transactionStatusClass = in_array($transactionStatus, ['completed', 'cancelled'], true) ? $transactionStatus : 'other';
                                @endphp
                                <tr class="transaction-record-row"
                                    data-date="{{ $transactionDateValue }}"
                                    data-transaction-id="{{ $transactionId }}"
                                    data-customer-name="{{ $customerName }}"
                                    data-customer-id="{{ $customerId }}"
                                    data-customer-email="{{ $customerEmail }}"
                                    data-gross-weight-kg="{{ $grossKg }}"
                                    data-tare-weight-kg="{{ $tareKg }}"
                                    data-net-weight-kg="{{ $netKg }}"
                                    data-weight-range="{{ data_get($transaction, 'weight_range', data_get($transaction, 'applied_weight_price_range', '')) }}"
                                    data-device-id="{{ data_get($transaction, 'device_id', data_get($transaction, 'scale_device_id', '')) }}"
                                    data-total-price="{{ $transactionPrice }}"
                                    data-status="{{ $transactionStatus }}">
                                    <td class="transaction-id-cell">{{ $transactionId }}</td>
                                    <td>{{ $customerName }}</td>
                                    <td>{{ $customerId }}</td>
                                    <td>{{ number_format($grossKg, 3) }} kg</td>
                                    <td>{{ number_format($tareKg, 3) }} kg</td>
                                    <td>{{ number_format($netKg, 3) }} kg</td>
                                    <td class="transaction-price-cell">₱{{ number_format($transactionPrice, 2) }}</td>
                                    <td>
                                        @if ($transactionDate instanceof \DateTimeInterface)
                                            {{ $transactionDate->format('M j, Y, g:i A') }}
                                        @else
                                            {{ $transactionDate ?: '—' }}
                                        @endif
                                    </td>
                                    <td><span @class(['transaction-status', 'is-completed' => $transactionStatusClass === 'completed', 'is-cancelled' => $transactionStatusClass === 'cancelled', 'is-other' => $transactionStatusClass === 'other'])>{{ $transactionStatus ? ucfirst($transactionStatus) : 'No status' }}</span></td>
                                    <td><button class="transaction-view-button" type="button" data-view-transaction>View Details</button></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <footer class="transaction-table-footer" id="transaction-table-footer" @if ($transactionRecords->isEmpty()) hidden @endif>
                    <p id="transaction-record-count" aria-live="polite"></p>
                    <div class="transaction-pagination">
                        <label for="transaction-page-size">Rows per page</label>
                        <select id="transaction-page-size">
                            <option value="10">10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                        </select>
                        <button type="button" id="transaction-previous-page" disabled>Previous</button>
                        <span id="transaction-page-indicator">Page 1 of 1</span>
                        <button type="button" id="transaction-next-page" disabled>Next</button>
                    </div>
                </footer>
            </section>
        </div>
    </main>
</div>

<dialog class="transaction-details-dialog" id="transaction-details-dialog" aria-labelledby="transaction-details-heading">
    <div class="transaction-details-dialog__header">
        <h2 id="transaction-details-heading">Transaction Details</h2>
        <button type="button" class="transaction-details-close" data-close-details aria-label="Close transaction details">×</button>
    </div>
    <div class="transaction-details-grid">
        <section><h3>Transaction Information</h3><dl><dt>Transaction ID</dt><dd data-detail="transactionId">—</dd><dt>Date &amp; Time</dt><dd data-detail="date">—</dd><dt>Status</dt><dd data-detail="status">—</dd></dl></section>
        <section><h3>Customer Information</h3><dl><dt>Customer Name</dt><dd data-detail="customerName">—</dd><dt>Customer ID</dt><dd data-detail="customerId">—</dd><dt>Email</dt><dd data-detail="customerEmail">—</dd></dl></section>
        <section><h3>Weighing Information</h3><dl><dt>ESP32 Device ID</dt><dd data-detail="deviceId">—</dd><dt>Gross Weight</dt><dd data-detail="grossWeight">—</dd><dt>Tare Weight</dt><dd data-detail="tareWeight">—</dd><dt>Net Weight</dt><dd data-detail="netWeight">—</dd><dt>Applied Weight Range</dt><dd data-detail="weightRange">—</dd><dt>Total Price</dt><dd data-detail="totalPrice">—</dd></dl></section>
    </div>
    <div class="transaction-details-dialog__footer"><button type="button" data-close-details>Back to Transactions</button></div>
</dialog>
@endsection
