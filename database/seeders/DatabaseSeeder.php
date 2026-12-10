<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * php artisan db:seed — safe to run again: every seeder only adds what is missing.
     */
    public function run(): void
    {
        $this->call([
            AdminSeeder::class,
            TrainingSeeder::class,
        ]);
    }
}
