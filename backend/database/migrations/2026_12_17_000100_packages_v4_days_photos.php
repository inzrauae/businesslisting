<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Client change (Dec 2026): Free runs 7 days; photo limits Free 3, Basic 5, Standard 10, Premium 15. */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('plans')->where('key', 'free')->update(['days' => 7]);
        foreach (['free' => 3, 'basic' => 5, 'standard' => 10, 'premium' => 15] as $key => $photos) {
            DB::table('plans')->where('key', $key)->update(['photo_limit' => $photos]);
        }
    }

    public function down(): void {}
};
