<?php

namespace Tests\Feature\Comment;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CreateCommentTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_comment_on_published_post(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $admin = User::factory()->create(['role' => 'admin']);

        $post = Post::factory()->create([
            'status' => 'published',
            'published_at' => now(),
        ]);

        Sanctum::actingAs($user);

        $response = $this->postJson("/api/v1/posts/{$post->id}/comments", [
            'content' => 'Excelente post!',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('comment.content', 'Excelente post!');

        $this->assertDatabaseHas('comments', [
            'post_id' => $post->id,
            'user_id' => $user->id,
            'parent_id' => null,
            'content' => 'Excelente post!',
        ]);

        $this->assertDatabaseCount('notifications', 1);
    }

    public function test_guest_cannot_comment(): void
    {
        $post = Post::factory()->create([
            'status' => 'published',
            'published_at' => now(),
        ]);

        $response = $this->postJson("/api/v1/posts/{$post->id}/comments", [
            'content' => 'Tentando comentar',
        ]);

        $response->assertUnauthorized();
    }
}