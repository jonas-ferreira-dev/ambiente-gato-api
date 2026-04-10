<?php

namespace Tests\Feature\Post;

use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListPostsTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_published_posts_are_listed_publicly(): void
    {
        Post::factory()->create([
            'title' => 'Publicado',
            'slug' => 'publicado',
            'status' => 'published',
            'published_at' => now(),
        ]);

        Post::factory()->create([
            'title' => 'Rascunho',
            'slug' => 'rascunho',
            'status' => 'draft',
        ]);

        $response = $this->getJson('/api/v1/posts');

        $response
            ->assertOk()
            ->assertJsonFragment(['title' => 'Publicado'])
            ->assertJsonMissing(['title' => 'Rascunho']);
    }
}