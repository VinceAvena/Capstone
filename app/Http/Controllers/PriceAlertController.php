<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Support\PriceAnalysis;

/**
 * CONTROLLER: PRICE ALERTS for the market administrator and inspectors.
 *  - Unusual price increases (moving average method)
 *  - Potential overpricing (price deviation method)
 * Nothing here is shown to the public: a flag is only a reason to check.
 */
class PriceAlertController extends Controller
{
    public function index()
    {
        return view('admin.alerts.index', [
            'alerts' => PriceAnalysis::alerts(),
            'flags' => PriceAnalysis::potentialOverpricing(),
            'deviationThreshold' => Setting::get('deviation_threshold'),
            'alertThreshold' => Setting::get('alert_threshold'),
            'smaDays' => (int) Setting::get('sma_days'),
        ]);
    }
}
