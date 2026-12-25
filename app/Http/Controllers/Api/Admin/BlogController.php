<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Blog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BlogController extends Controller
{
    /**
     * List all blogs for admin.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Blog::query()->orderBy('created_at', 'desc');

        if ($search = $request->query('search')) {
            $escapedSearch = addcslashes(mb_substr((string) $search, 0, 255), '\\%_');
            $query->where(function ($q) use ($escapedSearch) {
                $q->where('title', 'like', "%{$escapedSearch}%")
                  ->orWhere('excerpt', 'like', "%{$escapedSearch}%");
            });
        }

        if ($status = $request->query('status')) {
            if (in_array($status, ['draft', 'published', 'scheduled'], true)) {
                $query->where('status', $status);
            }
        }

        $blogs = $query->get();

        return response()->json([
            'success' => true,
            'blogs' => $blogs,
        ]);
    }

    /**
     * Store a newly created blog.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $this->validateBlogRequest($request);

        $slug = !empty($validated['slug'])
            ? Str::slug($validated['slug'])
            : Blog::generateUniqueSlug($validated['title']);

        // Check if slug taken
        if (Blog::where('slug', $slug)->exists()) {
            $slug = Blog::generateUniqueSlug($slug);
        }

        $user = $request->user();
        $authorName = $validated['author_name'] ?? ($user ? $user->name : 'Admin');
        $authorId = $user ? $user->id : null;

        $publishedAt = null;
        if ($validated['status'] === 'published') {
            $publishedAt = !empty($validated['published_at']) ? $validated['published_at'] : now();
        } elseif ($validated['status'] === 'scheduled') {
            $publishedAt = !empty($validated['published_at']) ? $validated['published_at'] : now()->addDay();
        }

        $blog = Blog::create([
            'title' => $validated['title'],
            'slug' => $slug,
            'excerpt' => $validated['excerpt'] ?? null,
            'content' => $validated['content'],
            'featured_image' => $validated['featured_image'] ?? null,
            'author_id' => $authorId,
            'author_name' => $authorName,
            'seo_title' => $validated['seo_title'] ?? null,
            'seo_description' => $validated['seo_description'] ?? null,
            'focus_keyword' => $validated['focus_keyword'] ?? null,
            'status' => $validated['status'],
            'published_at' => $publishedAt,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Blog post created successfully.',
            'blog' => $blog,
        ], 201);
    }

    /**
     * Show a specific blog.
     */
    public function show(Blog $blog): JsonResponse
    {
        return response()->json([
            'success' => true,
            'blog' => $blog,
        ]);
    }

    /**
     * Update an existing blog.
     */
    public function update(Request $request, Blog $blog): JsonResponse
    {
        $validated = $this->validateBlogRequest($request);

        $slug = !empty($validated['slug'])
            ? Str::slug($validated['slug'])
            : Blog::generateUniqueSlug($validated['title'], $blog->id);

        if (Blog::where('slug', $slug)->where('id', '!=', $blog->id)->exists()) {
            $slug = Blog::generateUniqueSlug($slug, $blog->id);
        }

        $publishedAt = $blog->published_at;
        if ($validated['status'] === 'published') {
            $publishedAt = !empty($validated['published_at']) ? $validated['published_at'] : ($blog->published_at ?? now());
        } elseif ($validated['status'] === 'scheduled') {
            $publishedAt = !empty($validated['published_at']) ? $validated['published_at'] : ($blog->published_at ?? now()->addDay());
        } elseif ($validated['status'] === 'draft') {
            $publishedAt = null;
        }

        $blog->update([
            'title' => $validated['title'],
            'slug' => $slug,
            'excerpt' => $validated['excerpt'] ?? null,
            'content' => $validated['content'],
            'featured_image' => $validated['featured_image'] ?? null,
            'author_name' => $validated['author_name'] ?? $blog->author_name,
            'seo_title' => $validated['seo_title'] ?? null,
            'seo_description' => $validated['seo_description'] ?? null,
            'focus_keyword' => $validated['focus_keyword'] ?? null,
            'status' => $validated['status'],
            'published_at' => $publishedAt,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Blog updated successfully.',
            'blog' => $blog->fresh(),
        ]);
    }

    /**
     * Delete a blog.
     */
    public function destroy(Blog $blog): JsonResponse
    {
        $blog->delete();

        return response()->json([
            'success' => true,
            'message' => 'Blog deleted successfully.',
        ]);
    }

    /**
     * Upload an image (used by TinyMCE or Featured Image uploader).
     */
    public function uploadImage(Request $request): JsonResponse
    {
        $request->validate([
            'image' => ['required', 'image', 'mimes:jpeg,png,jpg,webp,gif', 'max:5120'], // max 5MB
        ]);

        $path = $request->file('image')->store('blogs', 'public');
        $baseUrl = config('app.url') ? rtrim(config('app.url'), '/') : $request->getSchemeAndHttpHost();
        $url = $baseUrl . '/storage/' . $path;

        return response()->json([
            'success' => true,
            'url' => $url,
            'location' => $url, // TinyMCE standard upload response expects 'location'
        ]);
    }

    /**
     * Validate blog creation/update payload.
     */
    private function validateBlogRequest(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'excerpt' => ['nullable', 'string', 'max:1000'],
            'content' => ['required', 'string'],
            'featured_image' => [
                'nullable',
                'string',
                'max:2048',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $trimmed = trim((string) $value);
                    if ($trimmed === '') {
                        return;
                    }
                    $isRelative = str_starts_with($trimmed, '/');
                    $isHttpUrl = preg_match('#^https?://#i', $trimmed) === 1
                        && filter_var($trimmed, FILTER_VALIDATE_URL) !== false;

                    if (! $isRelative && ! $isHttpUrl) {
                        $fail("The {$attribute} must be a valid HTTP(S) URL or relative path.");
                    }
                },
            ],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string', 'max:1000'],
            'focus_keyword' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'in:draft,published,scheduled'],
            'published_at' => ['nullable', 'date'],
            'author_name' => ['nullable', 'string', 'max:255'],
        ]);
    }
}
