@extends('layouts.master')

@section('title', 'Shop Announcements | KiloWeb')

@section('content')
<div class="customer-announcements-page">
    <x-header active="announcement" />

    @php
        $announcements = collect($announcements ?? []);
    @endphp

    <main class="customer-announcements-content">
        <h1 class="customer-announcements-title">Shop Announcement!</h1>

        <section class="announcement-timeline" aria-label="Shop announcements">
            @forelse ($announcements as $announcement)
                @php
                    $announcementType = strtolower((string) data_get($announcement, 'type', 'new'));
                    $tagType = in_array($announcementType, ['new', 'pricing', 'promo'], true) ? $announcementType : 'new';
                    $postedAt = data_get($announcement, 'created_at') ?? data_get($announcement, 'posted_at');
                @endphp
                <article class="customer-announcement-card">
                    <span class="customer-announcement-dot" aria-hidden="true"></span>
                    <div class="customer-announcement-meta">
                        <span class="customer-announcement-tag customer-announcement-tag--{{ $tagType }}">{{ ucfirst($tagType) }}</span>
                        @if ($postedAt)
                            <time @if ($postedAt instanceof \DateTimeInterface) datetime="{{ $postedAt->format(DATE_ATOM) }}" @endif>
                                Posted
                                @if ($postedAt instanceof \DateTimeInterface)
                                    {{ $postedAt->format('M j, Y') }}
                                @else
                                    {{ $postedAt }}
                                @endif
                            </time>
                        @endif
                    </div>
                    <h2>{{ data_get($announcement, 'title', '') }}</h2>
                    @if (data_get($announcement, 'description'))
                        <p>{{ data_get($announcement, 'description') }}</p>
                    @endif
                    @if (data_get($announcement, 'attachment_url'))
                        <a class="customer-announcement-attachment" href="{{ data_get($announcement, 'attachment_url') }}" target="_blank" rel="noopener">View attachment</a>
                    @endif
                </article>
            @empty
                <p class="customer-announcements-empty">There's no announcement</p>
            @endforelse
        </section>
    </main>
</div>
@endsection

@push('scripts')
    @vite('resources/js/app.js')
@endpush
