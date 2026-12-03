@extends('layouts.app')
@section('title', 'Compare Prices')

@section('content')
<div class="page-head">
    <div>
        <h1>Compare Prices</h1>
        <p>Compare one commodity across stalls, other stores and markets, and earlier periods.</p>
    </div>
</div>

@include('analysis._tabs')
@include('analysis._filters')

@if ($commodity)
    @php $bar = fn ($v) => max(3, round((float) $v / $max * 100, 1)); @endphp

    @if ($periods)
        <div class="grid cols-3 mb">
            <div class="card stat"><div class="num">{{ $periods['now'] !== null ? '₱' . number_format($periods['now'], 2) : '-' }}</div><div class="lbl">Average in this period<br><span class="muted">{{ \Illuminate\Support\Carbon::parse($from)->format('M j') }} to {{ \Illuminate\Support\Carbon::parse($to)->format('M j') }}</span></div></div>
            <div class="card stat"><div class="num">{{ $periods['before'] !== null ? '₱' . number_format($periods['before'], 2) : '-' }}</div><div class="lbl">Average in the period before<br><span class="muted">{{ \Illuminate\Support\Carbon::parse($periods['pFrom'])->format('M j') }} to {{ \Illuminate\Support\Carbon::parse($periods['pTo'])->format('M j') }}</span></div></div>
            <div class="card stat {{ ($periods['change'] ?? 0) > 0 ? 'warn' : '' }}"><div class="num">@if ($periods['change'] === null) - @else {{ $periods['change'] > 0 ? '▲' : ($periods['change'] < 0 ? '▼' : '') }} {{ abs($periods['change']) }}% @endif</div><div class="lbl">Change between the two periods</div></div>
        </div>
    @endif

    <div class="card mb">
        <h2>Latest price per {{ $commodity->unit }}</h2>
        @if ($reference)
            <p class="muted small">Reference price: <strong>₱{{ number_format($reference['price'], 2) }}</strong> ({{ $reference['label'] }}). The dashed line marks it.</p>
        @endif

        <h3 class="mt">Stalls in this market</h3>
        <div class="bars" style="--ref: {{ $reference ? $bar($reference['price']) : 0 }}%">
            @forelse ($stalls as $s)
                <div class="bar-row">
                    <a class="bar-name" href="{{ route('stalls.show', $s->id) }}">{{ $s->label }}</a>
                    <div class="bar-track">@if ($reference)<span class="ref-line"></span>@endif<span class="bar-fill {{ (float) $s->latest === (float) $lowest ? 'best' : '' }}" style="width: {{ $bar($s->latest) }}%"></span></div>
                    <div class="bar-val">₱{{ number_format($s->latest, 2) }} @if ((float) $s->latest === (float) $lowest)<span class="badge ok">Lowest</span>@endif</div>
                </div>
            @empty
                <p class="empty">No stall posted this commodity in the period.</p>
            @endforelse
        </div>

        <h3 class="mt">Other stores, markets and official reports</h3>
        <div class="bars" style="--ref: {{ $reference ? $bar($reference['price']) : 0 }}%">
            @forelse ($sources as $r)
                <div class="bar-row">
                    <div class="bar-name">{{ $r->source_name }}<br><span class="muted small">{{ $r->sourceLabel() }} · {{ \Illuminate\Support\Carbon::parse($r->price_date)->format('M j') }}</span></div>
                    <div class="bar-track">@if ($reference)<span class="ref-line"></span>@endif<span class="bar-fill other {{ $r->source_type === 'dti_srp' ? 'srp' : '' }}" style="width: {{ $bar($r->price) }}%"></span></div>
                    <div class="bar-val">₱{{ number_format($r->price, 2) }}</div>
                </div>
            @empty
                <p class="empty">No prices from other sources in this period.</p>
            @endforelse
        </div>
    </div>
@else
    <p class="empty">No commodities yet.</p>
@endif
@endsection
