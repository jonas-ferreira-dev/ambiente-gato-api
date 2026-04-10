<?php

namespace Tests\Feature\Product;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListProductsTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_active_products_are_listed_publicly(): void
    {
        Product::factory()->create([
            'name' => 'Produto Ativo',
            'slug' => 'produto-ativo',
            'is_active' => true,
        ]);

        Product::factory()->create([
            'name' => 'Produto Inativo',
            'slug' => 'produto-inativo',
            'is_active' => false,
        ]);

        $response = $this->getJson('/api/v1/products');

        $response
            ->assertOk()
            ->assertJsonFragment(['name' => 'Produto Ativo'])
            ->assertJsonMissing(['name' => 'Produto Inativo']);
    }
}