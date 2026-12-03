<?php

use App\Models\Listing;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Ad IDs change from P1001 / V1003 / R1005 to TL100001 style.
 * Demo ads (P1001-V1018 from DemoListingsSeeder) become TL901001-TL901018; every other ad TL + (100000 + id).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('listings')->where('ref', 'not like', 'TL%')->orderBy('id')->get(['id', 'ref', 'user_id'])
            ->each(function ($row) {
                $demo = preg_match('/^[PVR](1\d{3})$/', $row->ref, $m)
                    && DB::table('users')->where('id', $row->user_id)->whereIn('phone', ['0770000001', '0770000002', '0770000003', '0770000004', '0770000005'])->exists();
                $new = $demo ? 'TL9' . str_pad($m[1], 5, '0', STR_PAD_LEFT) : Listing::refFor($row->id);
                DB::table('listings')->where('id', $row->id)->update(['ref' => $new]);
            });
    }

    public function down(): void
    {
        // IDs are not switched back
    }
};
