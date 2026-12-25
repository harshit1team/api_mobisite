<?php

namespace Tests\Feature\Security;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CorsAndHeadersTest extends TestCase
{
    use RefreshDatabase;

    public function test_insecure_http_production_origin_is_not_allowed_by_cors(): void
    {
        $insecureResponse = $this->withHeaders([
            'Origin' => 'http://mobilriccarton.com',
        ])->getJson('/api/blogs');

        $insecureResponse->assertStatus(200);
        $this->assertNull($insecureResponse->headers->get('Access-Control-Allow-Origin'));

        $secureResponse = $this->withHeaders([
            'Origin' => 'https://mobilriccarton.com',
        ])->getJson('/api/blogs');

        $secureResponse->assertStatus(200);
        $this->assertSame('https://mobilriccarton.com', $secureResponse->headers->get('Access-Control-Allow-Origin'));
    }

    public function test_api_responses_include_security_headers(): void
    {
        $response = $this->getJson('/api/areas');

        $response->assertStatus(200)
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }
}
