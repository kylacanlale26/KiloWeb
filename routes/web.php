<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AdminSalesController;
use App\Http\Controllers\AdminAccountController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\CustomerAccountController;
use App\Http\Controllers\CustomerNotificationController;
use App\Http\Controllers\WeightReadingController;
use App\Http\Controllers\WeightPriceRangeController;
use App\Http\Controllers\WeighingController;
use App\Models\Weighing;
use App\Models\User;
use App\Models\WeightPriceRange;

Route::get('/', function () {
    if (auth()->check()) {
        return auth()->user()->role === 'admin'
            ? redirect('/admin/dashboard')
            : redirect('/customer/dashboard');
    }

    $announcements = \App\Models\Announcement::query()
        ->whereNull('recipient_user_id')
        ->where('status', 'Published')
        ->where(fn ($query) => $query->whereNull('publication_at')->orWhere('publication_at', '<=', now()))
        ->where(fn ($query) => $query->whereNull('expiration_date')->orWhereDate('expiration_date', '>=', today()))
        ->latest('publication_at')->get();
    $updates = $announcements->where('category', 'System Updates')->take(3);

    return view('landing', compact('announcements', 'updates'));
});

Route::post('/register', [AuthController::class, 'register'])->name('register');
Route::post('/login', [AuthController::class, 'login'])->name('login');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
Route::get('/announcements/{announcement}/attachment', [AnnouncementController::class, 'attachment'])
    ->middleware('auth')->name('announcements.attachment');

