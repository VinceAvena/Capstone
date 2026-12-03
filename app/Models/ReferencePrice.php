<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * MODEL: a price from a source outside the market's stalls (DTI suggested
 * retail price, government price report, grocery store, retailer, or another
 * market). Used only for comparison and for the price deviation algorithm.
 */
class ReferencePrice extends Model
{
    public const SOURCES = [
        'dti_srp' => 'DTI Suggested Retail Price',
        'government' => 'Government Price Monitoring Report',
        'market' => 'Other Public Market',
        'grocery' => 'Grocery Store',
        'retailer' => 'Other Retailer',
    ];

    protected $fillable = ['commodity_id', 'source_type', 'source_name', 'price', 'price_date', 'notes', 'encoded_by'];

    protected function casts(): array
    {
        return ['price' => 'decimal:2'];
    }

    public function commodity(): BelongsTo
    {
        return $this->belongsTo(Commodity::class);
    }

    public function encoder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'encoded_by');
    }

    public function sourceLabel(): string
    {
        return self::SOURCES[$this->source_type] ?? $this->source_type;
    }
}
