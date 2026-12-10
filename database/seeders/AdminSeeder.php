<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * The first super admin, from SAC_ADMIN_USERNAME / SAC_ADMIN_EMAIL / SAC_ADMIN_PASSWORD in .env.
 * With no password set, a random one is generated and printed once.
 */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $username = env('SAC_ADMIN_USERNAME', 'admin') ?: 'admin';

        if (Admin::withTrashed()->where('username', $username)->exists()) {
            $this->command?->info("Admin \"{$username}\" already exists.");

            return;
        }

        $password = env('SAC_ADMIN_PASSWORD') ?: Str::password(14, symbols: false);

        Admin::create([
            'name' => 'Club Admin',
            'username' => $username,
            'email' => env('SAC_ADMIN_EMAIL') ?: null,
            'password' => $password,
            'role' => 'super_admin',
            'is_active' => true,
        ]);

        $this->command?->warn("Super admin created: {$username}");
        if (!env('SAC_ADMIN_PASSWORD')) {
            $this->command?->warn("Generated password (shown once, change it after signing in): {$password}");
        }
    }
}
