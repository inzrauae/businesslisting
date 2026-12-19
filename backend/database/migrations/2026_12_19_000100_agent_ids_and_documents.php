<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Client changes, Dec 2026:
 * - agent IDs are TLA001, TLA002, ... (agents given AG001 earlier become TLA001 and so on)
 * - after logging in, agents upload photos of their NIC (front and back) and of their bank passbook's front page
 *   (kept private: only the agent and admins can open them)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agents', function (Blueprint $t) {
            $t->string('nic_front', 200)->nullable()->after('nic');
            $t->string('nic_back', 200)->nullable()->after('nic_front');
            $t->string('passbook', 200)->nullable()->after('account_number');
        });

        foreach (DB::table('agents')->where('code', 'like', 'AG%')->get(['id', 'code']) as $a) {
            DB::table('agents')->where('id', $a->id)->update(['code' => 'TLA' . substr($a->code, 2)]);
        }
    }

    public function down(): void
    {
        foreach (DB::table('agents')->where('code', 'like', 'TLA%')->get(['id', 'code']) as $a) {
            DB::table('agents')->where('id', $a->id)->update(['code' => 'AG' . substr($a->code, 3)]);
        }
        Schema::table('agents', fn (Blueprint $t) => $t->dropColumn(['nic_front', 'nic_back', 'passbook']));
    }
};
