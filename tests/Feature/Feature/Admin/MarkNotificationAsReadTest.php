<?php

namespace Tests\Feature\Admin;

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use App\Notifications\NewCommentNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MarkNotificationAsReadTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_mark_notification_as_read(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $author = User::factory()->create(['role' => 'user']);

        $post = Post::factory()->create([
            'status' => 'published',
            'published_at' => now(),
        ]);

        $comment = Comment::factory()->create([
            'post_id' => $post->id,
            'user_id' => $author->id,
        ]);

        $admin->notify(new NewCommentNotification($comment));

        $notification = $admin->fresh()->notifications()->first();

        Sanctum::actingAs($admin);

        $response = $this->patchJson("/api/v1/admin/notifications/{$notification->id}/read");

        $response
            ->assertOk()
            ->assertJson([
                'message' => 'Notificação marcada como lida.',
            ]);

        $this->assertNotNull($admin->fresh()->notifications()->first()->read_at);
    }
}