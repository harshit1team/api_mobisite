<?php

namespace Tests\Feature\Security;

use App\Models\Blog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BlogValidationAndQueryTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_blog_index_caps_per_page_and_escapes_like_wildcards(): void
    {
        for ($i = 1; $i <= 3; $i++) {
            Blog::create([
                'title' => "Post {$i}",
                'slug' => "post-{$i}",
                'excerpt' => "Excerpt {$i}",
                'content' => '<p>Body</p>',
                'status' => 'published',
                'published_at' => now()->subMinutes($i),
            ]);
        }

        // Requesting huge per_page should be capped at 100
        $res = $this->getJson('/api/blogs?per_page=100000');
        $res->assertStatus(200);
        $this->assertLessThanOrEqual(100, $res->json('blogs.per_page'));

        // Wildcard '%' in search should not match all posts
        $wildcardRes = $this->getJson('/api/blogs?search=%25');
        $wildcardRes->assertStatus(200);
        $this->assertCount(0, $wildcardRes->json('blogs.data'));
    }

    public function test_public_blog_show_supports_valid_slug_and_numeric_id_only(): void
    {
        $blog = Blog::create([
            'title' => 'First Post',
            'slug' => 'first-post',
            'content' => '<p>Body</p>',
            'status' => 'published',
            'published_at' => now()->subMinute(),
        ]);

        $this->getJson('/api/blogs/first-post')->assertStatus(200);
        $this->getJson("/api/blogs/{$blog->id}")->assertStatus(200);
        $this->getJson("/api/blogs/{$blog->id}-wrong-slug")->assertStatus(404);
    }

    public function test_admin_blog_rejects_dangerous_featured_image_schemes(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($admin);

        $this->postJson('/api/admin/blogs', [
            'title' => 'XSS Image Post',
            'content' => '<p>Content</p>',
            'status' => 'published',
            'featured_image' => 'javascript:alert(1)',
        ])->assertStatus(422);

        $this->postJson('/api/admin/blogs', [
            'title' => 'Data Image Post',
            'content' => '<p>Content</p>',
            'status' => 'published',
            'featured_image' => 'data:text/html,<script>alert(1)</script>',
        ])->assertStatus(422);

        // Valid relative storage path and https URL should succeed
        $this->postJson('/api/admin/blogs', [
            'title' => 'Valid Relative Image Post',
            'content' => '<p>Content</p>',
            'status' => 'published',
            'featured_image' => '/storage/blogs/sample.webp',
        ])->assertStatus(201);

        $this->postJson('/api/admin/blogs', [
            'title' => 'Valid HTTPS Image Post',
            'content' => '<p>Content</p>',
            'status' => 'published',
            'featured_image' => 'https://api-v1.mb.softsove.life/storage/blogs/sample.webp',
        ])->assertStatus(201);
    }
}
