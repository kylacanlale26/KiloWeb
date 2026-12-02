@extends('layouts.master')

@section('title', 'Admin Dashboard | KiloWeb')

@section('content')
@php
    $period = request('period', 'weekly');
    $period = in_array($period, ['weekly', 'monthly', 'yearly'], true) ? $period : 'weekly';
    $periodNoun = ['weekly' => 'week', 'monthly' => 'month', 'yearly' => 'year'][$period];
    $salesByPeriod = $salesOverviewByPeriod ?? [];
    $salesPoints = collect(data_get($salesByPeriod, $period, []));
    $periodRevenueByPeriod = $salesRevenueByPeriod ?? [];
    $periodRevenue = (float) data_get($periodRevenueByPeriod, $period, $salesPoints->sum('revenue'));
    $maxPointRevenue = (float) ($salesPoints->max('revenue') ?? 0);
    $transactions = collect($recentTransactions ?? [])->take(5);
@endphp

<div class="admin-layout" id="admin-layout">
    @include('components.admin_header')
    @include('components.sidebar', ['active' => 'dashboard'])

    <main class="admin-main" id="admin-main">
        <div class="admin-main__content admin-dashboard-content">
            <header class="admin-dashboard-heading">
                <div>
                    <h1>Dashboard</h1>
                    <p>Hello, Admin!</p>
                </div>
                <time datetime="{{ now()->toDateString() }}">{{ now()->format('F j, Y') }}</time>
            </header>

            <section class="admin-summary-cards" aria-label="Business summary">
                <article class="admin-summary-card">
                    <div class="admin-summary-card__top">
                        <h2>Total Sales</h2>
                        <img src="{{ Vite::asset('resources/icons/sales.svg') }}" alt="" aria-hidden="true">
                    </div>
                    <p class="admin-summary-card__value">₱{{ number_format((float) ($totalRevenue ?? 0), 2) }}</p>
                    <p class="admin-summary-card__caption">Total revenue generated</p>
                </article>

                <article class="admin-summary-card">
                    <div class="admin-summary-card__top">
                        <h2>Total Transactions</h2>
                        <img src="{{ Vite::asset('resources/icons/transaction.svg') }}" alt="" aria-hidden="true">
                    </div>
                    <p class="admin-summary-card__value">{{ number_format((int) ($completedTransactionCount ?? 0)) }}</p>
                    <p class="admin-summary-card__caption">Completed weighings</p>
                </article>

                <article class="admin-summary-card">
                    <div class="admin-summary-card__top">
                        <h2>Registered Customers</h2>
                        <img src="{{ Vite::asset('resources/icons/customer.svg') }}" alt="" aria-hidden="true">
                    </div>
                    <p class="admin-summary-card__value">{{ number_format((int) ($registeredCustomerCount ?? 0)) }}</p>
                    <p class="admin-summary-card__caption">Customer accounts</p>
                </article>

            </section>

            <section class="admin-dashboard-panel admin-sales-overview" aria-labelledby="sales-overview-heading">
                <div class="admin-panel-heading">
                    <div>
                        <h2 id="sales-overview-heading">Sales Overview</h2>
                        <p>Revenue for this {{ $periodNoun }}</p>
                    </div>
                    <p class="admin-period-revenue">₱{{ number_format($periodRevenue, 2) }}</p>
                </div>

                <nav class="admin-period-filters" aria-label="Sales overview period">
                    @foreach (['weekly' => 'Weekly', 'monthly' => 'Monthly', 'yearly' => 'Yearly'] as $periodKey => $periodLabel)
                        <a href="{{ request()->fullUrlWithQuery(['period' => $periodKey]) }}" @class(['is-active' => $period === $periodKey]) @if ($period === $periodKey) aria-current="page" @endif>{{ $periodLabel }}</a>
                    @endforeach
                </nav>

                @if ($salesPoints->isNotEmpty())
                    <div class="admin-sales-chart" role="img" aria-label="Sales performance bar chart">
                        <div class="admin-chart-grid" aria-hidden="true"><span></span><span></span><span></span><span></span></div>
                        <div class="admin-chart-bars">
                            @foreach ($salesPoints as $point)
                                @php
                                    $pointRevenue = (float) data_get($point, 'revenue', 0);
                                    $barHeight = $maxPointRevenue > 0 ? ($pointRevenue / $maxPointRevenue) * 100 : 0;
                                @endphp
                                <div class="admin-chart-point">
                                    <span class="admin-chart-value">₱{{ number_format($pointRevenue, 0) }}</span>
                                    <div class="admin-chart-bar-track">
                                        <span class="admin-chart-bar" style="height: {{ $barHeight }}%"></span>
                                    </div>
                                    <span class="admin-chart-label">{{ data_get($point, 'label', '') }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @else
                    <p class="admin-empty-state admin-chart-empty">No sales data is available for this period.</p>
                @endif
            </section>

            <section class="admin-dashboard-panel" aria-labelledby="recent-transactions-heading">
                <div class="admin-panel-heading">
                    <h2 id="recent-transactions-heading">Recent Transactions</h2>
                    <a class="admin-view-all-transactions" href="{{ route('admin.transactions') }}">View All Transactions</a>
                </div>
                <div class="admin-dashboard-table-wrap">
                    <table class="admin-dashboard-table">
                        <thead>
                            <tr>
                                <th scope="col">Transaction ID</th>
                                <th scope="col">Customer Name</th>
                                <th scope="col">Gross Weight</th>
                                <th scope="col">Tare Weight</th>
                                <th scope="col">Net Weight</th>
                                <th scope="col">Total Price</th>
                                <th scope="col">Date</th>
                                <th scope="col">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($transactions as $transaction)
                                @php
                                    $transactionDate = data_get($transaction, 'created_at') ?? data_get($transaction, 'date_time', data_get($transaction, 'date'));
                                    if ($transactionDate instanceof \DateTimeInterface) {
                                        $transactionDate = \Carbon\CarbonImmutable::instance($transactionDate)->setTimezone('Asia/Manila');
                                    }
                                    $transactionStatus = data_get($transaction, 'status', '');
                                @endphp
                                <tr>
                                    <td>{{ data_get($transaction, 'transaction_id', data_get($transaction, 'id', '—')) }}</td>
                                    <td>{{ data_get($transaction, 'customer_name', '—') }}</td>
                                    @php($fallbackWeight = (float) data_get($transaction, 'weight_kg', data_get($transaction, 'weight', 0)))
                                    <td>{{ number_format((float) data_get($transaction, 'gross_weight_kg', $fallbackWeight), 3) }} kg</td>
                                    <td>{{ number_format((float) data_get($transaction, 'tare_weight_kg', 0), 3) }} kg</td>
                                    <td>{{ number_format((float) data_get($transaction, 'net_weight_kg', $fallbackWeight), 3) }} kg</td>
                                    <td>₱{{ number_format((float) data_get($transaction, 'total_price', data_get($transaction, 'price', 0)), 2) }}</td>
                                    <td>
                                        @if ($transactionDate instanceof \DateTimeInterface)
                                            {{ $transactionDate->format('M j, Y, g:i A') }}
                                        @else
                                            {{ $transactionDate ?: '—' }}
                                        @endif
                                    </td>
                                    <td><span class="admin-status-pill">{{ $transactionStatus ?: 'No status' }}</span></td>
                                </tr>
                            @empty
                                <tr class="admin-dashboard-empty-row"><td class="admin-empty-cell" colspan="8">No recent transactions are available.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

        </div>
    </main>
</div>
@endsection
