<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $email = env('ADMIN_EMAIL', 'admin@example.com');
        $password = env('ADMIN_PASSWORD');

        if (app()->environment('production') && empty($password)) {
            throw new RuntimeException('ADMIN_PASSWORD must be set before running AdminUserSeeder in production.');
        }

        User::updateOrCreate(
            ['email' => $email],
            [
                'name' => 'Admin',
                'password' => Hash::make($password ?: 'Admin@12345'),
                'role' => 'admin',
                'email_verified_at' => now(),
            ]
        );
    }
}
