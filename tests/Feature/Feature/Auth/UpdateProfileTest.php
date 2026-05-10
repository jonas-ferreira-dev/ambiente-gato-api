<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UpdateProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_update_profile(): void
    {
        $user = User::factory()->create([
            'name' => 'Jonas',
            'email' => 'jonas@example.com',
            'role' => 'user',
        ]);

        Sanctum::actingAs($user);

        $response = $this->putJson('/api/v1/me/profile', [
            'name' => 'Jonas Atualizado',
            'email' => 'jonas.atualizado@example.com',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('user.name', 'Jonas Atualizado')
            ->assertJsonPath('user.email', 'jonas.atualizado@example.com')
            ->assertJsonStructure([
                'message',
                'user' => [
                    'id',
                    'name',
                    'email',
                    'role',
                    'avatar_url',
                ],
            ]);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Jonas Atualizado',
            'email' => 'jonas.atualizado@example.com',
        ]);
    }

    public function test_guest_cannot_update_profile(): void
    {
        $response = $this->putJson('/api/v1/me/profile', [
            'name' => 'Jonas',
            'email' => 'jonas@example.com',
        ]);

        $response->assertUnauthorized();
    }
}