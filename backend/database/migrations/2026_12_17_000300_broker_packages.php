<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Broker packages: a broker pays once for a number of ads (e.g. 30 ads for 1 month, Rs. 5,000).
 * broker_packages: what admin sells. plan_id = the ad package each ad gets (its days, photos and features).
 * broker_subscriptions: one purchase; the package values are copied so later admin edits don't change it.
 * listings.broker_subscription_id: the ad was posted from that purchase (no payment per ad).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('broker_packages', function (Blueprint $t) {
            $t->id();
            $t->string('name', 60);
            $t->unsignedInteger('ads_limit');
            $t->unsignedTinyInteger('months')->default(1);
            $t->unsignedInteger('price');
            $t->unsignedBigInteger('plan_id');
            $t->string('description', 300)->nullable();
            $t->boolean('is_active')->default(true);
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('broker_subscriptions', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id')->index();
            $t->unsignedBigInteger('broker_package_id')->nullable();
            $t->string('name', 60);
            $t->unsignedInteger('ads_limit');
            $t->unsignedTinyInteger('months');
            $t->unsignedInteger('price');
            $t->unsignedBigInteger('plan_id');
            $t->string('status', 20)->default('pending')->index(); // pending | active | cancelled
            $t->timestamp('starts_at')->nullable();
            $t->timestamp('ends_at')->nullable();
            $t->string('method', 30)->nullable();
            $t->string('reference', 100)->nullable();
            $t->timestamp('paid_at')->nullable();
            $t->unsignedBigInteger('recorded_by')->nullable();
            $t->timestamps();
        });

        Schema::table('listings', fn (Blueprint $t) => $t->unsignedBigInteger('broker_subscription_id')->nullable()->index()->after('agent_commission'));

        // a first package to start from (admin can change or add more)
        $basic = DB::table('plans')->where('key', 'basic')->value('id');
        if ($basic) {
            DB::table('broker_packages')->insert([
                'name' => 'Broker 30', 'ads_limit' => 30, 'months' => 1, 'price' => 5000, 'plan_id' => $basic,
                'description' => 'For brokers and dealers with many listings.', 'is_active' => true, 'sort' => 1,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('listings', function (Blueprint $t) {
            $t->dropIndex(['broker_subscription_id']);
            $t->dropColumn('broker_subscription_id');
        });
        Schema::dropIfExists('broker_subscriptions');
        Schema::dropIfExists('broker_packages');
    }
};
