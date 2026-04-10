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

    public function test_admin_can_create_post_with_images(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/v1/admin/posts', [
            'title' => 'Meu primeiro post',
            'slug' => 'meu-primeiro-post',
            'excerpt' => 'Resumo do post',
            'content' => 'Conteúdo completo do post',
            'status' => 'published',
            'cover_index' => 1,
            'images' => [
                UploadedFile::fake()->image('foto-1.jpg'),
                UploadedFile::fake()->image('foto-2.png'),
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

        $this->assertDatabaseCount('post_images', 2);

        Storage::disk('public')->assertExists($response->json('post.images.0.path'));
        Storage::disk('public')->assertExists($response->json('post.images.1.path'));
    }
}