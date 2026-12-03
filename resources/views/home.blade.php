@extends('layouts.app')
@section('title', 'Home')

@section('content')
<section class="hero">
    <h1>Know the posted price. Compare before you buy. Keep the market fair.</h1>
    <p>TindaPresyo keeps every posted price in one place. Shoppers can compare prices and see how they change, vendors post their prices daily, and the market office gets alerts and reports to decide where to act.</p>
    <div class="actions">
        <a class="btn accent" href="{{ route('prices.index') }}">View today's prices</a>
        <a class="btn ghost" href="{{ route('analysis.compare') }}">Compare prices</a>
        @guest
            <a class="btn ghost" href="{{ route('register') }}">Create an account</a>
        @else
            <a class="btn ghost" href="{{ route('dashboard') }}">Go to my dashboard</a>
        @endguest
    </div>
</section>

<div class="grid cols-4 mb">
    <div class="card stat"><div class="num">{{ $stats['stalls'] }}</div><div class="lbl">Registered stalls</div></div>
    <div class="card stat"><div class="num">{{ $stats['commodities'] }}</div><div class="lbl">Monitored commodities</div></div>
    <div class="card stat"><div class="num">{{ $stats['postedToday'] }}</div><div class="lbl">Prices posted today</div></div>
    <div class="card stat"><div class="num">{{ $stats['resolved'] }}</div><div class="lbl">Complaints resolved</div></div>
</div>


<h2>What can I do here?</h2>
<div class="grid cols-4 mb who-cards">
    <div class="card"><h3>Shoppers</h3><p>Check today's prices, compare stalls and stores, and see if a price is going up. Report a stall that charged more than its posted price.</p><a href="{{ route('analysis.compare') }}">Compare prices →</a></div>
    <div class="card"><h3>Vendors</h3><p>Post your daily prices in a few clicks and see how your prices compare with the rest of the market.</p><a href="{{ auth()->check() ? route('posting.index') : route('login') }}">Post prices →</a></div>
    <div class="card"><h3>Market inspectors</h3><p>Verify posted prices on your rounds and check the stalls the system has flagged for a closer look.</p><a href="{{ auth()->check() ? route('dashboard') : route('login') }}">Start rounds →</a></div>
    <div class="card"><h3>Market office</h3><p>See price trends and alerts, review complaints with photo evidence, and download reports for decisions.</p><a href="{{ auth()->check() ? route('dashboard') : route('login') }}">Open dashboard →</a></div>
</div>

<div class="grid split">
    <div class="card flush">
        <div style="padding:16px 18px 0"><h2>Latest posted prices</h2></div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Commodity</th><th>Stall</th><th class="num">Price</th><th>Posted</th></tr></thead>
                <tbody>
                @forelse ($latest as $p)
                    <tr>
                        <td>{{ $p->commodity->name }}</td>
                        <td><a href="{{ route('stalls.show', $p->stall) }}">{{ $p->stall->stall_number }}</a> · {{ $p->stall->name }}</td>
                        <td class="num money">₱{{ number_format($p->price, 2) }} <span class="muted small">/ {{ $p->commodity->unit }}</span></td>
                        <td class="nowrap">{{ \Illuminate\Support\Carbon::parse($p->price_date)->format('M j') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="empty">No prices have been posted yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div style="padding:12px 18px"><a href="{{ route('prices.index') }}">See the full price board →</a></div>
    </div>

    <div class="card">
        <h2>How it works</h2>
        <ol class="steps">
            <li><strong>Vendors post prices.</strong> Each stall updates its prices every day. Inspectors verify them during rounds.</li>
            <li><strong>Shoppers compare.</strong> Anyone can check the price board, price trends, and prices in other stores before buying.</li>
            <li><strong>Charged more than the posted price? Report it.</strong> Attach a photo of the receipt or price tag.</li>
            <li><strong>The office verifies.</strong> The administrator compares your report with the posted price and follows it until it is resolved.</li>
            <li><strong>The office decides.</strong> Price alerts and reports show where prices are rising and which stalls to check.</li>
        </ol>
        <a class="btn ghost block" href="{{ route('track') }}">Track a complaint</a>
    </div>
</div>
@endsection
