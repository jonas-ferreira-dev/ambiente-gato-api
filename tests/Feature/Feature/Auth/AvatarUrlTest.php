<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AvatarUrlTest extends TestCase
{
    use RefreshDatabase;

    public function test_me_response_includes_avatar_url(): void
    {
        $user = User::factory()->create([
            'role' => 'user',
            'avatar_path' => null,
        ]);

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/me');

        $response
            ->assertOk()
            ->assertJsonStructure([
                'user' => [
                    'id',
                    'name',
                    'email',
                    'role',
                    'avatar_url',
                ],
            ]);

        $this->assertNotEmpty($response->json('user.avatar_url'));
    }

    public function test_admin_me_response_includes_admin_default_avatar_url(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'avatar_path' => null,
        ]);

        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/v1/me');

        $response
            ->assertOk()
            ->assertJsonStructure([
                'user' => [
                    'id',
                    'name',
                    'email',
                    'role',
                    'avatar_url',
                ],
            ]);

        $this->assertNotEmpty($response->json('user.avatar_url'));
    }
}