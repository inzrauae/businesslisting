<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Client change, Dec 2026: a broker can type an agent ID when choosing a broker package, and the agent earns
 * a commission per broker package sold (set per package by admin), not per ad posted from the package.
 * broker_subscriptions.agent_commission = the Rs. the agent earns, fixed when admin records the payment.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('broker_packages', fn (Blueprint $t) => $t->unsignedInteger('agent_commission')->default(0)->after('price'));
        Schema::table('broker_subscriptions', function (Blueprint $t) {
            $t->unsignedBigInteger('agent_id')->nullable()->index()->after('user_id');
            $t->unsignedInteger('agent_commission')->nullable()->after('price');
        });
    }

    public function down(): void
    {
        Schema::table('broker_subscriptions', function (Blueprint $t) {
            $t->dropIndex(['agent_id']);
            $t->dropColumn(['agent_id', 'agent_commission']);
        });
        Schema::table('broker_packages', fn (Blueprint $t) => $t->dropColumn('agent_commission'));
    }
};
