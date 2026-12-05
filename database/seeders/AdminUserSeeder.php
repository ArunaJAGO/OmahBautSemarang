<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * Seed the single admin account with a hashed password.
     */
    public function run(): void
    {
        $email = env('ADMIN_EMAIL', 'admin@omahbautsemarang.com');
        $password = env('ADMIN_PASSWORD', 'OmahBaut#2026!');

        User::updateOrCreate(
            ['email' => $email],
            [
                'name' => 'Admin Omah Baut',
                'password' => Hash::make($password),
                'email_verified_at' => now(),
            ]
        );
    }
}
