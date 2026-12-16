<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Trilink field agents who collect ads from customers.
 * users.agent_code: the agent's ID (AG001); agent_active: can use the dashboard and be credited for new ads.
 * listings.agent_id: the agent credited for the ad; first_published_at: the first time it went live (commission month);
 *   agent_plan_id / agent_commission: the package and Rs. commission at that moment, so later rate or package changes
 *   don't change months already paid.
 * plans.agent_commission: Rs. paid to the agent for each published ad on that package.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('agent_code', 12)->nullable()->unique()->after('seller_type');
            $t->boolean('agent_active')->default(false)->after('agent_code');
        });
        Schema::table('listings', function (Blueprint $t) {
            $t->unsignedBigInteger('agent_id')->nullable()->index()->after('user_id');
            $t->timestamp('first_published_at')->nullable()->index()->after('published_at');
            $t->unsignedBigInteger('agent_plan_id')->nullable()->after('agent_id');
            $t->unsignedInteger('agent_commission')->nullable()->after('agent_plan_id');
        });
        Schema::table('plans', fn (Blueprint $t) => $t->unsignedInteger('agent_commission')->default(0)->after('price'));

        DB::table('listings')->whereNotNull('published_at')->update(['first_published_at' => DB::raw('published_at')]);
    }

    public function down(): void
    {
        Schema::table('plans', fn (Blueprint $t) => $t->dropColumn('agent_commission'));
        Schema::table('listings', function (Blueprint $t) {
            $t->dropIndex(['agent_id']);
            $t->dropIndex(['first_published_at']);
            $t->dropColumn(['agent_id', 'agent_plan_id', 'agent_commission', 'first_published_at']);
        });
        Schema::table('users', function (Blueprint $t) {
            $t->dropUnique(['agent_code']);
            $t->dropColumn(['agent_code', 'agent_active']);
        });
    }
};
