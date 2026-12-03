<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'TindaPresyo') · {{ config('tindapresyo.market_name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <script src="{{ asset('js/app.js') }}" defer></script>
</head>
<body>

{{-- ============ Top bar and menu (the menu depends on the user's role) ============ --}}
@php $u = auth()->user(); @endphp
<header class="topbar">
    <div class="container">
        <a class="brand" href="{{ route('home') }}" aria-label="TindaPresyo home">
            <svg viewBox="0 0 32 32" fill="none" aria-hidden="true">
                <path d="M4 16.5V5a1 1 0 0 1 1-1h11.5a1 1 0 0 1 .7.3l10.5 10.5a1 1 0 0 1 0 1.4l-10.9 10.9a1 1 0 0 1-1.4 0L4.3 17.2a1 1 0 0 1-.3-.7Z" fill="#e9a21b"/>
                <circle cx="10" cy="10" r="2.2" fill="#114a30"/>
                <path d="M14 17.5h6M14 20.5h6M16 14.5h2.6a1.6 1.6 0 0 1 0 3.2H15.6" stroke="#114a30" stroke-width="1.6" stroke-linecap="round"/>
            </svg>
            <span>TindaPresyo<small>{{ config('tindapresyo.market_name') }}</small></span>
        </a>

        <button class="nav-toggle" id="nav-toggle" aria-label="Open menu" aria-expanded="false" aria-controls="main-nav">☰ Menu</button>

        @php
            // Helper: a menu link that highlights itself on its own page.
            $link = fn ($route, $label, $match = null, $params = []) =>
                '<a href="' . route($route, $params) . '" class="' . (request()->routeIs($match ?? $route) ? 'active' : '') . '">' . e($label) . '</a>';
            $priceTools = ['prices.*', 'analysis.*', 'admin.reference.*'];
        @endphp
        <nav class="nav" id="main-nav" aria-label="Main menu">
            @guest
                {!! $link('prices.index', 'Price Board', 'prices.*') !!}
                {!! $link('analysis.trends', 'Price Trends') !!}
                {!! $link('analysis.compare', 'Compare Prices') !!}
                {!! $link('track', 'Track a Complaint') !!}
                {!! $link('login', 'Log in') !!}
                <a href="{{ route('register') }}" class="btn small accent nav-cta">Register</a>
            @else
                {!! $link('dashboard', 'Dashboard') !!}

                @if ($u->isAdmin())
                    {!! $link('admin.complaints.index', 'Complaints', 'admin.complaints.*') !!}
                    {!! $link('alerts.index', 'Price Alerts', 'alerts.*') !!}
                @elseif ($u->isInspector())
                    {!! $link('posting.index', 'Post Prices', 'posting.*') !!}
                    {!! $link('verification.index', 'Verify Prices', 'verification.*') !!}
                    {!! $link('alerts.index', 'Price Alerts', 'alerts.*') !!}
                @elseif ($u->isVendor())
                    {!! $link('posting.index', 'Post My Prices', 'posting.*') !!}
                    {!! $link('vendor.stalls.index', 'My Stalls', 'vendor.stalls.*') !!}
                    {!! $link('vendor.complaints.index', 'Complaints', 'vendor.complaints.*') !!}
                @elseif ($u->isShopper())
                    {!! $link('shopper.complaints.create', 'Report a Price Concern') !!}
                    {!! $link('shopper.complaints.index', 'My Complaints', ['shopper.complaints.index', 'shopper.complaints.show']) !!}
                @endif

                <details class="menu {{ request()->routeIs(...$priceTools) ? 'active' : '' }}">
                    <summary>Prices</summary>
                    <div class="menu-list">
                        {!! $link('prices.index', 'Price Board', 'prices.*') !!}
                        {!! $link('analysis.trends', 'Price Trends') !!}
                        {!! $link('analysis.compare', 'Compare Prices') !!}
                        @if ($u->isAdmin())
                            {!! $link('admin.reference.index', 'Reference Prices', 'admin.reference.*') !!}
                            {!! $link('posting.index', 'Post Prices', 'posting.*') !!}
                            {!! $link('verification.index', 'Verify Prices', 'verification.*') !!}
                        @endif
                    </div>
                </details>

                @if ($u->isAdmin())
                    <details class="menu {{ request()->routeIs('admin.stalls.*', 'admin.flagged.*', 'admin.commodities.*') ? 'active' : '' }}">
                        <summary>Stalls</summary>
                        <div class="menu-list">
                            {!! $link('admin.stalls.index', 'All Stalls', 'admin.stalls.*') !!}
                            {!! $link('admin.flagged.index', 'Flagged Stalls', 'admin.flagged.*') !!}
                            {!! $link('admin.commodities.index', 'Commodities', 'admin.commodities.*') !!}
                        </div>
                    </details>
                    {!! $link('admin.reports.index', 'Reports', 'admin.reports.*') !!}
                @endif

                <details class="menu {{ request()->routeIs('profile.*', 'evaluation.*', 'admin.users.*', 'admin.evaluation.*', 'admin.settings.*') ? 'active' : '' }}">
                    <summary>{{ \Illuminate\Support\Str::before($u->name, ' (') }}</summary>
                    <div class="menu-list right">
                        <span class="menu-note">{{ $u->roleLabel() }}</span>
                        {!! $link('profile.edit', 'My Profile', 'profile.*') !!}
                        @if ($u->isAdmin())
                            {!! $link('admin.users.index', 'User Accounts', 'admin.users.*') !!}
                            {!! $link('admin.settings.edit', 'Settings', 'admin.settings.*') !!}
                            {!! $link('admin.evaluation.index', 'Evaluation Results', 'admin.evaluation.*') !!}
                        @else
                            {!! $link('evaluation.form', 'Evaluate the System', 'evaluation.*') !!}
                        @endif
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="linklike">Log out</button>
                        </form>
                    </div>
                </details>
            @endguest
        </nav>
    </div>
</header>

{{-- ============ Page content ============ --}}
<main class="container">
    @if (session('success'))
        <div class="alert success" role="status">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert error" role="alert">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert error" role="alert">
            <strong>Please fix the following:</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @yield('content')
</main>

<footer class="footer">
    <div class="container">
        TindaPresyo: A Web-Based Price Monitoring System with Decision Support ·
        St. Paul University Philippines · Capstone Project
    </div>
</footer>

</body>
</html>
