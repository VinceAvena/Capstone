<?php

namespace App\Http\Controllers;

use App\Models\Commodity;
use App\Models\Price;
use App\Models\ReferencePrice;
use App\Models\Setting;
use App\Support\PriceAnalysis;
use Illuminate\Http\Request;

/**
 * CONTROLLER: PRICE TREND ANALYSIS and COMMODITY COMPARISON.
 * Both pages are public so shoppers, vendors, inspectors and the
 * administrator see the same figures.
 */
class PriceAnalysisController extends Controller
{
    /** How the price of one commodity moved over a period, with its moving average. */
    public function trends(Request $request)
    {
        $commodities = Commodity::active()->orderBy('name')->get();
        $commodity = $commodities->firstWhere('id', (int) $request->query('commodity')) ?? $commodities->first();
        [$from, $to] = $this->period($request, 30);

        $daily = $commodity ? PriceAnalysis::withMovingAverage(PriceAnalysis::daily($commodity->id, $from, $to)) : [];
        $reference = $commodity ? PriceAnalysis::referenceFor($commodity->id, $to) : null;

        $summary = null;
        if (count($daily) >= 2) {
            $first = reset($daily);
            $last = end($daily);
            // Same rule as the price alerts: compare the latest day with the
            // moving average of the days BEFORE it.
            $before = array_slice(array_column($daily, 'avg'), 0, -1);
            $before = array_slice($before, -(int) Setting::get('sma_days'));
            $sma = array_sum($before) / count($before);
            $summary = [
                'latest' => $last['avg'],
                'sma' => $sma,
                'vs_sma' => PriceAnalysis::deviation($last['avg'], $sma),
                'vs_start' => PriceAnalysis::deviation($last['avg'], $first['avg']),
                'low' => min(array_column($daily, 'min')),
                'high' => max(array_column($daily, 'max')),
            ];
        }

        return view('analysis.trends', [
            'commodities' => $commodities,
            'commodity' => $commodity,
            'from' => $from,
            'to' => $to,
            'days' => $request->query('days', '30'),
            'daily' => $daily,
            'srp' => $reference && $reference['basis'] === 'srp' ? $reference['price'] : null,
            'summary' => $summary,
            'smaDays' => (int) Setting::get('sma_days'),
            'alertThreshold' => Setting::get('alert_threshold'),
        ]);
    }

    /** One commodity across stalls, other stores and markets, and reporting periods. */
    public function compare(Request $request)
    {
        $commodities = Commodity::active()->orderBy('name')->get();
        $commodity = $commodities->firstWhere('id', (int) $request->query('commodity')) ?? $commodities->first();
        [$from, $to] = $this->period($request, 7);

        $stalls = collect();
        $sources = collect();
        $periods = null;
        $reference = null;

        if ($commodity) {
            $reference = PriceAnalysis::referenceFor($commodity->id, $to);

            // 1. Stalls of this market
            $stalls = Price::query()
                ->join('stalls', 'stalls.id', '=', 'prices.stall_id')
                ->where('stalls.status', 'active')
                ->where('prices.commodity_id', $commodity->id)
                ->whereBetween('prices.price_date', [$from, $to])
                ->selectRaw('stalls.id, stalls.stall_number, stalls.name, AVG(prices.price) as avg_price, MAX(prices.price_date) as last_date')
                ->groupBy('stalls.id', 'stalls.stall_number', 'stalls.name')
                ->get()
                ->map(function ($s) use ($commodity) {
                    $s->latest = (float) Price::where('stall_id', $s->id)->where('commodity_id', $commodity->id)
                        ->where('price_date', $s->last_date)->value('price');
                    $s->kind = 'stall';
                    $s->label = $s->stall_number . ' · ' . $s->name;

                    return $s;
                })
                ->sortBy('latest')->values();

            // 2. Other stores, markets and official reports (latest entry of each source in the period)
            // (the DTI SRP stays in force until a new one is encoded, so its latest entry is always shown)
            $sources = ReferencePrice::where('commodity_id', $commodity->id)
                ->where(fn ($q) => $q->whereBetween('price_date', [$from, $to])
                    ->orWhere(fn ($q2) => $q2->where('source_type', 'dti_srp')->where('price_date', '<=', $to)))
                ->orderByDesc('price_date')
                ->get()
                ->unique(fn ($r) => $r->source_type . '|' . $r->source_name)
                ->sortBy('price')->values();

            // 3. This period vs the period before it
            [$pFrom, $pTo] = PriceAnalysis::previousPeriod($from, $to);
            $now = PriceAnalysis::periodAverage($commodity->id, $from, $to);
            $before = PriceAnalysis::periodAverage($commodity->id, $pFrom, $pTo);
            $periods = [
                'now' => $now, 'before' => $before, 'pFrom' => $pFrom, 'pTo' => $pTo,
                'change' => ($now !== null && $before) ? PriceAnalysis::deviation($now, $before) : null,
            ];
        }

        // Scale for the bar chart
        $all = $stalls->pluck('latest')->merge($sources->pluck('price'))->map(fn ($v) => (float) $v);
        $max = max($all->max() ?? 0, $reference['price'] ?? 0);

        return view('analysis.compare', [
            'commodities' => $commodities,
            'commodity' => $commodity,
            'from' => $from,
            'to' => $to,
            'days' => $request->query('days', '7'),
            'stalls' => $stalls,
            'sources' => $sources,
            'periods' => $periods,
            'reference' => $reference,
            'max' => $max ?: 1,
            'lowest' => $stalls->min('latest'),
        ]);
    }

    /** Reads ?days=7|30|90 or a custom ?from=&to= range. */
    private function period(Request $request, int $defaultDays): array
    {
        $valid = fn ($d) => is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d);

        if ($request->query('days') === 'custom' && $valid($request->query('from')) && $valid($request->query('to'))) {
            $from = $request->query('from');
            $to = $request->query('to');

            return $from <= $to ? [$from, $to] : [$to, $from];
        }

        $days = in_array((int) $request->query('days'), [7, 30, 90], true) ? (int) $request->query('days') : $defaultDays;

        return [now()->subDays($days - 1)->toDateString(), now()->toDateString()];
    }
}
