<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/** Creates the first admin from ADMIN_EMAIL / ADMIN_PASSWORD (a random password is printed if not set). */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('services.admin.email');
        if (User::where('email', $email)->exists()) {
            return;
        }
        $given = config('services.admin.password');
        $password = $given ?: Str::password(14, symbols: false);
        User::create([
            'name' => 'Trilink Admin',
            'email' => $email,
            'password' => $password,
            'role' => 'admin',
            'is_super_admin' => ! User::where('role', 'admin')->exists(),
            'is_verified' => true,
        ]);
        $this->command?->info("Admin created: {$email} / " . ($given ? '(password from ADMIN_PASSWORD)' : $password));
    }
}
