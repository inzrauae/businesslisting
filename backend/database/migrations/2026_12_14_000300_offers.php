<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bidding: one offer thread per buyer per ad, plus a time-stamped history of every step.
 *   status: pending (waiting for the seller) | countered (waiting for the buyer) | rejected | agreed | withdrawn | closed
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('offers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $t->foreignId('buyer_id')->constrained('users')->cascadeOnDelete();
            $t->string('buyer_name', 80);
            $t->string('buyer_phone', 20);
            $t->unsignedBigInteger('amount');            // the buyer's latest offer
            $t->unsignedBigInteger('counter_amount')->nullable(); // the seller's latest counteroffer
            $t->string('status', 12)->default('pending');
            $t->boolean('can_revise')->default(false);   // after a rejection: may the buyer offer again?
            $t->boolean('seller_seen')->default(false);
            $t->boolean('buyer_seen')->default(true);
            $t->timestamps();
            $t->unique(['listing_id', 'buyer_id']);
            $t->index('status');
        });

        Schema::create('offer_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('offer_id')->constrained()->cascadeOnDelete();
            $t->string('by', 6);      // buyer | seller
            $t->string('action', 16); // offer | revised | countered | accepted | rejected | withdrawn | closed
            $t->unsignedBigInteger('amount')->nullable();
            $t->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('offer_events');
        Schema::dropIfExists('offers');
    }
};
