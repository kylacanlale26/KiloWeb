@extends('layouts.master')

@section('title', 'Weight Monitoring | KiloWeb')

@section('content')
<div class="weight-monitoring-page">
    <x-header active="weight-monitoring" />

    @php
        $currentWeightKg = (float) ($currentWeightKg ?? 0);
        $weightRangeMinKg = (float) ($weightRangeMinKg ?? 0);
        $weightRangeMaxKg = (float) ($weightRangeMaxKg ?? 0);
        $currentStatus = $scaleStatus ?? 'No status';
        $priceRanges = $priceRanges ?? collect();
    @endphp

    <main class="weight-monitoring-content" data-weight-unit-scope>
        <h1 class="weight-monitoring-title">Weight Monitor</h1>

        <section class="monitor-current-weight" aria-labelledby="monitor-current-weight-heading" data-weight-display data-weight-updates-range data-weight-grams="{{ $currentWeightKg * 1000 }}" data-latest-weight-url="{{ route('customer.weight-monitoring.latest') }}">
            <h2 id="monitor-current-weight-heading">Gross Weight</h2>
            <p class="monitor-current-weight-value"><output data-weight-value>{{ number_format($currentWeightKg, 2) }}</output> <span data-weight-unit-label>kg</span></p>
            <p class="monitor-reading-date">Scale reading: <time data-gross-reading-date>No reading yet</time></p>
            <button class="save-weighing-button" type="button" data-capture-gross>Get Gross Weight</button>
        </section>

        <section class="monitor-current-weight monitor-tare-weight" aria-labelledby="monitor-tare-weight-heading" data-weight-display data-weight-grams="0" data-weight-captured="false">
            <h2 id="monitor-tare-weight-heading">Tare Weight</h2>
            <p class="monitor-current-weight-value"><output data-tare-value data-weight-value>—</output> <span data-weight-unit-label>kg</span></p>
            <p class="monitor-reading-date">Scale reading: <time data-tare-reading-date>No reading yet</time></p>
            <button class="save-weighing-button" type="button" data-capture-tare>Get Tare Weight</button>
        </section>

        <div class="weight-unit-switch monitor-weight-unit-switch" data-weight-unit-selector role="group" aria-label="Weight display unit">
            <button type="button" data-weight-unit="kg" aria-pressed="true">Kilograms</button>
            <button type="button" data-weight-unit="g" aria-pressed="false">Grams</button>
            <button type="button" data-weight-unit="lb" aria-pressed="false">Pounds</button>
            <button type="button" data-weight-unit="t" aria-pressed="false">Tons</button>
        </div>

        <section class="monitor-summary-cards" aria-label="Current scale details">
            <article class="monitor-summary-card" data-weight-display data-weight-grams="0" data-weight-captured="false"><h2>Gross Weight</h2><p><output data-gross-summary data-weight-value>—</output> <span data-weight-unit-label>kg</span></p></article>
            <article class="monitor-summary-card" data-weight-display data-weight-grams="0" data-weight-captured="false"><h2>Tare Weight</h2><p><output data-tare-summary data-weight-value>—</output> <span data-weight-unit-label>kg</span></p></article>
            <article class="monitor-summary-card" data-weight-display data-weight-grams="0" data-weight-captured="false"><h2>Net Weight</h2><p><output data-net-summary data-weight-value>—</output> <span data-weight-unit-label>kg</span></p></article>
            <article class="monitor-summary-card" data-weight-range-display data-weight-min-grams="{{ $weightRangeMinKg * 1000 }}" data-weight-max-grams="{{ $weightRangeMaxKg * 1000 }}">
                <h2>Weight range</h2>
                <p><output data-weight-min>{{ number_format($weightRangeMinKg, 3) }}</output>–<output data-weight-max>{{ number_format($weightRangeMaxKg, 3) }}</output> <span data-weight-unit-label>kg</span></p>
            </article>

            <article class="monitor-summary-card">
                <h2>Price</h2>
                <p>₱<output data-current-price>{{ number_format((float) ($currentPrice ?? 0), 2) }}</output></p>
            </article>

            <article class="monitor-summary-card">
                <h2>Scale status</h2>
                <p class="monitor-scale-status" data-current-scale-status>
                    <span class="monitor-status-indicator" aria-hidden="true"></span>
                    <span data-status-text>{{ $currentStatus }}</span>
                </p>
            </article>
        </section>

        <p data-weighing-feedback role="status" hidden></p>
        <button class="save-weighing-button" type="button" data-save-weighing-url="{{ route('customer.weighings.store') }}" disabled>Save Weighing</button>

        <section class="weight-prices-section" aria-labelledby="weight-prices-heading">
            <h2 id="weight-prices-heading">Weight-price ranges</h2>
            <div class="weight-prices-table-wrap">
                <table class="weight-prices-table">
                    <colgroup>
                        <col style="width: 50%">
                        <col style="width: 50%">
                    </colgroup>
                    <thead>
                        <tr>
                            <th scope="col">Weight range</th>
                            <th scope="col">Price per Unit (₱ / kg)</th>
                        </tr>
                    </thead>
                <tbody data-price-ranges-table>
                        @forelse ($priceRanges as $range)
                            <tr>
                                <td>{{ $range->label() }}</td>
                                <td>₱{{ number_format((float) ($range->price_per_kg ?? $range->price), 0) }} / kg</td>
                            </tr>
                        @empty
                            <tr class="weight-price-ranges-empty"><td colspan="2">No active weight-price ranges.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</div>
@endsection

@push('scripts')
    @vite('resources/js/app.js')
@endpush
