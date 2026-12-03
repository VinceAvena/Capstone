@props(['daily' => [], 'srp' => null, 'unit' => 'kg'])
@php
    // Draws the price trend as an inline SVG (no chart library needed).
    $W = 760; $H = 280; $L = 58; $R = 16; $T = 16; $B = 36;
    $dates = array_keys($daily);
    $n = count($dates);
    $vals = [];
    foreach ($daily as $d) { $vals[] = $d['min']; $vals[] = $d['max']; $vals[] = $d['sma']; }
    if ($srp) { $vals[] = $srp; }
    $lo = $vals ? min($vals) : 0; $hi = $vals ? max($vals) : 1;
    $pad = max(($hi - $lo) * 0.12, 1); $lo = max(0, $lo - $pad); $hi = $hi + $pad;
    $x = fn ($i) => $L + ($n > 1 ? $i / ($n - 1) : 0.5) * ($W - $L - $R);
    $y = fn ($v) => $T + (1 - ($v - $lo) / max($hi - $lo, 0.01)) * ($H - $T - $B);
    $line = function ($key) use ($daily, $x, $y) {
        $pts = []; $i = 0;
        foreach ($daily as $d) { $pts[] = round($x($i), 1) . ',' . round($y($d[$key]), 1); $i++; }
        return implode(' ', $pts);
    };
    $band = '';
    if ($n) {
        $up = []; $down = []; $i = 0;
        foreach ($daily as $d) { $up[] = round($x($i), 1) . ',' . round($y($d['max']), 1); $down[] = round($x($i), 1) . ',' . round($y($d['min']), 1); $i++; }
        $band = implode(' ', $up) . ' ' . implode(' ', array_reverse($down));
    }
    $ticks = [];
    for ($k = 0; $k <= 4; $k++) { $ticks[] = $lo + ($hi - $lo) * $k / 4; }
    $every = max(1, (int) ceil($n / 8));
@endphp

@if ($n < 2)
    <p class="empty">Not enough posted prices in this period to draw a trend.</p>
@else
<figure class="chart">
    <svg viewBox="0 0 {{ $W }} {{ $H }}" role="img" aria-label="Price trend chart">
        @foreach ($ticks as $t)
            <line x1="{{ $L }}" x2="{{ $W - $R }}" y1="{{ round($y($t), 1) }}" y2="{{ round($y($t), 1) }}" class="grid"/>
            <text x="{{ $L - 8 }}" y="{{ round($y($t), 1) + 4 }}" text-anchor="end" class="axis">₱{{ number_format($t, 0) }}</text>
        @endforeach
        @foreach ($dates as $i => $d)
            @if (($i % $every === 0 && $n - 1 - $i >= $every / 2) || $i === $n - 1)
                <text x="{{ round($x($i), 1) }}" y="{{ $H - 12 }}" text-anchor="middle" class="axis">{{ \Illuminate\Support\Carbon::parse($d)->format('M j') }}</text>
            @endif
        @endforeach
        <polygon points="{{ $band }}" class="band"/>
        @if ($srp)
            <line x1="{{ $L }}" x2="{{ $W - $R }}" y1="{{ round($y($srp), 1) }}" y2="{{ round($y($srp), 1) }}" class="srp"/>
            <text x="{{ $W - $R - 4 }}" y="{{ round($y($srp), 1) - 6 }}" text-anchor="end" class="srp-label">DTI SRP ₱{{ number_format($srp, 2) }}</text>
        @endif
        <polyline points="{{ $line('sma') }}" class="sma"/>
        <polyline points="{{ $line('avg') }}" class="avg"/>
        @php $i = 0; @endphp
        @foreach ($daily as $d => $row)
            <circle cx="{{ round($x($i), 1) }}" cy="{{ round($y($row['avg']), 1) }}" r="3.5" class="dot"><title>{{ \Illuminate\Support\Carbon::parse($d)->format('M j') }}: ₱{{ number_format($row['avg'], 2) }} average</title></circle>
            @php $i++; @endphp
        @endforeach
    </svg>
    <figcaption class="legend">
        <span><i class="k avg"></i>Market average</span>
        <span><i class="k sma"></i>Moving average</span>
        <span><i class="k band"></i>Lowest to highest stall price</span>
        @if ($srp)<span><i class="k srp"></i>DTI suggested retail price</span>@endif
        <span class="muted">Prices per {{ $unit }}</span>
    </figcaption>
</figure>
@endif
