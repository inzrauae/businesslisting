<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Agents get their own accounts, separate from website users (client change, Dec 2026):
 * they register with a form, admin approves them (then they get an agent ID like AG001), they log in
 * with that ID and a password, and they add their NIC and bank details for salary payments.
 * listings.agent_id now points to agents.id; listings.agent_posted = posted from the agent's own account
 * (false = a customer posted it and typed the agent ID).
 * Agents made earlier (website users with an agent ID) are moved over with their ads.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agents', function (Blueprint $t) {
            $t->id();
            $t->string('code', 12)->nullable()->unique();       // given when admin approves
            $t->string('name', 80);
            $t->string('email', 120)->unique();
            $t->string('phone', 20);
            $t->string('nic', 20)->nullable();
            $t->date('dob')->nullable();
            $t->string('address', 250)->nullable();
            $t->string('district', 40)->nullable();
            $t->string('bank_name', 80)->nullable();
            $t->string('bank_branch', 80)->nullable();
            $t->string('account_name', 80)->nullable();
            $t->string('account_number', 40)->nullable();
            $t->string('password')->nullable();
            $t->string('status', 20)->default('pending')->index(); // pending | active | stopped | rejected
            $t->timestamp('approved_at')->nullable();
            $t->timestamp('last_login_at')->nullable();
            $t->rememberToken();
            $t->timestamps();
        });
        Schema::table('listings', fn (Blueprint $t) => $t->boolean('agent_posted')->default(false)->after('agent_id'));

        foreach (DB::table('users')->whereNotNull('agent_code')->get() as $u) {
            $id = DB::table('agents')->insertGetId([
                'code' => $u->agent_code, 'name' => $u->name, 'email' => $u->email ?: "agent{$u->id}@trilink.lk",
                'phone' => $u->phone ?: '', 'status' => $u->agent_active ? 'active' : 'stopped',
                'approved_at' => now(), 'created_at' => $u->created_at, 'updated_at' => now(),
            ]);
            DB::table('listings')->where('agent_id', $u->id)->update([
                'agent_id' => $id,
                'agent_posted' => DB::raw('CASE WHEN user_id = ' . (int) $u->id . ' THEN 0 ELSE 1 END'),
            ]);
            DB::table('users')->where('id', $u->id)->update(['agent_code' => null, 'agent_active' => false]);
        }
    }

    public function down(): void
    {
        Schema::table('listings', fn (Blueprint $t) => $t->dropColumn('agent_posted'));
        Schema::dropIfExists('agents');
    }
};
