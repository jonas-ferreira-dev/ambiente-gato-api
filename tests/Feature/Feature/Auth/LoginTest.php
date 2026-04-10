<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_login(): void
    {
        User::factory()->create([
            'name' => 'Jonas Ferreira',
            'email' => 'jonas@example.com',
            'password' => '12345678',
            'role' => 'user',
        ]);

        $response = $this->postJson('/api/v1/login', [
            'email' => 'jonas@example.com',
            'password' => '12345678',
            'device_name' => 'phpunit',
        ]);

        $response
            ->assertOk()
            ->assertJsonStructure([
                'message',
                'token',
                'token_type',
                'user' => [
                    'id',
                    'name',
                    'email',
                    'role',
                    'created_at',
                    'updated_at',
                ],
            ]);
    }

    public function test_login_fails_with_invalid_credentials(): void
    {
        User::factory()->create([
            'email' => 'jonas@example.com',
            'password' => '12345678',
        ]);

        $response = $this->postJson('/api/v1/login', [
            'email' => 'jonas@example.com',
            'password' => 'senha-errada',
            'device_name' => 'phpunit',
        ]);

        $response
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }
}