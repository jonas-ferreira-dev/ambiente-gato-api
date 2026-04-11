<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CreatePostTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_post_with_cover_and_images(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        Sanctum::actingAs($admin);

        $response = $this->withHeaders([
            'Accept' => 'application/json',
        ])->post('/api/v1/admin/posts', [
            'title' => 'Meu primeiro post',
            'slug' => 'meu-primeiro-post',
            'cover' => $this->fakeImage('cover.png'),
            'excerpt' => 'Resumo do post',
            'content' => 'Conteúdo completo do post',
            'status' => 'published',
            'images' => [
                $this->fakeImage('foto-1.png'),
                $this->fakeImage('foto-2.png'),
            ],
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('post.title', 'Meu primeiro post')
            ->assertJsonCount(2, 'post.images');

        $this->assertDatabaseHas('posts', [
            'title' => 'Meu primeiro post',
            'slug' => 'meu-primeiro-post',
            'status' => 'published',
        ]);

        $this->assertNotNull($response->json('post.cover'));
        Storage::disk('public')->assertExists($response->json('post.cover'));
        Storage::disk('public')->assertExists($response->json('post.images.0.path'));
        Storage::disk('public')->assertExists($response->json('post.images.1.path'));
    }

    private function fakeImage(string $filename = 'imagem.png'): UploadedFile
    {
        $png = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO8B9pQAAAAASUVORK5CYII='
        );

        return UploadedFile::fake()->createWithContent($filename, $png);
    }
}