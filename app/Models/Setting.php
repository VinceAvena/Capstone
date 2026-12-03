<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/**
 * MODEL: a setting the market administrator can change from the Settings page.
 * Setting::get('deviation_threshold') falls back to the default below.
 */
class Setting extends Model
{
    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['key', 'value'];

    public const DEFAULTS = [
        // A posted price is marked "potential overpricing" when it is more than
        // this percent above its reference price.
        'deviation_threshold' => 10,
        // A price alert is raised when today's market average is more than this
        // percent above its moving average.
        'alert_threshold' => 10,
        // Number of days in the simple moving average.
        'sma_days' => 7,
    ];

    private static array $cache = [];

    public static function get(string $key): float
    {
        if (! array_key_exists($key, self::$cache)) {
            $value = Schema::hasTable('settings') ? static::query()->find($key)?->value : null;
            self::$cache[$key] = (float) ($value ?? self::DEFAULTS[$key] ?? 0);
        }

        return self::$cache[$key];
    }

    public static function put(string $key, $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => (string) $value]);
        self::$cache[$key] = (float) $value;
    }
}
