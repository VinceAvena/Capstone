<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;

/**
 * CONTROLLER: thresholds used by the price deviation algorithm and the
 * moving average alerts. The market administrator sets them here.
 */
class SettingController extends Controller
{
    public function edit()
    {
        return view('admin.settings.edit', [
            'values' => collect(Setting::DEFAULTS)->map(fn ($v, $k) => Setting::get($k)),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'deviation_threshold' => ['required', 'numeric', 'min:1', 'max:100'],
            'alert_threshold' => ['required', 'numeric', 'min:1', 'max:100'],
            'sma_days' => ['required', 'integer', 'min:3', 'max:30'],
        ]);

        foreach ($data as $key => $value) {
            Setting::put($key, $value);
        }

        return redirect()->route('admin.settings.edit')->with('success', 'Settings saved.');
    }
}
