@extends('layouts.app')
@section('title', 'Price Alerts')

@section('content')
<div class="page-head">
    <div>
        <h1>Price Alerts</h1>
        <p>Prices that need a closer look. These flags are only visible to the market office and inspectors.</p>
    </div>
    @if (auth()->user()->isAdmin())
        <a class="btn ghost" href="{{ route('admin.settings.edit') }}">Change thresholds</a>
    @endif
</div>

<div class="card mb">
    <h2>Unusual price increases</h2>
    <p class="muted small">Commodities whose latest market average is more than <strong>{{ $alertThreshold + 0 }}%</strong> above their {{ $smaDays }}-day moving average.</p>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Commodity</th><th>Date</th><th class="num">{{ $smaDays }}-day average</th><th class="num">Latest average</th><th class="num">Increase</th><th></th></tr></thead>
            <tbody>
            @forelse ($alerts as $a)
                <tr>
                    <td><strong>{{ $a->commodity->name }}</strong> <span class="muted small">/ {{ $a->commodity->unit }}</span></td>
                    <td class="nowrap">{{ \Illuminate\Support\Carbon::parse($a->date)->format('M j, Y') }}</td>
                    <td class="num">₱{{ number_format($a->sma, 2) }}</td>
                    <td class="num">₱{{ number_format($a->average, 2) }}</td>
                    <td class="num"><span class="badge s-confirmed">▲ {{ $a->change }}%</span></td>
                    <td class="right"><a class="btn small ghost" href="{{ route('analysis.trends', ['commodity' => $a->commodity->id]) }}">See trend</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty">No unusual price increases right now.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card flush">
    <div style="padding:16px 18px 0">
        <h2>Potential overpricing</h2>
        <p class="muted small">Current posted prices more than <strong>{{ $deviationThreshold + 0 }}%</strong> above their reference price (the DTI suggested retail price, or the market median when there is none). Check these during inspection; they are not violations.</p>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Stall</th><th>Commodity</th><th class="num">Posted price</th><th class="num">Reference price</th><th class="num">Deviation</th><th></th></tr></thead>
            <tbody>
            @forelse ($flags as $f)
                <tr>
                    <td><strong>{{ $f->price->stall->stall_number }}</strong> · {{ $f->price->stall->name }}</td>
                    <td>{{ $f->price->commodity->name }}</td>
                    <td class="num">₱{{ number_format($f->price->price, 2) }}</td>
                    <td class="num">₱{{ number_format($f->reference, 2) }} <span class="muted small">{{ $f->basis }}</span></td>
                    <td class="num"><span class="badge s-pending">+{{ $f->deviation }}%</span></td>
                    <td class="right"><a class="btn small ghost" href="{{ route('analysis.compare', ['commodity' => $f->price->commodity_id]) }}">Compare</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty">No posted price is above the threshold.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
