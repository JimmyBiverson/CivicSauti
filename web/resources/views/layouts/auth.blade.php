<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#103b50">
    <title>@yield('title', 'CivicSauti — Account')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/civicsauti-icon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="auth-page">
    <main class="auth-shell">
        <a class="auth-brand" href="{{ route('dashboard') }}" aria-label="CivicSauti home">
            <img src="{{ asset('images/civicsauti-logo.png') }}" alt="CivicSauti — Your Voice. Your Nation. Your Future.">
        </a>
        <section class="auth-card">
            @yield('content')
        </section>
        <p class="auth-disclaimer">CivicSauti is an independent citizen platform, not a government reporting authority.</p>
    </main>
</body>
</html>
