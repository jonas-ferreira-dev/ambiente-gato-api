<?php

namespace Tests\Feature\Admin;

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use App\Notifications\NewCommentNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ListNotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_list_notifications(): void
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

        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/v1/admin/notifications');
        $response
            ->assertOk()
            ->assertJsonFragment([
                'type' => NewCommentNotification::class,
            ]);
    }
}