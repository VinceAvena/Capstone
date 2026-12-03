{{-- Commodity + period picker shared by Price Trends and Compare Prices --}}
<form method="GET" class="filters" id="period-form">
    <div class="field">
        <label for="commodity">Commodity</label>
        <select id="commodity" name="commodity" onchange="this.form.submit()">
            @foreach ($commodities as $c)
                <option value="{{ $c->id }}" @selected($commodity && $commodity->id === $c->id)>{{ $c->name }} (per {{ $c->unit }})</option>
            @endforeach
        </select>
    </div>
    <div class="field">
        <label for="days">Period</label>
        <select id="days" name="days" data-custom-toggle>
            <option value="7" @selected($days == '7')>Last 7 days</option>
            <option value="30" @selected($days == '30')>Last 30 days</option>
            <option value="90" @selected($days == '90')>Last 90 days</option>
            <option value="custom" @selected($days === 'custom')>Choose dates…</option>
        </select>
    </div>
    <div class="field custom-dates" @if ($days !== 'custom') hidden @endif>
        <label for="from">From</label>
        <input type="date" id="from" name="from" value="{{ $from }}" max="{{ now()->toDateString() }}">
    </div>
    <div class="field custom-dates" @if ($days !== 'custom') hidden @endif>
        <label for="to">To</label>
        <input type="date" id="to" name="to" value="{{ $to }}" max="{{ now()->toDateString() }}">
    </div>
    <div class="actions"><button type="submit" class="btn primary">Show</button></div>
</form>
