<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Weighing;
use App\Models\WeightPriceRange;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class AdminSalesController extends Controller
{
    public function dashboard(Request $request)
    {
        $weighings = Weighing::query()->with(['user', 'weightReading'])->latest('weighed_at')->get();
        $weightPriceRanges = $this->weightPriceRanges();
        $period = in_array($request->query('period'), ['weekly', 'monthly', 'yearly'], true)
            ? $request->query('period')
            : 'weekly';
        [$start, $end] = $this->periodBounds($period);
        $periodWeighings = $weighings->filter(fn (Weighing $item) => $item->weighed_at && $item->weighed_at->between($start, $end));
        $trend = $this->trend($periodWeighings, $period);

        return view('admin.dashboard', [
            'totalRevenue' => $weighings->sum(fn (Weighing $item) => (float) $item->price),
            'completedTransactionCount' => $weighings->count(),
            'registeredCustomerCount' => User::query()->where('role', 'customer')->count(),
            'recentTransactions' => $weighings->take(5)->map(fn (Weighing $item) => $this->transactionData($item, $weightPriceRanges)),
            'salesOverviewByPeriod' => [$period => $trend],
            'salesRevenueByPeriod' => [$period => $periodWeighings->sum(fn (Weighing $item) => (float) $item->price)],
        ]);
    }

    public function analytics(Request $request)
    {
        $request->validate([
            'period' => ['sometimes', 'in:daily,weekly,monthly,yearly,custom'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);
        $period = $request->query('period', 'daily');
        $period = in_array($period, ['daily', 'weekly', 'monthly', 'yearly', 'custom'], true) ? $period : 'daily';
        if ($period === 'custom' && $request->filled('start_date') && $request->filled('end_date')) {
            $start = CarbonImmutable::parse($request->query('start_date'))->startOfDay();
            $end = CarbonImmutable::parse($request->query('end_date'))->endOfDay();
        } else {
            [$start, $end] = $this->periodBounds($period === 'custom' ? 'monthly' : $period);
        }

        $weighings = Weighing::query()->with(['user', 'weightReading'])
            ->whereBetween('weighed_at', [$start, $end])->orderBy('weighed_at')->get();
        $revenueTrend = $this->trend($weighings, $period);
        $revenue = (float) $weighings->sum(fn (Weighing $item) => (float) $item->price);
        $count = $weighings->count();
        $breakdown = $weighings->groupBy(fn (Weighing $item) => $item->range_label ?: 'Unclassified')->map(function (Collection $rows, string $range) {
            return [
                'weight_range' => $range,
                'transaction_count' => $rows->count(),
                'total_weight_grams' => $rows->sum(fn (Weighing $item) => (float) $item->weight_kg * 1000),
                'total_revenue' => $rows->sum(fn (Weighing $item) => (float) $item->price),
            ];
        })->values();
        $analytics = [
            'summary' => [
                'total_revenue' => $revenue,
                'completed_transactions' => $count,
                'total_transactions' => $count,
                'average_transaction_value' => $count ? $revenue / $count : 0,
            ],
            'revenue_trend' => $revenueTrend,
            'transaction_trend' => $revenueTrend->map(fn (array $point) => [
                'label' => $point['label'],
                'transactions' => $point['transactions'],
            ]),
            'sales_breakdown' => $breakdown,
        ];

        return view('admin.sales_analytics', [
            'salesAnalyticsByPeriod' => [$period => $analytics],
            'analyticsStartDate' => $start->toDateString(),
            'analyticsEndDate' => $end->toDateString(),
        ]);
    }

    public function transactions()
    {
        $weightPriceRanges = $this->weightPriceRanges();
        $transactions = Weighing::query()->with(['user', 'weightReading'])
            ->latest('weighed_at')->get()
            ->map(fn (Weighing $item) => $this->transactionData($item, $weightPriceRanges));

        return view('admin.transaction_management', compact('transactions'));
    }

    private function transactionData(Weighing $item, Collection $weightPriceRanges): array
    {
        $weightKg = (float) $item->weight_kg;
        $matchingRange = $weightPriceRanges->first(fn (WeightPriceRange $range) =>
            (float) $range->min_weight_kg <= $weightKg && (float) $range->max_weight_kg >= $weightKg
        );

        return [
            'id' => $item->id,
            'transaction_id' => 'TRX-' . str_pad((string) $item->id, 6, '0', STR_PAD_LEFT),
            'customer_name' => $item->user?->name ?? '—',
            'customer_id' => $item->user_id,
            'customer_email' => $item->user?->email ?? '',
            'weight_kg' => $weightKg,
            'weight_range' => $item->range_label ?? '',
            'price_per_range' => $matchingRange?->price_per_kg === null ? null : (float) $matchingRange->price_per_kg,
            'price' => (float) $item->price,
            'device_id' => $item->weightReading?->device_id ?? '',
            'status' => 'completed',
            'date_time' => $item->weighed_at,
        ];
    }

    private function weightPriceRanges(): Collection
    {
        return WeightPriceRange::query()
            ->orderByDesc('is_active')
            ->orderBy('min_weight_kg')
            ->get();
    }

    private function periodBounds(string $period): array
    {
        $now = CarbonImmutable::now();
        return match ($period) {
            'daily' => [$now->startOfDay(), $now->endOfDay()],
            'weekly' => [$now->startOfWeek(), $now->endOfWeek()],
            'monthly' => [$now->startOfMonth(), $now->endOfMonth()],
            'yearly' => [$now->startOfYear(), $now->endOfYear()],
            default => [$now->startOfDay(), $now->endOfDay()],
        };
    }

    private function trend(Collection $weighings, string $period): Collection
    {
        $keyFormat = match ($period) {
            'daily' => 'Y-m-d H:00:00',
            'yearly' => 'Y-m',
            default => 'Y-m-d',
        };
        $labelFormat = match ($period) {
            'daily' => 'g A',
            'yearly' => 'M',
            'weekly' => 'D',
            default => 'M j',
        };

        return $weighings->groupBy(fn (Weighing $item) => $item->weighed_at?->format($keyFormat) ?? '')
            ->map(fn (Collection $rows, string $key) => [
                'label' => CarbonImmutable::parse($key)->format($labelFormat),
                'revenue' => (float) $rows->sum(fn (Weighing $item) => (float) $item->price),
                'transactions' => $rows->count(),
            ])->values();
    }
}
