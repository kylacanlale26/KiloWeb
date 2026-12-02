@props(['active' => null, 'notifications' => []])

@php
    $active ??= match (trim(request()->path(), '/')) {
        'dashboard' => 'dashboard',
        'customer/weight-monitoring' => 'weight-monitoring',
        'customer/weight-records' => 'weight-records',
        'customer/announcement' => 'announcement',
        'customer/account' => 'account',
        default => null,
    };
@endphp

@php
    $customerNotifications = collect($notifications ?? []);
    if ($customerNotifications->isEmpty() && auth()->check() && auth()->user()->role === 'customer') {
        $customerNotifications = \App\Models\Announcement::query()
            ->leftJoin('announcement_reads as notification_reads', function ($join) {
                $join->on('announcements.id', '=', 'notification_reads.announcement_id')
                    ->where('notification_reads.user_id', '=', auth()->id());
            })
            ->where(fn ($query) => $query->whereNull('announcements.recipient_user_id')->orWhere('announcements.recipient_user_id', auth()->id()))
            ->where(fn ($query) => $query->where('announcements.status', 'Published')->orWhere(function ($scheduled) {
                $scheduled->where('announcements.status', 'Scheduled')->whereNotNull('announcements.publication_at')->where('announcements.publication_at', '<=', now());
            }))
            ->where(fn ($query) => $query->whereNull('announcements.expiration_date')->orWhereDate('announcements.expiration_date', '>=', today()))
            ->orderByDesc('announcements.publication_at')
            ->limit(10)
            ->get(['announcements.*', 'notification_reads.read_at as notification_read_at'])
            ->map(fn ($announcement) => [
                'title' => $announcement->title,
                'message' => $announcement->content,
                'created_at' => $announcement->publication_at ?? $announcement->created_at,
                'read_at' => $announcement->notification_read_at,
            ]);
    }
    $unreadNotifications = $customerNotifications->filter(fn ($notification) =>
        data_get($notification, 'read_at') === null && ! (bool) data_get($notification, 'is_read', false)
    );
@endphp

<header class="customer-header">
    <a class="customer-header__brand" href="{{ url('/dashboard') }}">
        <img src="{{ Vite::asset('resources/logo/kiloweb_logo.svg') }}" alt="" aria-hidden="true">
        <span>KiloWeb</span>
    </a>

    <nav class="customer-header__navigation" aria-label="Customer navigation">
        <a href="{{ url('/customer/dashboard') }}" @class(['customer-header__link', 'is-active' => $active === 'dashboard']) @if ($active === 'dashboard') aria-current="page" @endif>Dashboard</a>
        <a href="{{ url('/customer/weight-monitoring') }}" @class(['customer-header__link', 'is-active' => $active === 'weight-monitoring']) @if ($active === 'weight-monitoring') aria-current="page" @endif>Weight Monitoring</a>
        <a href="{{ url('/customer/weight-records') }}" @class(['customer-header__link', 'is-active' => $active === 'weight-records']) @if ($active === 'weight-records') aria-current="page" @endif>Weight Records</a>
        <a href="{{ url('/customer/announcement') }}" @class(['customer-header__link', 'is-active' => $active === 'announcement']) @if ($active === 'announcement') aria-current="page" @endif>Announcement</a>
        <a href="{{ url('/customer/account') }}" @class(['customer-header__link', 'is-active' => $active === 'account']) @if ($active === 'account') aria-current="page" @endif>My Account</a>
    </nav>

    <div class="customer-header__actions">
        <details class="customer-header__notifications" id="customer-notifications">
            <summary aria-label="Notifications{{ $unreadNotifications->isNotEmpty() ? ', unread items' : '' }}" title="Notifications">
                <span
                    class="customer-header__notification-icon{{ $unreadNotifications->isNotEmpty() ? ' is-active' : '' }}"
                    style="--notification-icon: url('{{ Vite::asset('resources/icons/notifications.svg') }}')"
                    aria-hidden="true"
                ></span>
                @if ($unreadNotifications->isNotEmpty())
                    <span class="customer-header__notification-count">{{ $unreadNotifications->count() > 99 ? '99+' : $unreadNotifications->count() }}</span>
                @endif
            </summary>
            <div class="customer-notification-popover" aria-label="Notifications list">
                <h2>Notifications</h2>
                @if ($unreadNotifications->isNotEmpty())
                    <form method="POST" action="{{ route('customer.notifications.read') }}">
                        @csrf
                        <button class="customer-notification-mark-read" type="submit">Mark all as read</button>
                    </form>
                @endif
                @if ($customerNotifications->isEmpty())
                    <p class="customer-notification-empty">No notifications</p>
                @else
                    <ul>
                        @foreach ($customerNotifications as $notification)
                            @php
                                $notificationUnread = data_get($notification, 'read_at') === null && ! (bool) data_get($notification, 'is_read', false);
                                $notificationTime = data_get($notification, 'created_at');
                            @endphp
                            <li @class(['is-unread' => $notificationUnread])>
                                <a href="{{ route('customer.announcement') }}">
                                    <strong>{{ data_get($notification, 'title', 'Notification') }}</strong>
                                    @if (data_get($notification, 'message'))
                                        <p>{{ data_get($notification, 'message') }}</p>
                                    @endif
                                    @if ($notificationTime)
                                        <time>{{ $notificationTime instanceof \DateTimeInterface ? $notificationTime->format('M j, Y, g:i A') : $notificationTime }}</time>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </details>

        <form class="customer-header__logout" method="POST" action="{{ route('logout', [], false) }}">
            @csrf
            <button type="submit">Logout</button>
        </form>
    </div>
</header>
