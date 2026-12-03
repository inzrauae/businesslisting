<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * - plans.can_receive_messages: buyers can message the seller through the site (Standard + Premium).
 * - payments.kind / from_plan_id: a payment is either for a new ad ("listing") or an upgrade of a live ad.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->boolean('can_receive_messages')->default(false)->after('can_receive_offers');
        });
        DB::table('plans')->whereIn('key', ['standard', 'premium'])->update(['can_receive_messages' => true]);

        Schema::table('payments', function (Blueprint $table) {
            $table->string('kind', 20)->default('listing')->after('plan_id'); // listing | upgrade
            $table->foreignId('from_plan_id')->nullable()->after('kind')->constrained('plans')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('from_plan_id');
            $table->dropColumn('kind');
        });
        Schema::table('plans', function (Blueprint $table) {
            $table->dropColumn('can_receive_messages');
        });
    }
};
