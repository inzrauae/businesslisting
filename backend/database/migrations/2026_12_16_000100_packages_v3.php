<?php

use App\Models\Plan;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Package feature lists in the client's order and wording (Dec 2026), incl. the Verified badge on paid packages. */
return new class extends Migration
{
    public function up(): void
    {
        foreach (Plan::LISTS as $key => $list) {
            DB::table('plans')->where('key', $key)->update(['features' => json_encode(['list' => $list])]);
        }
    }

    public function down(): void {}
};
