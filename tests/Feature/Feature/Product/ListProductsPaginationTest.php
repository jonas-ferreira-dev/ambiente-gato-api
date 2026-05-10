<?php

namespace Tests\Feature\Product;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListProductsPaginationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_products_are_paginated_and_only_active_are_listed(): void
    {
        for ($i = 1; $i <= 12; $i++) {
            Product::create([
                'name' => "Produto ativo {$i}",
                'slug' => "produto-ativo-{$i}",
                'description' => "Descrição {$i}",
                'type' => $i % 2 === 0 ? 'physical' : 'digital',
                'price' => '10.00',
                'sale_price' => null,
                'affiliate_url' => 'https://example.com/produto',
                'is_active' => true,
                'image_path' => null,
            ]);
        }

        Product::create([
            'name' => 'Produto inativo',
            'slug' => 'produto-inativo',
            'description' => 'Não deve aparecer',
            'type' => 'physical',
            'price' => '20.00',
            'sale_price' => null,
            'affiliate_url' => 'https://example.com/inativo',
            'is_active' => false,
            'image_path' => null,
        ]);

        $response = $this->getJson('/api/v1/products?page=1&per_page=5');

        $response
            ->assertOk()
            ->assertJsonPath('current_page', 1)
            ->assertJsonPath('per_page', 5)
            ->assertJsonPath('total', 12)
            ->assertJsonCount(5, 'data');

        $this->assertFalse(
            collect($response->json('data'))->contains('slug', 'produto-inativo')
        );
    }

    public function test_public_products_can_be_filtered_by_type(): void
    {
        Product::create([
            'name' => 'Produto físico',
            'slug' => 'produto-fisico',
            'description' => 'Físico',
            'type' => 'physical',
            'price' => '10.00',
            'sale_price' => null,
            'affiliate_url' => 'https://example.com/fisico',
            'is_active' => true,
            'image_path' => null,
        ]);

        Product::create([
            'name' => 'Produto digital',
            'slug' => 'produto-digital',
            'description' => 'Digital',
            'type' => 'digital',
            'price' => '15.00',
            'sale_price' => null,
            'affiliate_url' => 'https://example.com/digital',
            'is_active' => true,
            'image_path' => null,
        ]);

        $response = $this->getJson('/api/v1/products?type=digital&page=1&per_page=5');

        $response
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', 'produto-digital');
    }
}