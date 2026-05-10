<?php

namespace Tests\Feature\Admin;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ListAdminProductsPaginationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_products_are_paginated(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        Sanctum::actingAs($admin);

        for ($i = 1; $i <= 16; $i++) {
            Product::create([
                'name' => "Produto admin {$i}",
                'slug' => "produto-admin-{$i}",
                'description' => "Descrição {$i}",
                'type' => $i % 2 === 0 ? 'physical' : 'digital',
                'price' => '10.00',
                'sale_price' => null,
                'affiliate_url' => 'https://example.com/produto',
                'is_active' => true,
                'image_path' => null,
            ]);
        }

        $response = $this->getJson('/api/v1/admin/products?page=1&per_page=10');

        $response
            ->assertOk()
            ->assertJsonPath('current_page', 1)
            ->assertJsonPath('per_page', 10)
            ->assertJsonPath('total', 16)
            ->assertJsonCount(10, 'data');
    }

    public function test_admin_products_can_be_filtered_by_search_type_and_status(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        Sanctum::actingAs($admin);

        Product::create([
            'name' => 'Areia higiênica para gatos',
            'slug' => 'areia-higienica-para-gatos',
            'description' => 'Produto físico',
            'type' => 'physical',
            'price' => '30.00',
            'sale_price' => null,
            'affiliate_url' => 'https://example.com/areia',
            'is_active' => true,
            'image_path' => null,
        ]);

        Product::create([
            'name' => 'Ebook cuidados felinos',
            'slug' => 'ebook-cuidados-felinos',
            'description' => 'Produto digital',
            'type' => 'digital',
            'price' => '20.00',
            'sale_price' => null,
            'affiliate_url' => 'https://example.com/ebook',
            'is_active' => false,
            'image_path' => null,
        ]);

        $response = $this->getJson('/api/v1/admin/products?search=areia&type=physical&is_active=1&page=1&per_page=10');

        $response
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', 'areia-higienica-para-gatos');
    }
}