<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Package changes asked for by the client (Dec 2026):
 * Basic 1 month, Standard 2 months, Premium 3 months; one flat feature list per package
 * (no Seller / Buyer groups); no wishlist, price drop or smart buyer alerts in the packages;
 * the map is listed; sharing only on Standard and Premium; offers become a bidding system.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', fn (Blueprint $t) => $t->boolean('can_share')->default(false)->after('price_alerts'));

        $days = ['basic' => 30, 'standard' => 60, 'premium' => 90];
        $desc = [
            'basic' => 'A longer listing with featured placement.',
            'standard' => 'Adds social sharing and buyer inquiry management.',
        ];
        foreach (\App\Models\Plan::LISTS as $key => $list) {
            $set = ['features' => json_encode(['list' => $list]), 'can_share' => in_array($key, ['standard', 'premium'], true)];
            if (isset($days[$key])) {
                $set['days'] = $days[$key];
            }
            if (isset($desc[$key])) {
                $set['description'] = $desc[$key];
            }
            DB::table('plans')->where('key', $key)->update($set);
        }
    }

    public function down(): void
    {
        Schema::table('plans', fn (Blueprint $t) => $t->dropColumn('can_share'));
    }
};
