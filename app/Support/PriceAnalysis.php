<?php

namespace App\Support;

use App\Models\Commodity;
use App\Models\Price;
use App\Models\ReferencePrice;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * SUPPORT CLASS: the decision support logic of TindaPresyo.
 *
 * 1. PRICE DEVIATION ALGORITHM (detects potential overpricing)
 *      Deviation (%) = (Price - Reference Price) / Reference Price x 100
 *    The reference price is the latest DTI suggested retail price (SRP) of the
 *    commodity. When there is no SRP, it is the MEDIAN of the prices posted by
 *    all stalls for that commodity on the same day. A price is marked
 *    "potential overpricing" when its deviation is above the threshold set by
 *    the market administrator. It is only a flag for review, never a finding.
 *
 * 2. SIMPLE MOVING AVERAGE (price trends and alerts)
 *    The daily market average of each commodity is compared with the average
 *    of the previous N days (default 7). An alert is raised when today's
 *    average is above the moving average by more than the alert threshold.
 */
class PriceAnalysis
{
    // ---- Basic maths -------------------------------------------------------

    public static function median(array $values): ?float
    {
        $values = array_values(array_map('floatval', $values));
        $n = count($values);
        if ($n === 0) {
            return null;
        }
        sort($values);
        $mid = intdiv($n, 2);

        return $n % 2 ? $values[$mid] : ($values[$mid - 1] + $values[$mid]) / 2;
    }

    public static function deviation(float $price, float $reference): ?float
    {
        return $reference > 0 ? round(($price - $reference) / $reference * 100, 1) : null;
    }

    // ---- Reference price ---------------------------------------------------

    /**
     * Reference price of a commodity on a date.
     * Returns ['price' => float, 'basis' => 'srp'|'median', 'label' => string] or null.
     */
    public static function referenceFor(int $commodityId, string $date): ?array
    {
        $srp = ReferencePrice::where('commodity_id', $commodityId)
            ->where('source_type', 'dti_srp')
            ->where('price_date', '<=', $date)
            ->orderByDesc('price_date')
            ->first();

        if ($srp) {
            return ['price' => (float) $srp->price, 'basis' => 'srp', 'label' => 'DTI SRP'];
        }

        $prices = Price::query()
            ->join('stalls', 'stalls.id', '=', 'prices.stall_id')
            ->where('stalls.status', 'active')
            ->where('prices.commodity_id', $commodityId)
            ->where('prices.price_date', $date)
            ->pluck('prices.price')
            ->all();

        if (count($prices) < 2) {
            return null; // not enough stalls to compare with
        }

        return ['price' => self::median($prices), 'basis' => 'median', 'label' => 'Market median'];
    }

    /**
     * Current posted prices that are above their reference price by more than
     * the threshold. These are shown only to the administrator and inspectors.
     */
    public static function potentialOverpricing(): Collection
    {
        $threshold = Setting::get('deviation_threshold');
        $refs = [];

        return Price::current()
            ->with(['stall', 'commodity'])
            ->join('stalls', 'stalls.id', '=', 'prices.stall_id')
            ->where('stalls.status', 'active')
            ->get()
            ->map(function (Price $p) use (&$refs) {
                $key = $p->commodity_id . '|' . $p->price_date;
                $refs[$key] ??= self::referenceFor($p->commodity_id, $p->price_date);
                $ref = $refs[$key];
                if (! $ref) {
                    return null;
                }

                return (object) [
                    'price' => $p,
                    'reference' => $ref['price'],
                    'basis' => $ref['label'],
                    'deviation' => self::deviation((float) $p->price, $ref['price']),
                ];
            })
            ->filter(fn ($row) => $row && $row->deviation > $threshold)
            ->sortByDesc('deviation')
            ->values();
    }

    // ---- Trends ------------------------------------------------------------

    /**
     * Daily market figures of one commodity:
     * [ 'Y-m-d' => ['avg' => , 'min' => , 'max' => , 'stalls' => ] ]
     */
    public static function daily(int $commodityId, string $from, string $to, ?int $stallId = null): array
    {
        $rows = Price::query()
            ->join('stalls', 'stalls.id', '=', 'prices.stall_id')
            ->where('stalls.status', 'active')
            ->where('prices.commodity_id', $commodityId)
            ->whereBetween('prices.price_date', [$from, $to])
            ->when($stallId, fn ($q) => $q->where('prices.stall_id', $stallId))
            ->selectRaw('prices.price_date as d, AVG(prices.price) as avg, MIN(prices.price) as min, MAX(prices.price) as max, COUNT(*) as stalls')
            ->groupBy('prices.price_date')
            ->orderBy('prices.price_date')
            ->get();

        $out = [];
        foreach ($rows as $r) {
            $out[$r->d] = ['avg' => (float) $r->avg, 'min' => (float) $r->min, 'max' => (float) $r->max, 'stalls' => (int) $r->stalls];
        }

        return $out;
    }

    /** Adds 'sma' (moving average of the previous N days, including the day) to each day. */
    public static function withMovingAverage(array $daily, ?int $days = null): array
    {
        $days = $days ?? (int) Setting::get('sma_days');
        $window = [];
        foreach ($daily as $date => $row) {
            $window[] = $row['avg'];
            if (count($window) > $days) {
                array_shift($window);
            }
            $daily[$date]['sma'] = array_sum($window) / count($window);
        }

        return $daily;
    }

    /**
     * Price alerts: commodities whose latest market average is above the
     * moving average of the previous days by more than the alert threshold.
     */
    public static function alerts(): Collection
    {
        $threshold = Setting::get('alert_threshold');
        $days = (int) Setting::get('sma_days');
        $to = now()->toDateString();
        $from = now()->subDays($days + 7)->toDateString();

        return Commodity::active()->orderBy('name')->get()
            ->map(function (Commodity $c) use ($from, $to, $days) {
                $daily = self::daily($c->id, $from, $to);
                if (count($daily) < 3) {
                    return null;
                }
                $latestDate = array_key_last($daily);
                $latest = array_pop($daily);
                $previous = array_slice(array_column($daily, 'avg'), -$days);
                $sma = array_sum($previous) / count($previous);

                return (object) [
                    'commodity' => $c,
                    'date' => $latestDate,
                    'average' => $latest['avg'],
                    'sma' => $sma,
                    'change' => self::deviation($latest['avg'], $sma),
                ];
            })
            ->filter(fn ($a) => $a && $a->change > $threshold)
            ->sortByDesc('change')
            ->values();
    }

    // ---- Comparison --------------------------------------------------------

    /** Average market price of a commodity in a period (null when no prices). */
    public static function periodAverage(int $commodityId, string $from, string $to): ?float
    {
        $avg = Price::query()
            ->join('stalls', 'stalls.id', '=', 'prices.stall_id')
            ->where('stalls.status', 'active')
            ->where('prices.commodity_id', $commodityId)
            ->whereBetween('prices.price_date', [$from, $to])
            ->avg('prices.price');

        return $avg !== null ? (float) $avg : null;
    }

    /** The period of the same length just before [from, to]. */
    public static function previousPeriod(string $from, string $to): array
    {
        $f = Carbon::parse($from);
        $t = Carbon::parse($to);
        $length = (int) round(abs($f->diffInDays($t))) + 1;

        return [$f->copy()->subDays($length)->toDateString(), $f->copy()->subDay()->toDateString()];
    }
}
