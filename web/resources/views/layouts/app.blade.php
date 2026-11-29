<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#103b50">
    <meta name="description" content="CivicSauti helps citizens report public concerns and follow accountability issues.">
    <title>@yield('title', 'CivicSauti — Your Voice. Your Nation. Your Future.')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/civicsauti-icon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <div class="app-shell">
        <aside class="sidebar" id="app-sidebar" aria-label="Main navigation">
            <a class="brand" href="{{ route('dashboard') }}" aria-label="CivicSauti home">
                <img class="brand-icon" src="{{ asset('images/civicsauti-icon.png') }}" alt="">
                <span class="brand-wordmark" aria-hidden="true">
                    <strong>Civic<span>Sauti</span></strong>
                    <small>Your Voice. Your Nation. Your Future.</small>
                </span>
            </a>
            <div class="country-switch">
                <span class="country-flag" aria-hidden="true">🇺🇬</span>
                <span><strong>Uganda</strong><small>Country workspace</small></span>
                <span class="country-caret" aria-hidden="true">⌄</span>
            </div>
            <nav class="primary-nav">
                <a class="nav-link {{ ($activeNav ?? '') === 'dashboard' ? 'is-active' : '' }}" href="{{ route('dashboard') }}">
                    <span class="nav-icon" aria-hidden="true">⌂</span><span>Dashboard</span>
                </a>
                <a class="nav-link" href="{{ route('dashboard') }}#report-form">
                    <span class="nav-icon" aria-hidden="true">＋</span><span>Report an Issue</span>
                </a>
                <a class="nav-link {{ ($activeNav ?? '') === 'reports' ? 'is-active' : '' }}" href="{{ auth()->check() ? route('reports.mine') : route('login') }}">
                    <span class="nav-icon" aria-hidden="true">▤</span><span>My Reports</span>
                </a>
                <a class="nav-link {{ ($activeNav ?? '') === 'track' ? 'is-active' : '' }}" href="{{ route('reports.track') }}">
                    <span class="nav-icon" aria-hidden="true">▤</span><span>Track a Report</span>
                </a>
                <a class="nav-link {{ ($activeNav ?? '') === 'discussions' ? 'is-active' : '' }}" href="{{ route('discussions.index') }}">
                    <span class="nav-icon" aria-hidden="true">☷</span><span>Discussions</span>
                </a>
                <a class="nav-link" href="{{ route('dashboard') }}#accountability">
                    <span class="nav-icon" aria-hidden="true">◫</span><span>Transparency</span>
                </a>
                @can('review-reports')
                    <a class="nav-link {{ ($activeNav ?? '') === 'discussion-moderation' ? 'is-active' : '' }}" href="{{ route('moderation.discussions.index') }}">
                        <span class="nav-icon" aria-hidden="true">✓</span><span>Discussion review</span>
                    </a>
                    <a class="nav-link {{ ($activeNav ?? '') === 'moderation' ? 'is-active' : '' }}" href="{{ route('moderation.reports.index') }}">
                        <span class="nav-icon" aria-hidden="true">✓</span><span>Report review</span>
                    </a>
                @endcan
            </nav>
            <div class="sidebar-note">
                <span class="note-mark" aria-hidden="true">✓</span>
                <strong>Your voice matters</strong>
                <p>Share public concerns. Reports stay private unless reviewed and approved for publication.</p>
            </div>
            <div class="sidebar-footer">
                <span class="online-dot" aria-hidden="true"></span>
                Independent citizen platform
            </div>
        </aside>

        <div class="page-column">
            <header class="topbar">
                <button class="menu-toggle" type="button" aria-label="Open navigation" aria-controls="app-sidebar" aria-expanded="false">
                    <span></span><span></span><span></span>
                </button>
                <div class="topbar-context">
                    <span class="context-dot" aria-hidden="true"></span>
                    <span>Citizen reporting portal</span>
                </div>
                <div class="topbar-actions">
                    <a class="topbar-help" href="#privacy-note">Privacy &amp; safety</a>
                    <span class="topbar-divider" aria-hidden="true"></span>
                    <span class="topbar-country"><span aria-hidden="true">🇺🇬</span> Uganda</span>
                    @auth
                        <span class="topbar-divider" aria-hidden="true"></span>
                        <span class="topbar-user">{{ auth()->user()->name }}</span>
                        <form action="{{ route('logout') }}" method="post">
                            @csrf
                            <button class="topbar-signin" type="submit">Sign out</button>
                        </form>
                    @else
                        <span class="topbar-divider" aria-hidden="true"></span>
                        <a class="topbar-signin" href="{{ route('login') }}">Sign in</a>
                    @endauth
                </div>
            </header>

            <main class="main-content">
                @yield('content')
            </main>
        </div>
    </div>
    <div class="sidebar-backdrop" hidden></div>
</body>
</html>
