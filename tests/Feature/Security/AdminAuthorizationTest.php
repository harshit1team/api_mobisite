<?php

namespace Tests\Feature\Security;

use App\Models\Area;
use App\Models\Blog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_requests_to_admin_endpoints_are_rejected(): void
    {
        $this->getJson('/api/admin/me')->assertStatus(401);
        $this->postJson('/api/admin/logout')->assertStatus(401);
        $this->getJson('/api/admin/areas')->assertStatus(401);
        $this->postJson('/api/admin/areas', ['name' => 'Riccarton'])->assertStatus(401);
        $this->getJson('/api/admin/blogs')->assertStatus(401);
        $this->postJson('/api/admin/blogs', [])->assertStatus(401);
        $this->postJson('/api/admin/blogs/upload-image')->assertStatus(401);
    }

    public function test_non_admin_user_cannot_access_any_admin_endpoint(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $area = Area::create(['name' => 'Riccarton']);
        $blog = Blog::create([
            'title' => 'Draft Post',
            'slug' => 'draft-post',
            'content' => '<p>Secret draft</p>',
            'status' => 'draft',
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/admin/me')->assertStatus(403);
        $this->postJson('/api/admin/logout')->assertStatus(403);

        $this->getJson('/api/admin/areas')->assertStatus(403);
        $this->postJson('/api/admin/areas', ['name' => 'Ilam'])->assertStatus(403);
        $this->putJson("/api/admin/areas/{$area->id}", ['name' => 'Addington'])->assertStatus(403);
        $this->deleteJson("/api/admin/areas/{$area->id}")->assertStatus(403);

        $this->getJson('/api/admin/blogs')->assertStatus(403);
        $this->postJson('/api/admin/blogs', [
            'title' => 'Hacked',
            'content' => '<p>Hacked</p>',
            'status' => 'published',
        ])->assertStatus(403);
        $this->getJson("/api/admin/blogs/{$blog->id}")->assertStatus(403);
        $this->putJson("/api/admin/blogs/{$blog->id}", [
            'title' => 'Hacked',
            'content' => '<p>Hacked</p>',
            'status' => 'published',
        ])->assertStatus(403);
        $this->deleteJson("/api/admin/blogs/{$blog->id}")->assertStatus(403);

        Storage::fake('public');
        $this->postJson('/api/admin/blogs/upload-image', [
            'image' => UploadedFile::fake()->image('test.png'),
        ])->assertStatus(403);
    }

    public function test_admin_user_can_access_admin_endpoints(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($admin);

        $this->getJson('/api/admin/me')->assertStatus(200);
        $this->getJson('/api/admin/areas')->assertStatus(200);
        $this->getJson('/api/admin/blogs')->assertStatus(200);

        $createRes = $this->postJson('/api/admin/blogs', [
            'title' => 'Valid Post',
            'content' => '<p>Valid content</p>',
            'status' => 'published',
        ]);
        $createRes->assertStatus(201);
    }
}
