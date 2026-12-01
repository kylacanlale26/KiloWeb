@extends('layouts.master')

@section('title', 'Sales Analytics | KiloWeb')

@section('content')
@php
    $period = request('period', 'daily');
    $period = in_array($period, ['daily', 'weekly', 'monthly', 'yearly', 'custom'], true) ? $period : 'daily';
    $startDate = request('start_date', '');
    $endDate = request('end_date', '');
    $periodNames = ['daily' => 'Daily', 'weekly' => 'Weekly', 'monthly' => 'Monthly', 'yearly' => 'Yearly', 'custom' => 'Custom date range'];
    $periodName = $periodNames[$period];
    $periodDisplay = $period === 'custom'
        ? (($startDate ?: 'Start date') . ' – ' . ($endDate ?: 'End date'))
        : now()->format('F j, Y') . ' · ' . $periodName;

    $analyticsByPeriod = $salesAnalyticsByPeriod ?? [];
    $selectedAnalytics = data_get($analyticsByPeriod, $period, []);
    $summary = data_get($selectedAnalytics, 'summary', []);
    $revenueTrend = collect(data_get($selectedAnalytics, 'revenue_trend', []));
    $transactionTrend = collect(data_get($selectedAnalytics, 'transaction_trend', []));
    $salesBreakdown = collect(data_get($selectedAnalytics, 'sales_breakdown', []));

    $totalRevenue = (float) data_get($summary, 'total_revenue', 0);
    $completedTransactions = (int) data_get($summary, 'completed_transactions', 0);
    $totalTransactions = (int) data_get($summary, 'total_transactions', $completedTransactions);
    $averageTransactionValue = (float) data_get($summary, 'average_transaction_value', 0);

    $maxRevenue = (float) ($revenueTrend->max('revenue') ?? 0);
    $maxTransactions = (int) ($transactionTrend->max('transactions') ?? 0);
@endphp

