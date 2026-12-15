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
}