Route::middleware(['auth', 'role:customer'])->group(function () {
    Route::post('/customer/notifications/read', [CustomerNotificationController::class, 'markAllRead'])->name('customer.notifications.read');
    Route::get('/customer/dashboard', function () {
        $latest = \App\Models\WeightReading::query()->latest('measured_at')->first();
        $weightKg = (float) ($latest?->weight_kg ?? 0);
        $range = WeightPriceRange::query()->where('is_active', true)
            ->where('min_weight_kg', '<=', $weightKg)
            ->where('max_weight_kg', '>=', $weightKg)->orderBy('min_weight_kg')->first();
        $saved = Weighing::query()->where('user_id', auth()->id())->latest('weighed_at')->first();

        return view('customer.dashboard', [
            'currentWeightKg' => $weightKg,
            'currentWeightAt' => $latest?->measured_at,
            'weightRangeMinKg' => $range ? (float) $range->min_weight_kg : 0,
            'weightRangeMaxKg' => $range ? (float) $range->max_weight_kg : 0,
            'currentPrice' => $range?->priceFor($weightKg) ?? 0,
            'scaleStatus' => $latest && $latest->measured_at->gt(now()->subSeconds(10)) ? 'Connected' : 'Waiting for scale',
            'weightRecordCount' => Weighing::query()->where('user_id', auth()->id())->count(),
            'latestWeightKg' => $saved ? (float) $saved->weight_kg : null,
            'latestWeightPrice' => $saved ? (float) $saved->price : null,
            'latestWeightAt' => $saved?->weighed_at,
        ]);
    })->name('customer.dashboard');

    Route::get('/customer/account', [CustomerAccountController::class, 'show'])->name('customer.account');
    Route::put('/customer/account/profile', [CustomerAccountController::class, 'updateProfile'])->name('customer.account.profile.update');
    Route::put('/customer/account/password', [CustomerAccountController::class, 'updatePassword'])->name('customer.account.password.update');

    Route::get('/customer/weight-monitoring', function () {
        $latest = \App\Models\WeightReading::query()->latest('measured_at')->first();
        $weightKg = (float) ($latest?->weight_kg ?? 0);
        $range = WeightPriceRange::query()->where('is_active', true)
            ->where('min_weight_kg', '<=', $weightKg)
            ->where('max_weight_kg', '>=', $weightKg)->orderBy('min_weight_kg')->first();

        return view('customer.weight_monitoring', [
            'currentWeightKg' => $weightKg,
            'weightRangeMinKg' => $range ? (float) $range->min_weight_kg : 0,
            'weightRangeMaxKg' => $range ? (float) $range->max_weight_kg : 0,
            'currentPrice' => $range?->priceFor($weightKg) ?? 0,
            'priceRanges' => WeightPriceRange::query()->where('is_active', true)->orderBy('min_weight_kg')->get(),
            'weightRecordCount' => Weighing::query()->where('user_id', auth()->id())->count(),
            'scaleStatus' => $latest && $latest->measured_at->gt(now()->subSeconds(10)) ? 'Connected' : 'Waiting for scale',
        ]);
    })->name('customer.weight-monitoring');

    Route::get('/customer/weight-monitoring/latest', [WeightReadingController::class, 'latest'])
        ->name('customer.weight-monitoring.latest');
    Route::post('/customer/weighings', [WeighingController::class, 'store'])->name('customer.weighings.store');

    Route::get('/customer/weight-records', function () {
        return view('customer.weight_records', [
            'weightRecords' => Weighing::query()->where('user_id', auth()->id())->latest('weighed_at')->get(),
        ]);
    })->name('customer.weight-records');

    Route::get('/customer/announcement', function () {
        $announcements = \App\Models\Announcement::query()
            ->where(function ($query) {
                $query->where('status', 'Published')->orWhere(function ($scheduled) {
                    $scheduled->where('status', 'Scheduled')->whereNotNull('publication_at')->where('publication_at', '<=', now());
                });
            })
            ->where(fn ($query) => $query->whereNull('expiration_date')->orWhereDate('expiration_date', '>=', today()))
            ->where(fn ($query) => $query->whereNull('recipient_user_id')->orWhere('recipient_user_id', auth()->id()))
            ->latest('publication_at')->get()->map(fn ($item) => [
                'title' => $item->title,
                'description' => $item->content,
                'category' => $item->category,
                'type' => $item->category === 'Promotions' ? 'promo' : 'new',
                'posted_at' => $item->publication_at ?? $item->created_at,
                'attachment_url' => $item->attachment_path ? route('announcements.attachment', $item) : null,
                'attachment_name' => $item->attachment_name,
            ]);

        return view('customer.announcement', compact('announcements'));
    })->name('customer.announcement');
});

Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/admin/weight-pricing/ranges', [WeightPriceRangeController::class, 'index'])->name('admin.weight-pricing.ranges.index');
    Route::post('/admin/weight-pricing/ranges', [WeightPriceRangeController::class, 'store'])->name('admin.weight-pricing.ranges.store');
    Route::put('/admin/weight-pricing/ranges/{weightPriceRange}', [WeightPriceRangeController::class, 'update'])->name('admin.weight-pricing.ranges.update');
    Route::delete('/admin/weight-pricing/ranges/{weightPriceRange}', [WeightPriceRangeController::class, 'destroy'])->name('admin.weight-pricing.ranges.destroy');
    Route::get('/admin/dashboard', [AdminSalesController::class, 'dashboard'])->name('admin.dashboard');

    Route::get('/admin/sales-analytics', [AdminSalesController::class, 'analytics'])->name('admin.sales-analytics');

    Route::get('/admin/transactions', [AdminSalesController::class, 'transactions'])->name('admin.transactions');

    Route::get('/admin/weight-pricing', function () {
        return view('admin.pricing_management');
    })->name('admin.weight-pricing');

    Route::get('/admin/account-management', function () {
        return view('admin.account_management');
    })->name('admin.account-management');

    Route::get('/admin/announcements', function () {
        $customers = User::query()->where('role', 'customer')->orderBy('name')->get(['id', 'name', 'email', 'account_status']);
        return view('admin.announcement_notification_management', compact('customers'));
    })->name('admin.announcements');
    Route::get('/admin/announcements/data', [AnnouncementController::class, 'index'])->name('admin.announcements.data');
    Route::post('/admin/announcements', [AnnouncementController::class, 'store'])->name('admin.announcements.store');
    Route::put('/admin/announcements/{announcement}', [AnnouncementController::class, 'update'])->name('admin.announcements.update');
    Route::patch('/admin/announcements/{announcement}/status', [AnnouncementController::class, 'updateStatus'])->name('admin.announcements.status');
    Route::delete('/admin/announcements/{announcement}', [AnnouncementController::class, 'destroy'])->name('admin.announcements.destroy');

    Route::get('/admin/reports', function () {
        $transactions = Weighing::query()->with(['user', 'weightReading'])->latest('weighed_at')->get()
            ->map(fn (Weighing $item) => [
                'id' => 'TRX-'.str_pad((string) $item->id, 6, '0', STR_PAD_LEFT),
                'transaction_id' => 'TRX-'.str_pad((string) $item->id, 6, '0', STR_PAD_LEFT),
                'customer_id' => $item->user_id,
                'customer_name' => $item->user?->name ?? '—',
                'weight_kg' => (float) $item->weight_kg,
                'weight_range' => $item->range_label ?? '',
                'price' => (float) $item->price,
                'date_time' => $item->weighed_at,
                'device_id' => $item->weightReading?->device_id ?? '',
                'status' => 'Completed',
            ]);
        $weighingRecords = Weighing::query()->with(['user', 'weightReading'])->latest('weighed_at')->get()
            ->map(fn (Weighing $item) => [
                'id' => $item->id,
                'transaction_id' => 'TRX-'.str_pad((string) $item->id, 6, '0', STR_PAD_LEFT),
                'customer_name' => $item->user?->name ?? '—',
                'weight_kg' => (float) $item->weight_kg,
                'weight_range' => $item->range_label ?? '',
                'price' => (float) $item->price,
                'device_id' => $item->weightReading?->device_id ?? '',
                'date_time' => $item->weighed_at,
            ]);
        $customers = \App\Models\User::query()->where('role', 'customer')->orderByDesc('created_at')->get()
            ->map(fn ($customer) => [
                'id' => $customer->id,
                'name' => $customer->name,
                'status' => $customer->account_status ?? 'Active',
                'created_at' => $customer->created_at,
                'count' => $customer->weighings()->count(),
                'grams' => (float) $customer->weighings()->sum('weight_kg') * 1000,
                'amount' => (float) $customer->weighings()->sum('price'),
                'recent' => $customer->weighings()->latest('weighed_at')->value('weighed_at'),
            ]);

        return view('admin.reports', compact('transactions', 'weighingRecords', 'customers'));
    })->name('admin.reports');

    Route::get('/admin/accounts', [AdminAccountController::class, 'index'])->name('admin.accounts.index');
    Route::put('/admin/accounts/{user}', [AdminAccountController::class, 'update'])->name('admin.accounts.update');
    Route::patch('/admin/accounts/{user}/status', [AdminAccountController::class, 'updateStatus'])->name('admin.accounts.status');
});
