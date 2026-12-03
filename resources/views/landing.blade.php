@extends('layouts.master')

@section('title', 'KiloWeb')

@push('styles')
    @vite('resources/css/app.css')
@endpush

@section('content')
<main class="landing-page">
    <section class="welcome-section" aria-labelledby="kiloweb-title">
        @php
            $showSignup = $errors->has('name_or_company') || old('name_or_company') !== null;
        @endphp
        <div class="welcome-content {{ $showSignup ? 'is-registering' : '' }}">
            <p class="brand-name" id="kiloweb-title">KiloWeb</p>
            <h1 id="auth-heading">{{ $showSignup ? 'Create your account' : 'Sign in to manage your scale' }}</h1>

            <div class="auth-panels" id="auth-panels">
                <section class="auth-panel {{ $showSignup ? '' : 'is-active' }}" id="sign-in" aria-labelledby="auth-heading" @if ($showSignup) hidden @endif>
                    <form class="auth-form" method="POST" action="{{ route('login.submit', [], false) }}">
                        @csrf
                        <label class="visually-hidden" for="login-identity">Username or email</label>
                        <input id="login-identity" name="identity" type="text" placeholder="username or email" autocomplete="username">

                        <label class="visually-hidden" for="login-password">Password</label>
                        <input id="login-password" name="password" type="password" placeholder="Password" autocomplete="current-password">

                        @if ($errors->any() && !$showSignup)
                            <div class="auth-errors" role="alert">
                                @foreach ($errors->all() as $error)
                                    <p>{{ $error }}</p>
                                @endforeach
                            </div>
                        @endif

                        <button class="auth-button" type="submit">Sign in</button>
                    </form>
                    <div class="auth-switch-prompt">
                        <p class="signup-prompt">Don't have an account?</p>
                        <button class="auth-switch-link" type="button" data-show-panel="sign-up">Sign up</button>
                    </div>
                </section>

                <section class="auth-panel {{ $showSignup ? 'is-active' : '' }}" id="sign-up" aria-labelledby="signup-heading" @unless ($showSignup) hidden @endunless>
                    <form class="auth-form registration-form" method="POST" action="{{ route('register', [], false) }}">
                        @csrf
                        <div class="registration-columns">
                            <div class="registration-group">
                                <h2 class="auth-panel-heading" id="signup-heading">Enter your information to get started</h2>

                                <label class="visually-hidden" for="signup-name">Name or Company</label>
                                <input id="signup-name" name="name_or_company" type="text" placeholder="Name or Company" autocomplete="name" value="{{ old('name_or_company') }}">

                                <label class="visually-hidden" for="signup-email">Email</label>
                                <input id="signup-email" name="email" type="email" placeholder="Email" autocomplete="email" value="{{ old('email') }}">

                                <label class="visually-hidden" for="signup-password">Password</label>
                                <input id="signup-password" name="password" type="password" placeholder="Password" autocomplete="new-password">

                                <label class="visually-hidden" for="signup-password-confirm">Confirm Password</label>
                                <input id="signup-password-confirm" name="password_confirmation" type="password" placeholder="Confirm Password" autocomplete="new-password">
                            </div>

                            <div class="registration-group">
                                <h3 class="additional-info-heading">Additional Information</h3>

                                <label class="visually-hidden" for="signup-phone">Phone number</label>
                                <input id="signup-phone" name="phone" type="tel" placeholder="Phone number" autocomplete="tel" value="{{ old('phone') }}">

                                <label class="visually-hidden" for="signup-address">Address</label>
                                <textarea id="signup-address" name="address" placeholder="Address" autocomplete="street-address" rows="3">{{ old('address') }}</textarea>
                            </div>
                        </div>

                        @if ($errors->any() && $showSignup)
                            <div class="auth-errors" role="alert">
                                @foreach ($errors->all() as $error)
                                    <p>{{ $error }}</p>
                                @endforeach
                            </div>
                        @endif

                        <button class="auth-button" type="submit">Sign up</button>
                        <p class="terms-notice">By creating an account, you agree to the system's terms and privacy policy.</p>
                    </form>
                    <div class="auth-switch-prompt">
                        <p class="signup-prompt">Already have an account?</p>
                        <button class="auth-switch-link" type="button" data-show-panel="sign-in">Sign in</button>
                    </div>
                </section>
            </div>

            <img class="scale-logo" src="{{ Vite::asset('resources/logo/kiloweb_logo.svg') }}" alt="KiloWeb weighing scale logo">
        </div>
    </section>

    <section class="updates-section" aria-labelledby="updates-heading">
        <h2 id="updates-heading">What's new in KiloWeb?</h2>
        <div class="updates-list">
            @php
                $updates = collect($updates ?? []);
            @endphp
            @if ($updates->isEmpty())
                <p class="empty-state">There's no recent update</p>
            @else
                @foreach ($updates as $update)
                <article class="update-card">
                    <span class="content-tag content-tag--latest">Latest</span>
                    <h3>{{ $update->title ?? '' }}</h3>
                    @if (!empty($update->content))
                        <p>{{ $update->content }}</p>
                    @endif
                </article>
                @endforeach
            @endif
        </div>
    </section>

    <section class="announcements-section" aria-labelledby="announcements-heading">
        <h2 id="announcements-heading">Shop Announcement!</h2>
        <div class="announcement-list">
            @php
                $announcements = collect($announcements ?? []);
            @endphp
            @if ($announcements->isEmpty())
                <p class="empty-state empty-state--announcements">There's no announcement</p>
            @else
                @foreach ($announcements as $announcement)
                @php
                    $announcementType = $announcement->category === 'Promotions' ? 'promo' : 'new';
                    $tagType = in_array($announcementType, ['new', 'pricing', 'promo'], true) ? $announcementType : 'new';
                @endphp
                <article class="announcement-card">
                    <span class="announcement-timeline-dot" aria-hidden="true"></span>
                    <div class="announcement-meta">
                        <span class="content-tag content-tag--{{ $tagType }}">{{ ucfirst($tagType) }}</span>
                    @php($postedAt = $announcement->publication_at ?? $announcement->created_at)
                    @if ($postedAt)
                            <time datetime="{{ $postedAt->toDateString() }}">Posted {{ $postedAt->format('M j, Y') }}</time>
                        @endif
                    </div>
                    <h3>{{ $announcement->title ?? '' }}</h3>
                    @if (!empty($announcement->content))
                        <p>{{ $announcement->content }}</p>
                    @endif
                </article>
                @endforeach
            @endif
        </div>
    </section>
</main>
@endsection

@push('scripts')
    @vite('resources/js/app.js')
@endpush
