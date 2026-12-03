<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('group', 20)->index();         // property | vehicle
            $table->string('key', 40)->unique();          // land, house, car ... (also used for icons)
            $table->string('name');
            $table->string('description')->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('districts', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('province');
            $table->decimal('map_x', 5, 2)->default(50);   // position on the stylised map (percent)
            $table->decimal('map_y', 5, 2)->default(50);
            $table->json('towns')->nullable();
            $table->timestamps();
        });

        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('key', 30)->unique();          // free | basic | standard | premium
            $table->string('name');
            $table->unsignedInteger('price')->default(0); // LKR
            $table->unsignedSmallInteger('days');
            $table->unsignedTinyInteger('photo_limit');
            $table->string('ribbon')->nullable();
            $table->string('description')->nullable();
            $table->json('features');                     // {seller:[], buyer:[], both:[]}
            $table->boolean('is_featured')->default(false);
            $table->boolean('can_receive_offers')->default(false);
            $table->boolean('price_alerts')->default(false);
            $table->unsignedInteger('sort')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('listings', function (Blueprint $table) {
            $table->id();
            $table->string('ref', 16)->unique();           // public ad ID shown to users, e.g. TL100001
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained();
            $table->foreignId('district_id')->constrained();
            $table->foreignId('plan_id')->constrained();
            $table->string('deal', 10)->default('sale');   // sale | rent
            $table->string('town');
            $table->string('title', 120);
            $table->text('description');
            $table->unsignedBigInteger('price');           // LKR
            $table->boolean('negotiable')->default(false);
            $table->json('specs')->nullable();             // short chips shown on cards
            $table->json('details')->nullable();           // key => value table on the ad page
            $table->string('contact_name');
            $table->string('contact_phone', 20);
            $table->boolean('whatsapp')->default(true);
            $table->string('status', 20)->default('pending')->index(); // pending|active|rejected|expired|sold
            $table->string('rejection_reason')->nullable();
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamp('expires_at')->nullable()->index();
            $table->unsignedInteger('views')->default(0);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['status', 'category_id', 'district_id']);
            $table->index('price');
        });

        Schema::create('listing_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $table->string('path');                        // relative to public/ (or a full URL for demo data)
            $table->string('thumb_path')->nullable();
            $table->unsignedTinyInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained();
            $table->unsignedInteger('amount');
            $table->string('method', 30)->default('bank_transfer'); // bank_transfer | cash | online
            $table->string('reference')->nullable();
            $table->string('status', 20)->default('pending')->index(); // pending | paid | cancelled | refunded
            $table->timestamp('paid_at')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('inquiries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // buyer, if logged in
            $table->string('type', 10)->default('inquiry'); // inquiry | offer
            $table->string('name');
            $table->string('phone', 20);
            $table->text('message')->nullable();
            $table->unsignedBigInteger('offer_amount')->nullable();
            $table->string('status', 20)->default('new')->index(); // new | read | replied
            $table->timestamps();
        });

        Schema::create('saved_listings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('price_when_saved');  // used for price drop alerts
            $table->timestamps();
            $table->unique(['user_id', 'listing_id']);
        });

        Schema::create('otp_codes', function (Blueprint $table) {
            $table->id();
            $table->string('target', 120)->index();      // email address or mobile number the code was sent to
            $table->string('code_hash');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamps();
        });

        Schema::create('contact_messages', function (Blueprint $table) {
            $table->id();
            $table->string('topic', 30)->default('general');  // general|post|package|request|report
            $table->string('name');
            $table->string('phone', 20);
            $table->string('listing_ref', 16)->nullable();
            $table->text('message');
            $table->string('status', 20)->default('new')->index(); // new | handled
            $table->string('ip', 45)->nullable();
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->text('value')->nullable();
        });

        Schema::create('notification_logs', function (Blueprint $table) {
            $table->id();
            $table->string('channel', 10);     // mail | sms
            $table->string('to', 120);
            $table->string('subject')->nullable();
            $table->text('message');
            $table->string('driver', 20);      // smtp, log, notifylk ...
            $table->string('status', 20);      // sent | failed | logged
            $table->text('response')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['notification_logs', 'settings', 'contact_messages', 'otp_codes', 'saved_listings', 'inquiries',
                  'payments', 'listing_photos', 'listings', 'plans', 'districts', 'categories'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
