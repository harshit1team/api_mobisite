<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TokenExpirationTest extends TestCase
{
    use RefreshDatabase;

    public function test_sanctum_token_expiration_is_configured(): void
    {
        $expiration = config('sanctum.expiration');

        $this->assertNotNull($expiration);
        $this->assertGreaterThan(0, $expiration);
    }

    public function test_expired_sanctum_token_is_rejected_while_fresh_token_works(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $newToken = $admin->createToken('admin-auth-token');

        // Fresh token works
        $this->withHeader('Authorization', 'Bearer '.$newToken->plainTextToken)
            ->getJson('/api/admin/me')
            ->assertStatus(200);

        // Simulate token older than expiration
        $expiration = config('sanctum.expiration') ?? 1440;
        $newToken->accessToken->forceFill([
            'created_at' => now()->subMinutes($expiration + 10),
        ])->save();

        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', 'Bearer '.$newToken->plainTextToken)
            ->getJson('/api/admin/me')
            ->assertStatus(401);
    }
}
