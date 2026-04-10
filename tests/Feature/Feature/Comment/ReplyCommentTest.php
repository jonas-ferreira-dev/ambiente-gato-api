<?php

namespace Tests\Feature\Comment;

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ReplyCommentTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_reply_to_comment(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $admin = User::factory()->create(['role' => 'admin']);

        $post = Post::factory()->create([
            'status' => 'published',
            'published_at' => now(),
        ]);

        $parentComment = Comment::factory()->create([
            'post_id' => $post->id,
            'parent_id' => null,
        ]);

        Sanctum::actingAs($user);

        $response = $this->postJson("/api/v1/comments/{$parentComment->id}/reply", [
            'content' => 'Concordo com seu comentário.',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('comment.parent_id', $parentComment->id);

        $this->assertDatabaseHas('comments', [
            'post_id' => $post->id,
            'user_id' => $user->id,
            'parent_id' => $parentComment->id,
            'content' => 'Concordo com seu comentário.',
        ]);

        $this->assertDatabaseCount('notifications', 1);
    }
}