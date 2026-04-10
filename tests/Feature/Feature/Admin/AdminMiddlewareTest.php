<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    public function test_common_user_cannot_access_admin_routes(): void
    {
        $user = User::factory()->create([
            'role' => 'user',
        ]);

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/admin/posts', [
            'title' => 'Post teste',
            'slug' => 'post-teste',
            'content' => 'Conteudo do post',
            'status' => 'draft',
        ]);

        $response
            ->assertForbidden()
            ->assertJson([
                'message' => 'Acesso restrito a administradores.',
            ]);
    }
}