<div class="admin-layout" id="admin-layout">
    @include('components.admin_header')
    @include('components.sidebar', ['active' => 'sales-analytics'])

    <main class="admin-main" id="admin-main">
        <div class="admin-main__content sales-analytics-content">
            <header class="sales-analytics-heading">
                <div>
                    <h1>Sales Analytics</h1>
                    <p>Monitor sales performance and analyze your shop's revenue.</p>
                </div>
                <time datetime="{{ now()->toDateString() }}">{{ $periodDisplay }}</time>
            </header>

            <section class="sales-date-filters" aria-label="Reporting period filters">
                <nav class="sales-period-tabs" aria-label="Select reporting period">
                    @foreach (['daily' => 'Daily', 'weekly' => 'Weekly', 'monthly' => 'Monthly', 'yearly' => 'Yearly'] as $periodKey => $periodLabel)
                        <a href="{{ url('/admin/sales-analytics?period=' . $periodKey) }}" @class(['is-active' => $period === $periodKey]) @if ($period === $periodKey) aria-current="page" @endif>{{ $periodLabel }}</a>
                    @endforeach
                </nav>

                <form class="sales-custom-range" method="GET" action="{{ url('/admin/sales-analytics') }}">
                    <input type="hidden" name="period" value="custom">
                    <label for="sales-start-date">Start Date</label>
                    <input id="sales-start-date" type="date" name="start_date" value="{{ $startDate }}">
                    <label for="sales-end-date">End Date</label>
                    <input id="sales-end-date" type="date" name="end_date" value="{{ $endDate }}">
                    <button type="submit">Apply Filter</button>
                </form>

                <details class="sales-export-menu">
                    <summary>Export Report</summary>
                    <div class="sales-export-options" role="group" aria-label="Export format">
                        <button type="button" data-export-format="pdf">PDF</button>
                        <button type="button" data-export-format="csv">CSV</button>
                        <button type="button" data-export-format="xlsx">Excel (XLSX)</button>
                    </div>
                </details>
            </section>

            <section class="sales-summary-grid" aria-label="Sales summary for selected period">
                <article class="sales-summary-card">
                    <div class="sales-summary-card__label"><h2>Total Revenue</h2></div>
                    <p class="sales-summary-card__value">₱{{ number_format($totalRevenue, 2) }}</p>
                </article>
            </section>

            <section class="sales-analytics-panel" aria-labelledby="revenue-trends-heading">
                <div class="sales-panel-heading">
                    <div><h2 id="revenue-trends-heading">Revenue Trends</h2><p>{{ $periodName }} revenue · ₱ Philippine Peso</p></div>
                    <strong>₱{{ number_format($totalRevenue, 2) }}</strong>
                </div>
                @if ($revenueTrend->isNotEmpty())
                    <div class="sales-chart" role="img" aria-label="Revenue over time in Philippine pesos">
                        <div class="sales-chart__grid" aria-hidden="true"><span></span><span></span><span></span><span></span></div>
                        <div class="sales-chart__bars">
                            @foreach ($revenueTrend as $point)
                                @php
                                    $revenue = (float) data_get($point, 'revenue', 0);
                                    $barHeight = $maxRevenue > 0 ? ($revenue / $maxRevenue) * 100 : 0;
                                @endphp
                                <div class="sales-chart__point" title="{{ data_get($point, 'label', '') }}: ₱{{ number_format($revenue, 2) }}">
                                    <span class="sales-chart__value">₱{{ number_format($revenue, 0) }}</span>
                                    <div class="sales-chart__track"><span class="sales-chart__bar" style="height: {{ $barHeight }}%"></span></div>
                                    <span class="sales-chart__label">{{ data_get($point, 'label', '') }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @else
                    <p class="sales-empty-state">No revenue records are available for this period.</p>
                @endif
            </section>

            <section class="sales-analytics-panel" aria-labelledby="transaction-analytics-heading">
                <div class="sales-panel-heading"><div><h2 id="transaction-analytics-heading">Transaction Analytics</h2><p>Completed and total weighing transactions</p></div></div>
                <div class="sales-metric-strip">
                    <div><span>Completed transactions</span><strong>{{ number_format($completedTransactions) }}</strong></div>
                    <div><span>Total weighing transactions</span><strong>{{ number_format($totalTransactions) }}</strong></div>
                    <div><span>Average transaction value</span><strong>₱{{ number_format($averageTransactionValue, 2) }}</strong></div>
                </div>
                <h3 class="sales-subheading">Transaction Volume Over Time</h3>
                @if ($transactionTrend->isNotEmpty())
                    <div class="sales-chart sales-chart--compact" role="img" aria-label="Completed transactions over time">
                        <div class="sales-chart__grid" aria-hidden="true"><span></span><span></span><span></span><span></span></div>
                        <div class="sales-chart__bars">
                            @foreach ($transactionTrend as $point)
                                @php
                                    $transactionsCount = (int) data_get($point, 'transactions', 0);
                                    $barHeight = $maxTransactions > 0 ? ($transactionsCount / $maxTransactions) * 100 : 0;
                                @endphp
                                <div class="sales-chart__point" title="{{ data_get($point, 'label', '') }}: {{ number_format($transactionsCount) }} transactions">
                                    <span class="sales-chart__value">{{ number_format($transactionsCount) }}</span>
                                    <div class="sales-chart__track"><span class="sales-chart__bar" style="height: {{ $barHeight }}%"></span></div>
                                    <span class="sales-chart__label">{{ data_get($point, 'label', '') }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @else
                    <p class="sales-empty-state">No transaction records are available for this period.</p>
                @endif
            </section>

            <section class="sales-analytics-panel" aria-labelledby="sales-breakdown-heading">
                <div class="sales-panel-heading"><div><h2 id="sales-breakdown-heading">Sales Breakdown</h2><p>Revenue and transaction totals by weight range</p></div></div>
                <div class="sales-table-wrap">
                    <table class="sales-breakdown-table">
                        <thead><tr><th scope="col">Weight Range</th><th scope="col">Number of Transactions</th><th scope="col">Total Weight</th><th scope="col">Total Revenue</th></tr></thead>
                        <tbody>
                            @forelse ($salesBreakdown as $row)
                                @php $rangeWeightGrams = (float) data_get($row, 'total_weight_grams', 0); @endphp
                                <tr>
                                    <td>{{ data_get($row, 'weight_range', '—') }}</td>
                                    <td>{{ number_format((int) data_get($row, 'transaction_count', 0)) }}</td>
                                    <td>{{ number_format($rangeWeightGrams / 1000, 2) }} kg <small>({{ number_format($rangeWeightGrams, 0) }} g)</small></td>
                                    <td>₱{{ number_format((float) data_get($row, 'total_revenue', 0), 2) }}</td>
                                </tr>
                            @empty
                                <tr><td class="sales-table-empty" colspan="4">No sales breakdown is available for this period.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <table class="sales-export-data" id="sales-export-data" aria-hidden="true">
                <tbody>
                    <tr><th>Reporting Period</th><td>{{ $periodDisplay }}</td></tr>
                    <tr><th>Sales Summary</th><td></td></tr>
                    <tr><th>Total Revenue</th><td>₱{{ number_format($totalRevenue, 2) }}</td></tr>
                    <tr><th>Completed Transactions</th><td>{{ $completedTransactions }}</td></tr>
                    <tr><th>Total Weighing Transactions</th><td>{{ $totalTransactions }}</td></tr>
                    <tr><th>Average Transaction Value</th><td>₱{{ number_format($averageTransactionValue, 2) }}</td></tr>
                    <tr><th>Revenue Trends</th><td></td></tr>
                    @foreach ($revenueTrend as $point)
                        <tr><th>{{ data_get($point, 'label', '') }}</th><td>₱{{ number_format((float) data_get($point, 'revenue', 0), 2) }}</td></tr>
                    @endforeach
                    <tr><th>Transaction Trends</th><td></td></tr>
                    @foreach ($transactionTrend as $point)
                        <tr><th>{{ data_get($point, 'label', '') }}</th><td>{{ number_format((int) data_get($point, 'transactions', 0)) }}</td></tr>
                    @endforeach
                    <tr><th>Sales Breakdown</th><td></td></tr>
                    @foreach ($salesBreakdown as $row)
                        <tr><th>{{ data_get($row, 'weight_range', '') }}</th><td>{{ data_get($row, 'transaction_count', 0) }} transactions, {{ number_format((float) data_get($row, 'total_weight_grams', 0) / 1000, 2) }} kg, ₱{{ number_format((float) data_get($row, 'total_revenue', 0), 2) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </main>
</div>
@endsection

