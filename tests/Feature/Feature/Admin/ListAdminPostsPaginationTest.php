<?php

namespace Tests\Feature\Admin;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ListAdminPostsPaginationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_posts_are_paginated(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        Sanctum::actingAs($admin);

        for ($i = 1; $i <= 16; $i++) {
            Post::create([
                'user_id' => $admin->id,
                'title' => "Post admin {$i}",
                'slug' => "post-admin-{$i}",
                'cover' => "posts/covers/admin-{$i}.jpg",
                'excerpt' => "Resumo {$i}",
                'content' => "Conteúdo {$i}",
                'status' => $i % 2 === 0 ? 'published' : 'draft',
                'published_at' => $i % 2 === 0 ? now()->subMinutes($i) : null,
            ]);
        }

        $response = $this->getJson('/api/v1/admin/posts?page=1&per_page=10');

        $response
            ->assertOk()
            ->assertJsonPath('current_page', 1)
            ->assertJsonPath('per_page', 10)
            ->assertJsonPath('total', 16)
            ->assertJsonCount(10, 'data');
    }

    public function test_admin_posts_can_be_filtered_by_search_and_status(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        Sanctum::actingAs($admin);

        Post::create([
            'user_id' => $admin->id,
            'title' => 'Guia de castração',
            'slug' => 'guia-de-castracao',
            'cover' => 'posts/covers/castracao.jpg',
            'excerpt' => 'Resumo sobre castração',
            'content' => 'Conteúdo',
            'status' => 'published',
            'published_at' => now(),
        ]);

        Post::create([
            'user_id' => $admin->id,
            'title' => 'Rascunho sobre alimentação',
            'slug' => 'rascunho-alimentacao',
            'cover' => 'posts/covers/alimentacao.jpg',
            'excerpt' => 'Resumo',
            'content' => 'Conteúdo',
            'status' => 'draft',
            'published_at' => null,
        ]);

        $response = $this->getJson('/api/v1/admin/posts?search=castracao&status=published&page=1&per_page=10');

        $response
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', 'guia-de-castracao');
    }
}