<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * REFERENCE PRICES: prices that come from OUTSIDE the stalls of this market.
 * They are encoded by the market administrator and used only for comparison:
 *   dti_srp      DTI suggested retail price (the main reference price)
 *   government   prevailing prices from official government price monitoring reports
 *   grocery      a grocery store in the city
 *   retailer     another retailer (sari-sari store, supermarket, etc.)
 *   market       another public market
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reference_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('commodity_id')->constrained()->cascadeOnDelete();
            $table->string('source_type', 20);
            $table->string('source_name');
            $table->decimal('price', 10, 2);
            $table->date('price_date');
            $table->string('notes')->nullable();
            $table->foreignId('encoded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['commodity_id', 'source_type', 'price_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reference_prices');
    }
};
