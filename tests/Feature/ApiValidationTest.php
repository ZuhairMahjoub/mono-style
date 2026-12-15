<?php

namespace Tests\Feature;

use Tests\TestCase;

class ApiValidationTest extends TestCase
{
    public function test_both_catalog_routes_reject_invalid_page_sizes(): void
    {
        foreach (['/api/products', '/api/products/category/1'] as $url) {
            $this->getJson($url.'?per_page=61')->assertUnprocessable()->assertJsonValidationErrors('per_page');
        }
    }

    public function test_guest_checkout_is_rejected_before_validation(): void
    {
        $this->postJson('/api/orders', [])->assertUnauthorized();
    }

    public function test_moderation_requires_authentication(): void
    {
        $this->getJson('/api/admin/products/pending')->assertUnauthorized();
    }

    public function test_api_errors_are_json_even_without_accept_header(): void
    {
        $this->get('/api/unknown-route')->assertNotFound()->assertExactJson([
            'status' => 'error', 'code' => 404, 'message' => 'Resource not found.',
        ]);
        $this->post('/api/orders')->assertUnauthorized()->assertJsonPath('code', 401);
        $this->getJson('/api/products?per_page=0')->assertUnprocessable()
            ->assertJsonPath('code', 422)->assertJsonMissingPath('trace');
    }

    public function test_login_throttle_keeps_retry_header(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/login', [])->assertUnprocessable();
        }
        $this->postJson('/api/login', [])->assertStatus(429)
            ->assertHeader('Retry-After')->assertJsonPath('code', 429);
    }
}
