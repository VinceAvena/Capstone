@extends('layouts.app')
@section('title', 'Price Trends')

@section('content')
<div class="page-head">
    <div>
        <h1>Price Trends</h1>
        <p>See how the price of a commodity has moved in this market, day by day.</p>
    </div>
</div>

@include('analysis._tabs')
@include('analysis._filters')

@if ($commodity)
    @if ($summary)
        @php
            $dir = $summary['vs_sma'] > 0 ? 'higher' : 'lower';
            $big = abs($summary['vs_sma']) > $alertThreshold;
        @endphp
        <div class="alert {{ $big && $summary['vs_sma'] > 0 ? 'warn' : 'info' }} plain-talk">
            <strong>{{ $commodity->name }}</strong> averages <strong>₱{{ number_format($summary['latest'], 2) }}</strong> per {{ $commodity->unit }} on the latest day.
            @if (abs($summary['vs_sma']) < 0.5)
                That is about the same as its average over the previous {{ $smaDays }} days.
            @else
                That is <strong>{{ abs($summary['vs_sma']) }}% {{ $dir }}</strong> than its average over the previous {{ $smaDays }} days (₱{{ number_format($summary['sma'], 2) }}).
            @endif
            @if ($big && $summary['vs_sma'] > 0) This is an unusual increase. @endif
        </div>

        <div class="grid cols-4 mb">
            <div class="card stat"><div class="num">₱{{ number_format($summary['latest'], 2) }}</div><div class="lbl">Latest market average</div></div>
            <div class="card stat"><div class="num">₱{{ number_format($summary['sma'], 2) }}</div><div class="lbl">Moving average (previous {{ $smaDays }} days)</div></div>
            <div class="card stat {{ $summary['vs_start'] > 0 ? 'warn' : '' }}"><div class="num">{{ $summary['vs_start'] > 0 ? '▲' : ($summary['vs_start'] < 0 ? '▼' : '') }} {{ abs($summary['vs_start']) }}%</div><div class="lbl">Change since start of period</div></div>
            <div class="card stat"><div class="num">₱{{ number_format($summary['low'], 0) }}–{{ number_format($summary['high'], 0) }}</div><div class="lbl">Lowest to highest stall price</div></div>
        </div>
    @endif

    <div class="card mb">
        <h2>{{ $commodity->name }}, {{ \Illuminate\Support\Carbon::parse($from)->format('M j') }} to {{ \Illuminate\Support\Carbon::parse($to)->format('M j, Y') }}</h2>
        <x-trend-chart :daily="$daily" :srp="$srp" :unit="$commodity->unit" />
    </div>

    <details class="card flush">
        <summary style="padding:14px 18px;cursor:pointer"><strong>Show the numbers</strong> <span class="muted small">(daily average, lowest, highest)</span></summary>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Date</th><th class="num">Stalls</th><th class="num">Lowest</th><th class="num">Average</th><th class="num">Highest</th><th class="num">{{ $smaDays }}-day average</th></tr></thead>
                <tbody>
                @forelse (array_reverse($daily, true) as $d => $row)
                    <tr>
                        <td class="nowrap">{{ \Illuminate\Support\Carbon::parse($d)->format('D, M j, Y') }}</td>
                        <td class="num">{{ $row['stalls'] }}</td>
                        <td class="num">₱{{ number_format($row['min'], 2) }}</td>
                        <td class="num"><strong>₱{{ number_format($row['avg'], 2) }}</strong></td>
                        <td class="num">₱{{ number_format($row['max'], 2) }}</td>
                        <td class="num">₱{{ number_format($row['sma'], 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty">No posted prices in this period.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </details>
@else
    <p class="empty">No commodities yet.</p>
@endif
@endsection
