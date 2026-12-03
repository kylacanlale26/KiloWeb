@extends('layouts.master')

@section('title', 'My Account | KiloWeb')

@section('content')
@php
    $customerIsEditing = $errors->profile->any();
    $customerStatus = $customer->account_status ?? 'Active';
    $customerId = 'KW-CUST-'.str_pad((string) $customer->getKey(), 3, '0', STR_PAD_LEFT);
    $memberSince = $customer->created_at?->format('F Y') ?? 'Not available';
    $adminContactEmail = config('app.admin_contact_email');
    $showRewards = session()->has('reward_success');
@endphp

<div class="customer-account-page">
    <x-header active="account" />

    <main class="customer-account-content"
        data-profile-name="{{ $customer->name }}"
        data-profile-phone="{{ $customer->phone }}"
        data-profile-address="{{ $customer->address }}">
        <header class="account-page-heading">
            <h1>My Account</h1>
        </header>

        <section class="account-profile-summary" aria-label="Customer profile summary">
            <div class="account-profile-identity">
                <h2>{{ $customer->name }}</h2>
                <p>{{ $customer->email }}</p>
                <span class="account-profile-status">{{ $customerStatus }} Account</span>
            </div>
        </section>

        <div class="account-tabs" role="tablist" aria-label="Account sections">
            <button class="account-tab{{ $showRewards ? ' is-active' : '' }}" id="account-rewards-tab" type="button" role="tab" aria-selected="{{ $showRewards ? 'true' : 'false' }}" aria-controls="account-rewards-panel" data-account-tab="rewards" tabindex="{{ $showRewards ? '0' : '-1' }}">Rewards and Vouchers</button>
            <button class="account-tab{{ $showRewards ? '' : ' is-active' }}" id="account-profile-tab" type="button" role="tab" aria-selected="{{ $showRewards ? 'false' : 'true' }}" aria-controls="account-profile-panel" data-account-tab="profile" data-default-tab="profile" tabindex="{{ $showRewards ? '-1' : '0' }}">Profile</button>
            <button class="account-tab" id="account-security-tab" type="button" role="tab" aria-selected="false" aria-controls="account-security-panel" data-account-tab="security" tabindex="-1">Security</button>
        </div>

        @if (session('profile_success'))
            <div class="account-notice account-notice--success" role="status">{{ session('profile_success') }}</div>
        @endif
        @if (session('reward_success'))
            <div class="account-notice account-notice--success" role="status">{{ session('reward_success') }}</div>
        @endif
        @if (session('password_success'))
            <div class="account-notice account-notice--success" role="status">{{ session('password_success') }}</div>
        @endif

        <div class="account-feedback" id="account-feedback" role="status" hidden></div>

        <div class="account-page-grid">
        <section class="account-tab-panel" id="account-rewards-panel" role="tabpanel" aria-labelledby="account-rewards-tab" data-account-panel="rewards" @unless ($showRewards) hidden @endunless>
            <section class="account-panel" aria-labelledby="rewards-heading">
                <div class="account-panel-heading"><div><h2 id="rewards-heading">Rewards and Vouchers</h2><p>Claim rewards and vouchers available to you.</p></div></div>
                <div class="account-rewards-list">
                    @forelse (($rewards ?? collect()) as $reward)
                        <article class="account-reward-card">
                            <div><span class="account-reward-category">{{ $reward->category === 'Vouchers' ? 'Voucher' : 'Reward' }}</span><h3>{{ $reward->title }}</h3><p>{{ $reward->content }}</p></div>
                            @if ($reward->claimed)
                                <button class="account-primary-button" type="button" disabled>Claimed</button>
                            @else
                                <form method="POST" action="{{ route('customer.account.rewards.claim', $reward) }}">@csrf<button class="account-primary-button" type="submit">Claim</button></form>
                            @endif
                        </article>
                    @empty
                        <p class="account-rewards-empty">No rewards or vouchers are available right now.</p>
                    @endforelse
                </div>
            </section>
        </section>
        <section class="account-tab-panel" id="account-profile-panel" role="tabpanel" aria-labelledby="account-profile-tab" data-account-panel="profile" @if ($showRewards) hidden @endif>
            <section class="account-panel" aria-labelledby="personal-information-heading">
                <div class="account-panel-heading">
                    <div><h2 id="personal-information-heading">Personal Information</h2></div>
                    <button class="account-outline-button" id="edit-profile-button" type="button" @if ($customerIsEditing) hidden @endif>Edit Profile</button>
                </div>

                <form id="profile-form" action="{{ route('customer.account.profile.update') }}" method="POST" data-account-request>
                    @csrf
                    @method('PUT')
                    <fieldset class="account-fieldset" id="profile-fields" @disabled(! $customerIsEditing)>
                        <div class="account-form-grid">
                            <div class="account-field">
                                <label for="profile-name">Full Name</label>
                                <input id="profile-name" name="name" type="text" value="{{ old('name', $customer->name) }}" maxlength="255" required aria-describedby="profile-name-error">
                                <span class="account-field-error" id="profile-name-error">{{ $errors->profile->first('name') }}</span>
                            </div>
                            <div class="account-field">
                                <label for="profile-email">Email Address</label>
                                <input id="profile-email" type="email" value="{{ $customer->email }}" readonly aria-describedby="profile-email-help">
                                <span class="account-field-help" id="profile-email-help">Your registered email address.</span>
                            </div>
                            <div class="account-field">
                                <label for="profile-phone">Phone Number <span>(optional)</span></label>
                                <input id="profile-phone" name="phone" type="tel" value="{{ old('phone', $customer->phone) }}" maxlength="30" autocomplete="tel" aria-describedby="profile-phone-error">
                                <span class="account-field-error" id="profile-phone-error">{{ $errors->profile->first('phone') }}</span>
                            </div>
                            <div class="account-field account-field--full">
                                <label for="profile-address">Address <span>(optional)</span></label>
                                <textarea id="profile-address" name="address" rows="3" maxlength="2000" autocomplete="street-address" aria-describedby="profile-address-error">{{ old('address', $customer->address) }}</textarea>
                                <span class="account-field-error" id="profile-address-error">{{ $errors->profile->first('address') }}</span>
                            </div>
                        </div>
                    </fieldset>
                    <div class="account-form-actions" id="profile-form-actions" @unless ($customerIsEditing) hidden @endunless>
                        <button class="account-secondary-button" id="cancel-profile-edit" type="button">Cancel</button>
                        <button class="account-primary-button" type="submit">Save Changes</button>
                    </div>
                </form>
            </section>
        </section>

        <section class="account-tab-panel" id="account-security-panel" role="tabpanel" aria-labelledby="account-security-tab" data-account-panel="security" hidden>
            <section class="account-panel account-security-panel" aria-labelledby="security-heading">
                <div class="account-panel-heading"><div><h2 id="security-heading">Security</h2><p>Change your account password.</p></div></div>
                <form id="password-form" action="{{ route('customer.account.password.update') }}" method="POST" data-account-request>
                    @csrf
                    @method('PUT')
                    <div class="account-form-grid">
                        @foreach ([
                            'current_password' => ['Current Password', 'current-password'],
                            'password' => ['New Password', 'new-password'],
                            'password_confirmation' => ['Confirm New Password', 'new-password'],
                        ] as $field => [$label, $autocomplete])
                            <div class="account-field account-password-field">
                                <label for="{{ $field }}">{{ $label }}</label>
                                <div class="account-password-input-wrap">
                                    <input id="{{ $field }}" name="{{ $field }}" type="password" autocomplete="{{ $autocomplete }}" required aria-describedby="{{ $field }}-error">
                                    <button type="button" class="account-password-toggle" data-toggle-password="{{ $field }}" aria-label="Show {{ strtolower($label) }}">Show</button>
                                </div>
                                <span class="account-field-error" id="{{ $field }}-error">{{ $errors->password->first($field) }}</span>
                            </div>
                        @endforeach
                    </div>
                    <p class="account-password-hint">Use at least 8 characters, including letters and numbers.</p>
                    @if ($errors->password->has('current_password') || $errors->password->has('password'))
                        <div class="account-validation-summary" role="alert">{{ $errors->password->first() }}</div>
                    @endif
                    <div class="account-form-actions account-form-actions--start">
                        <button class="account-primary-button" type="submit">Change Password</button>
                    </div>
                </form>
            </section>
        </section>

        <section class="account-panel account-information-panel" aria-labelledby="account-information-heading" data-account-information @if ($showRewards) hidden @endif>
            <div class="account-panel-heading"><div><h2 id="account-information-heading">Account Information</h2></div></div>
            <dl class="account-information-list">
                <div><dt>Account ID</dt><dd>{{ $customerId }}</dd></div>
                <div><dt>Account Status</dt><dd><span class="account-readonly-status"><i aria-hidden="true"></i>{{ $customerStatus }}</span></dd></div>
                <div><dt>Member Since</dt><dd>{{ $memberSince }}</dd></div>
            </dl>
        </section>

        <section class="account-support-panel" aria-labelledby="account-support-heading">
            <div><h2 id="account-support-heading">Need Help?</h2><p>Contact the KiloWeb administrator if you need assistance with your account.</p>
                @if ($adminContactEmail)
                    <a class="account-contact-link" href="mailto:{{ $adminContactEmail }}"><svg viewBox="0 0 24 24" focusable="false" aria-hidden="true"><path d="M3 5.5h18v13H3zM3.5 6l8.5 7 8.5-7"/></svg>Contact Administrator</a>
                @else
                    <span class="account-contact-unavailable">Administrator contact is not configured.</span>
                @endif
            </div>
        </section>
        </div>
    </main>
</div>
@endsection

@push('scripts')
    @vite('resources/js/app.js')
@endpush
