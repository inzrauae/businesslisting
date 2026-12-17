<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Client's broker packages (Dec 2026): Starter 10 ads Rs. 7,500, Plus 20 ads Rs. 15,000, Pro 30 ads Rs. 22,500,
 * per month; each ad is a Standard ad (2 months listing, 10 photos). The first sample package "Broker 30"
 * is removed (or only hidden if someone already ordered it).
 */
return new class extends Migration
{
    public function up(): void
    {
        $standard = DB::table('plans')->where('key', 'standard')->value('id');
        if (! $standard) {
            return; // fresh install: the seeder adds them
        }
        $sample = DB::table('broker_packages')->where('name', 'Broker 30')->first();
        if ($sample) {
            DB::table('broker_subscriptions')->where('broker_package_id', $sample->id)->exists()
                ? DB::table('broker_packages')->where('id', $sample->id)->update(['is_active' => false])
                : DB::table('broker_packages')->where('id', $sample->id)->delete();
        }
        foreach ([['Broker Starter', 10, 7500, 1], ['Broker Plus', 20, 15000, 2], ['Broker Pro', 30, 22500, 3]] as [$name, $ads, $price, $sort]) {
            DB::table('broker_packages')->updateOrInsert(['name' => $name], [
                'ads_limit' => $ads, 'months' => 1, 'price' => $price, 'plan_id' => $standard,
                'description' => null, 'is_active' => true, 'sort' => $sort, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void {}
};
