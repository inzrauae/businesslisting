<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Seller type "Dealer" is now called "Broker". */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')->where('seller_type', 'dealer')->update(['seller_type' => 'broker']);
    }

    public function down(): void
    {
        DB::table('users')->where('seller_type', 'broker')->update(['seller_type' => 'dealer']);
    }
};
