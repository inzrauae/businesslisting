<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** The super admin can delete registered users. The first admin account becomes the super admin. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->boolean('is_super_admin')->default(false)->after('role');
        });
        $first = DB::table('users')->where('role', 'admin')->min('id');
        if ($first) {
            DB::table('users')->where('id', $first)->update(['is_super_admin' => true]);
        }
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('is_super_admin'));
    }
};
