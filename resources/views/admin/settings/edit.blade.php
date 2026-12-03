@extends('layouts.app')
@section('title', 'Settings')

@section('content')
<div class="page-head">
    <div>
        <h1>Settings</h1>
        <p>Set how sensitive the price alerts and overpricing checks are.</p>
    </div>
</div>

<form method="POST" action="{{ route('admin.settings.update') }}" class="card form-card" style="max-width:640px">
    @csrf @method('PUT')

    <div class="field">
        <label for="deviation_threshold">Potential overpricing threshold (%)</label>
        <input type="number" id="deviation_threshold" name="deviation_threshold" step="0.5" min="1" max="100" value="{{ old('deviation_threshold', $values['deviation_threshold'] + 0) }}" required>
        <p class="hint">A posted price is flagged when it is more than this percent above its reference price.<br>
        <em>Deviation (%) = (Posted Price − Reference Price) ÷ Reference Price × 100</em></p>
    </div>

    <div class="field">
        <label for="alert_threshold">Unusual increase threshold (%)</label>
        <input type="number" id="alert_threshold" name="alert_threshold" step="0.5" min="1" max="100" value="{{ old('alert_threshold', $values['alert_threshold'] + 0) }}" required>
        <p class="hint">An alert is raised when the latest market average is more than this percent above its moving average.</p>
    </div>

    <div class="field">
        <label for="sma_days">Days in the moving average</label>
        <input type="number" id="sma_days" name="sma_days" min="3" max="30" value="{{ old('sma_days', (int) $values['sma_days']) }}" required>
        <p class="hint">Default is 7 days.</p>
    </div>

    <button type="submit" class="btn primary">Save settings</button>
</form>
@endsection
