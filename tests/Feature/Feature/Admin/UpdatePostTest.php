<?php

namespace Tests\Feature\Admin;

use App\Models\Post;
use App\Models\PostImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UpdatePostTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_update_post_and_delete_old_image(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        Sanctum::actingAs($admin);

        $post = Post::factory()->create([
            'user_id' => $admin->id,
        ]);

        Storage::disk('public')->put('posts/old-image.jpg', 'fake-content');

        $image = PostImage::create([
            'post_id' => $post->id,
            'path' => 'posts/old-image.jpg',
            'alt_text' => 'Imagem antiga',
            'is_cover' => true,
            'sort_order' => 0,
        ]);

        $response = $this->putJson("/api/v1/admin/posts/{$post->id}", [
            'title' => 'Post atualizado',
            'delete_image_ids' => [$image->id],
            'images' => [
                UploadedFile::fake()->image('nova.jpg'),
            ],
            'cover_index' => 0,
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('post.title', 'Post atualizado');

        $this->assertDatabaseMissing('post_images', [
            'id' => $image->id,
        ]);

        Storage::disk('public')->assertMissing('posts/old-image.jpg');
    }
}