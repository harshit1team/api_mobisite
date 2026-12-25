<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class AuthAndSeederHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_logout_revokes_bearer_token_and_handles_session_auth_safely(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $token = $admin->createToken('admin-auth-token')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/admin/logout')
            ->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertDatabaseCount('personal_access_tokens', 0);

        // Stateful/guard auth without a persisted PersonalAccessToken should not 500
        $this->actingAs($admin)
            ->postJson('/api/admin/logout')
            ->assertStatus(200)
            ->assertJson(['success' => true]);
    }

    public function test_admin_seeder_refuses_default_credentials_in_production(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        $this->expectException(RuntimeException::class);
        (new AdminUserSeeder())->run();
    }

    public function test_env_example_disables_app_debug(): void
    {
        $envExample = file_get_contents(base_path('.env.example'));
        $this->assertStringContainsString('APP_DEBUG=false', $envExample);
    }
}
