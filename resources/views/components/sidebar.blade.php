@php
    $active ??= match (trim(request()->path(), '/')) {
        'admin/dashboard' => 'dashboard',
        'admin/sales-analytics' => 'sales-analytics',
        'admin/transactions' => 'transactions',
        'admin/weight-pricing' => 'weight-pricing',
        'admin/account-management' => 'account-management',
        'admin/announcements' => 'announcements',
        'admin/reports' => 'reports',
        default => null,
    };
@endphp

@push('scripts')
    @vite('resources/js/app.js')
@endpush

<aside class="admin-sidebar" aria-label="Admin sidebar">
    <button class="admin-sidebar__toggle" type="button" data-sidebar-toggle aria-expanded="true" aria-label="Collapse sidebar" title="Collapse sidebar">
        <img src="{{ Vite::asset('resources/icons/close.svg') }}" alt="">
    </button>

    <nav class="admin-sidebar__navigation" aria-label="Admin navigation">
        <a href="{{ url('/admin/dashboard') }}" @class(['admin-sidebar__link', 'is-active' => $active === 'dashboard']) @if ($active === 'dashboard') aria-current="page" @endif title="Dashboard">
            <img src="{{ Vite::asset('resources/icons/dashboard.svg') }}" alt="">
            <span>Dashboard</span>
        </a>
        <a href="{{ url('/admin/sales-analytics') }}" @class(['admin-sidebar__link', 'is-active' => $active === 'sales-analytics']) @if ($active === 'sales-analytics') aria-current="page" @endif title="Sales Analytics">
            <img src="{{ Vite::asset('resources/icons/analytics.svg') }}" alt="">
            <span>Sales Analytics</span>
        </a>
        <a href="{{ url('/admin/transactions') }}" @class(['admin-sidebar__link', 'is-active' => $active === 'transactions']) @if ($active === 'transactions') aria-current="page" @endif title="Transactions">
            <img src="{{ Vite::asset('resources/icons/transactions.svg') }}" alt="">
            <span>Transactions</span>
        </a>
        <a href="{{ url('/admin/weight-pricing') }}" @class(['admin-sidebar__link', 'is-active' => $active === 'weight-pricing']) @if ($active === 'weight-pricing') aria-current="page" @endif title="Weight &amp; Pricing">
            <img src="{{ Vite::asset('resources/icons/price.svg') }}" alt="">
            <span>Weight &amp; Pricing</span>
        </a>
        <a href="{{ url('/admin/account-management') }}" @class(['admin-sidebar__link', 'is-active' => $active === 'account-management']) @if ($active === 'account-management') aria-current="page" @endif title="Account Management">
            <img src="{{ Vite::asset('resources/icons/accounts.svg') }}" alt="">
            <span>Account Management</span>
        </a>
        <a href="{{ url('/admin/announcements') }}" @class(['admin-sidebar__link', 'is-active' => $active === 'announcements']) @if ($active === 'announcements') aria-current="page" @endif title="Announcements">
            <img src="{{ Vite::asset('resources/icons/announcement.svg') }}" alt="">
            <span>Announcements</span>
        </a>
        <a href="{{ url('/admin/reports') }}" @class(['admin-sidebar__link', 'is-active' => $active === 'reports']) @if ($active === 'reports') aria-current="page" @endif title="Reports">
            <img src="{{ Vite::asset('resources/icons/reports.svg') }}" alt="">
            <span>Reports</span>
        </a>
    </nav>
</aside>
