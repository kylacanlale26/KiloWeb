<!DOCTYPE html>
<html lang="en">
<head>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'KiloWeb')</title>
    <link rel="icon" type="image/svg+xml" href="{{ Vite::asset('resources/logo/kiloweb_favicon.svg') }}">
    @vite('resources/css/app.css')
    @stack('styles')
</head>
<body>

<div class="app-loading-screen" id="app-loading-screen" aria-hidden="true" hidden>
    <div class="app-loading-screen__content" role="status" aria-live="polite">
        <img src="{{ Vite::asset('resources/logo/kiloweb_logo.svg') }}" alt="">
        <span class="app-loading-screen__spinner" aria-hidden="true"></span>
        <p>Loading KiloWeb…</p>
    </div>
</div>

<div>

    @yield('content')

</div>

@stack('scripts')

</body>
</html>
