<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * price_unit: null = total price, 'perch' = price per perch (land and property for sale).
 * reserved_at: the seller has reserved the item for a buyer; no new offers while it is set.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('listings', function (Blueprint $t) {
            $t->string('price_unit', 10)->nullable()->after('price');
            $t->timestamp('reserved_at')->nullable()->after('expiry_reminded_at');
        });
    }

    public function down(): void
    {
        Schema::table('listings', fn (Blueprint $t) => $t->dropColumn(['price_unit', 'reserved_at']));
    }
};
