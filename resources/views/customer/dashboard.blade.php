@extends('layouts.master')

@section('title', 'Customer Dashboard | KiloWeb')

@section('content')
<div class="customer-dashboard">
    <x-header active="dashboard" />

    @php
        $currentWeightKg = (float) ($currentWeightKg ?? 0);
        $weightRangeMinKg = (float) ($weightRangeMinKg ?? 0);
        $weightRangeMaxKg = (float) ($weightRangeMaxKg ?? 0);
        $currentStatus = $scaleStatus ?? 'No status';
    @endphp

    <main class="dashboard-content" data-weight-unit-scope>
        <h1 class="dashboard-title">Dashboard</h1>

        <section class="current-weight-panel" aria-labelledby="current-weight-heading" data-weight-display data-weight-updates-range data-weight-grams="{{ $currentWeightKg * 1000 }}" data-latest-weight-url="{{ route('customer.weight-monitoring.latest') }}">
            <h2 id="current-weight-heading">Current weight</h2>
            <p class="current-weight-value"><output data-weight-value>{{ number_format($currentWeightKg, 2) }}</output> <span data-weight-unit-label>kg</span></p>
            <div class="weight-unit-switch" data-weight-unit-selector role="group" aria-label="Current weight display unit">
                <button type="button" data-weight-unit="kg" aria-pressed="true">Kilograms</button>
                <button type="button" data-weight-unit="g" aria-pressed="false">Grams</button>
                <button type="button" data-weight-unit="lb" aria-pressed="false">Pounds</button>
                <button type="button" data-weight-unit="t" aria-pressed="false">Tons</button>
            </div>
        </section>

        <section class="dashboard-stats" aria-label="Current scale details">
            <article class="dashboard-stat-card" data-weight-range-display data-weight-min-grams="{{ $weightRangeMinKg * 1000 }}" data-weight-max-grams="{{ $weightRangeMaxKg * 1000 }}">
                <h2>Weight range</h2>
                <p><output data-weight-min>{{ number_format($weightRangeMinKg, 3) }}</output>–<output data-weight-max>{{ number_format($weightRangeMaxKg, 3) }}</output> <span data-weight-unit-label>kg</span></p>
            </article>

            <article class="dashboard-stat-card" data-current-price-card>
                <h2>Price</h2>
                <p>₱<output data-current-price>{{ number_format((float) ($currentPrice ?? 0), 2) }}</output></p>
            </article>

            <article class="dashboard-stat-card">
                <h2>Scale status</h2>
                <p class="scale-status-value" data-current-scale-status>
                    <span class="scale-status-indicator" aria-hidden="true"></span>
                    <span data-status-text>{{ $currentStatus }}</span>
                </p>
            </article>

            <article class="dashboard-stat-card">
                <h2>Weight record</h2>
                <p><output data-weight-record-count>{{ $weightRecordCount ?? 0 }}</output></p>
            </article>
        </section>

    </main>
</div>
@endsection

@push('scripts')
    @vite('resources/js/app.js')
@endpush
