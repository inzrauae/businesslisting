<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** When the "your ad ends soon" email went out, so each end date gets exactly one reminder. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('listings', fn (Blueprint $t) => $t->timestamp('expiry_reminded_at')->nullable()->after('expires_at'));
    }

    public function down(): void
    {
        Schema::table('listings', fn (Blueprint $t) => $t->dropColumn('expiry_reminded_at'));
    }
};
