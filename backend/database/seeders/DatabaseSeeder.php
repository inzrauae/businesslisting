<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** php artisan db:seed  — real catalogue + first admin. Demo ads only on local/dev machines. */
    public function run(): void
    {
        $this->call([CatalogSeeder::class, AdminSeeder::class]);

        if (app()->environment('local', 'testing')) {
            $this->call(DemoListingsSeeder::class);
        }
    }
}
