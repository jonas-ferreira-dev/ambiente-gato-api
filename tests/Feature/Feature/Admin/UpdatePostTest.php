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

    public function test_admin_can_update_post_cover_and_delete_old_image(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        Sanctum::actingAs($admin);

        Storage::disk('public')->put('posts/covers/old-cover.png', 'old-cover');
        Storage::disk('public')->put('posts/gallery/old-image.png', 'old-image');

        $post = Post::factory()->create([
            'user_id' => $admin->id,
            'cover' => 'posts/covers/old-cover.png',
        ]);

        $image = PostImage::create([
            'post_id' => $post->id,
            'path' => 'posts/gallery/old-image.png',
            'alt_text' => 'Imagem antiga',
            'sort_order' => 0,
        ]);

        $response = $this->withHeaders([
            'Accept' => 'application/json',
        ])->post("/api/v1/admin/posts/{$post->id}", [
            '_method' => 'PUT',
            'title' => 'Post atualizado',
            'cover' => $this->fakeImage('nova-cover.png'),
            'delete_image_ids' => [$image->id],
            'images' => [
                $this->fakeImage('nova-galeria.png'),
            ],
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('post.title', 'Post atualizado');

        $this->assertDatabaseMissing('post_images', [
            'id' => $image->id,
        ]);

        Storage::disk('public')->assertMissing('posts/covers/old-cover.png');
        Storage::disk('public')->assertMissing('posts/gallery/old-image.png');
        Storage::disk('public')->assertExists($response->json('post.cover'));
    }

    private function fakeImage(string $filename = 'imagem.png'): UploadedFile
    {
        $png = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO8B9pQAAAAASUVORK5CYII='
        );

        return UploadedFile::fake()->createWithContent($filename, $png);
    }
}