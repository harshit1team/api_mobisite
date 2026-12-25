<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RateLimitingTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_login_is_rate_limited_after_repeated_failures(): void
    {
        User::factory()->create([
            'email' => 'admin@example.com',
            'password' => Hash::make('CorrectPassword123!'),
            'role' => 'admin',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/admin/login', [
                'email' => 'admin@example.com',
                'password' => 'WrongPassword',
            ])->assertStatus(422);
        }

        $this->postJson('/api/admin/login', [
            'email' => 'admin@example.com',
            'password' => 'WrongPassword',
        ])->assertStatus(429);
    }

    public function test_valid_admin_login_works_within_rate_limit(): void
    {
        User::factory()->create([
            'email' => 'admin2@example.com',
            'password' => Hash::make('CorrectPassword123!'),
            'role' => 'admin',
        ]);

        $response = $this->postJson('/api/admin/login', [
            'email' => 'admin2@example.com',
            'password' => 'CorrectPassword123!',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure(['success', 'token', 'user']);
    }
}
