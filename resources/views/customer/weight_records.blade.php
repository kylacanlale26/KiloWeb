@extends('layouts.master')

@section('title', 'Weight Records | KiloWeb')

@section('content')
<div class="weight-records-page">
    <x-header active="weight-records" />

    @php
        $records = collect($weightRecords ?? []);
    @endphp

    <main class="weight-records-content">
        <h1 class="weight-records-title">Weight Records</h1>

        <section class="records-controls" aria-label="Search and filter weight records">
            <label class="visually-hidden" for="weight-record-search">Search by date, weight, range, or price</label>
            <input class="records-search" id="weight-record-search" type="search" placeholder="Search by weight, range, price" autocomplete="off">

            <button class="records-filter-toggle" id="records-filter-toggle" type="button" aria-expanded="false" aria-controls="records-filter-panel" aria-label="Open filters">
                <img src="{{ Vite::asset('resources/icons/filter.svg') }}" alt="">
                <span>Filter</span>
            </button>
        </section>

        <form class="records-filter-panel" id="records-filter-panel" hidden>
            <fieldset>
                <legend>Date &amp; time</legend>
                <div class="records-period-fields">
                    <div class="records-period-field">
                        <label for="filter-month">Month</label>
                        <select id="filter-month" name="month">
                            <option value="">Any month</option>
                            <option value="1">January</option>
                            <option value="2">February</option>
                            <option value="3">March</option>
                            <option value="4">April</option>
                            <option value="5">May</option>
                            <option value="6">June</option>
                            <option value="7">July</option>
                            <option value="8">August</option>
                            <option value="9">September</option>
                            <option value="10">October</option>
                            <option value="11">November</option>
                            <option value="12">December</option>
                        </select>
                    </div>
                    <div class="records-period-field">
                        <label for="filter-year">Year</label>
                        <input id="filter-year" name="year" type="number" min="1900" max="2100" step="1" placeholder="Any year">
                    </div>
                </div>
                <label for="filter-time">Time (optional)</label>
                <input id="filter-time" name="time" type="time">
            </fieldset>
            <fieldset>
                <legend>Weight (kg)</legend>
                <label for="filter-weight-min">Minimum</label>
                <input id="filter-weight-min" name="weight_min" type="number" min="0" step="any" placeholder="Min">
                <label for="filter-weight-max">Maximum</label>
                <input id="filter-weight-max" name="weight_max" type="number" min="0" step="any" placeholder="Max">
            </fieldset>
            <fieldset>
                <legend>Price</legend>
                <label for="filter-price-min">Minimum</label>
                <input id="filter-price-min" name="price_min" type="number" min="0" step="any" placeholder="Min">
                <label for="filter-price-max">Maximum</label>
                <input id="filter-price-max" name="price_max" type="number" min="0" step="any" placeholder="Max">
            </fieldset>
            <div class="records-filter-actions">
                <button type="reset" class="records-clear-filters">Clear filters</button>
                <button type="submit" class="records-apply-filters">Apply filters</button>
            </div>
        </form>

        <div class="records-table-wrap">
            <table class="weight-records-table{{ $records->isNotEmpty() ? ' has-records' : '' }}" id="weight-records-table">
                <colgroup>
                    <col style="width: 16%">
                    <col style="width: 12%"><col style="width: 12%"><col style="width: 12%">
                    <col style="width: 18%">
                    <col style="width: 13%">
                    <col style="width: 17%">
                </colgroup>
                <thead>
                    <tr>
                        <th scope="col">Date &amp; time</th>
                        <th scope="col">Gross Weight</th><th scope="col">Tare Weight</th><th scope="col">Net Weight</th>
                        <th scope="col">Weight range</th>
                        <th scope="col">Price</th>
                        <th scope="col">Receipt</th>
                    </tr>
                </thead>
                <tbody id="weight-records-body">
                    @forelse ($records as $record)
                        @php
                            $recordDate = data_get($record, 'weighed_at') ?? data_get($record, 'created_at') ?? data_get($record, 'date_time');
                            if ($recordDate instanceof \DateTimeInterface) {
                                $recordDate = \Carbon\CarbonImmutable::instance($recordDate)->setTimezone('Asia/Manila');
                            }
                            $dateForFilter = $recordDate instanceof \DateTimeInterface ? $recordDate->format(DATE_ATOM) : (string) $recordDate;
                            $grossKg = (float) data_get($record, 'gross_weight_kg', data_get($record, 'weight_kg', 0));
                            $tareKg = (float) data_get($record, 'tare_weight_kg', 0);
                            $netKg = (float) data_get($record, 'net_weight_kg', data_get($record, 'weight_kg', 0));
                            $recordPrice = (float) data_get($record, 'price', 0);
                            $recordRange = data_get($record, 'range_label', data_get($record, 'weight_range', '—'));
                        @endphp
                        <tr class="weight-record-row" data-date="{{ $dateForFilter }}" data-weight="{{ $netKg }}" data-price="{{ $recordPrice }}">
                            <td>
                                @if ($recordDate instanceof \DateTimeInterface)
                                    {{ $recordDate->format('M j, Y, g:i A') }}
                                @else
                                    {{ $recordDate ?: '—' }}
                                @endif
                            </td>
                            <td>{{ number_format($grossKg, 3) }} kg</td><td>{{ number_format($tareKg, 3) }} kg</td><td>{{ number_format($netKg, 3) }} kg</td>
                            <td>{{ $recordRange }}</td>
                            <td>₱{{ number_format($recordPrice, 2) }}</td>
                            <td><a class="weight-record-receipt-link" href="{{ route('customer.weight-records.receipt', $record) }}" target="_blank" rel="noopener">Export receipt</a></td>
                        </tr>
                    @empty
                    @endforelse
                    <tr class="records-empty-row" id="records-empty-row" @if ($records->isNotEmpty()) hidden @endif>
                        <td colspan="7">There are no weight records.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </main>
</div>
@endsection

@push('scripts')
    @vite('resources/js/app.js')
@endpush
