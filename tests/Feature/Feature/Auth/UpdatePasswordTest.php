<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UpdatePasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_update_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('senha-antiga'),
        ]);

        Sanctum::actingAs($user);

        $response = $this->putJson('/api/v1/me/password', [
            'current_password' => 'senha-antiga',
            'password' => 'nova-senha-segura',
            'password_confirmation' => 'nova-senha-segura',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('message', 'Senha atualizada com sucesso.');

        $user->refresh();

        $this->assertTrue(Hash::check('nova-senha-segura', $user->password));
    }

    public function test_password_update_fails_with_wrong_current_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('senha-correta'),
        ]);

        Sanctum::actingAs($user);

        $response = $this->putJson('/api/v1/me/password', [
            'current_password' => 'senha-errada',
            'password' => 'nova-senha-segura',
            'password_confirmation' => 'nova-senha-segura',
        ]);

        $response
            ->assertStatus(422)
            ->assertJsonValidationErrors(['current_password']);
    }

    public function test_password_confirmation_is_required(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('senha-antiga'),
        ]);

        Sanctum::actingAs($user);

        $response = $this->putJson('/api/v1/me/password', [
            'current_password' => 'senha-antiga',
            'password' => 'nova-senha-segura',
            'password_confirmation' => 'diferente',
        ]);

        $response
            ->assertStatus(422)
            ->assertJsonValidationErrors(['password']);
    }
}