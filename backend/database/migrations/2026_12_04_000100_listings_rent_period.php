<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Rentals for vehicles as well as property: the rent is per day, week or month. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('listings', function (Blueprint $t) {
            $t->string('rent_period', 10)->nullable()->after('deal'); // day | week | month (rentals only)
        });
        DB::table('listings')->where('deal', 'rent')->update(['rent_period' => 'month']);
    }

    public function down(): void
    {
        Schema::table('listings', fn (Blueprint $t) => $t->dropColumn('rent_period'));
    }
};
