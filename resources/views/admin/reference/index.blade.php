@extends('layouts.app')
@section('title', 'Reference Prices')

@section('content')
<div class="page-head">
    <div>
        <h1>Reference Prices</h1>
        <p>Prices from outside the market's stalls, used for comparison. The DTI suggested retail price is also the basis for detecting potential overpricing.</p>
    </div>
</div>

<div class="grid split">
    <div>
        <form method="GET" class="filters">
            <div class="field">
                <label for="f-source">Source</label>
                <select id="f-source" name="source" onchange="this.form.submit()">
                    <option value="">All sources</option>
                    @foreach ($sources as $key => $label)
                        <option value="{{ $key }}" @selected(($filters['source'] ?? '') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="f-commodity">Commodity</label>
                <select id="f-commodity" name="commodity" onchange="this.form.submit()">
                    <option value="">All commodities</option>
                    @foreach ($commodities as $c)
                        <option value="{{ $c->id }}" @selected(($filters['commodity'] ?? '') == $c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
        </form>
        <div class="card flush">
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Date</th><th>Commodity</th><th>Source</th><th class="num">Price</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($prices as $r)
                        <tr>
                            <td class="nowrap">{{ \Illuminate\Support\Carbon::parse($r->price_date)->format('M j, Y') }}</td>
                            <td>{{ $r->commodity->name }}</td>
                            <td>{{ $r->source_name }}<br><span class="muted small">{{ $r->sourceLabel() }}</span></td>
                            <td class="num">₱{{ number_format($r->price, 2) }}</td>
                            <td class="right">
                                <form method="POST" action="{{ route('admin.reference.destroy', $r) }}" class="inline" data-confirm="Remove this price?">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn small ghost">Remove</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="empty">No reference prices yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            {{ $prices->links() }}
        </div>
    </div>

    <form method="POST" action="{{ route('admin.reference.store') }}" class="card form-card">
        @csrf
        <h2>Add a price</h2>
        <div class="field">
            <label for="source_type">Where is this price from?</label>
            <select id="source_type" name="source_type" required>
                @foreach ($sources as $key => $label)
                    <option value="{{ $key }}" @selected(old('source_type') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="source_name">Name of the source</label>
            <input type="text" id="source_name" name="source_name" value="{{ old('source_name') }}" required placeholder="e.g. DTI price bulletin">
        </div>
        <div class="field">
            <label for="commodity_id">Commodity</label>
            <select id="commodity_id" name="commodity_id" required>
                @foreach ($commodities as $c)
                    <option value="{{ $c->id }}" @selected(old('commodity_id') == $c->id)>{{ $c->name }} (per {{ $c->unit }})</option>
                @endforeach
            </select>
        </div>
        <div class="row">
            <div class="field">
                <label for="price">Price (₱)</label>
                <input type="number" id="price" name="price" step="0.01" min="0.01" value="{{ old('price') }}" required>
            </div>
            <div class="field">
                <label for="price_date">Date</label>
                <input type="date" id="price_date" name="price_date" value="{{ old('price_date', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required>
            </div>
        </div>
        <div class="field">
            <label for="notes">Notes <span class="muted">(optional)</span></label>
            <input type="text" id="notes" name="notes" value="{{ old('notes') }}">
        </div>
        <button type="submit" class="btn primary block">Save price</button>
    </form>
</div>
@endsection
