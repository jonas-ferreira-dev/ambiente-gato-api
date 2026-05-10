<?php

namespace Tests\Feature\Post;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListPostsPaginationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_posts_are_paginated(): void
    {
        $user = User::factory()->create();

        for ($i = 1; $i <= 12; $i++) {
            Post::create([
                'user_id' => $user->id,
                'title' => "Post publicado {$i}",
                'slug' => "post-publicado-{$i}",
                'cover' => "posts/covers/post-{$i}.jpg",
                'excerpt' => "Resumo {$i}",
                'content' => "Conteúdo {$i}",
                'status' => 'published',
                'published_at' => now()->subMinutes($i),
            ]);
        }

        Post::create([
            'user_id' => $user->id,
            'title' => 'Post rascunho',
            'slug' => 'post-rascunho',
            'cover' => 'posts/covers/draft.jpg',
            'excerpt' => 'Resumo rascunho',
            'content' => 'Conteúdo rascunho',
            'status' => 'draft',
            'published_at' => null,
        ]);

        $response = $this->getJson('/api/v1/posts?page=1&per_page=5');

        $response
            ->assertOk()
            ->assertJsonPath('current_page', 1)
            ->assertJsonPath('per_page', 5)
            ->assertJsonPath('total', 12)
            ->assertJsonCount(5, 'data');

        $this->assertFalse(
            collect($response->json('data'))->contains('slug', 'post-rascunho')
        );
    }
}