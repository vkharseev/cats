<?php

namespace Tests\Feature;

use App\Models\User;

class ApiLoginTest extends CatTestCase
{
    public function test_login_returns_a_sanctum_token(): void
    {
        $user = User::factory()->create([
            'email' => 'login@example.com',
            'password' => 'password',
            'is_admin' => false,
        ]);

        $response = $this->postJson('/api/v1/login', [
            'email' => 'login@example.com',
            'password' => 'password',
        ])
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonStructure(['status', 'data' => ['token']]);

        $token = $response->json('data.token');

        $this->assertIsString($token);
        $this->assertSame(1, $user->tokens()->count());

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/cats')
            ->assertOk();
    }

    public function test_login_rejects_a_wrong_password(): void
    {
        User::factory()->create([
            'email' => 'login@example.com',
            'password' => 'password',
        ]);

        $this->postJson('/api/v1/login', [
            'email' => 'login@example.com',
            'password' => 'wrong-password',
        ])
            ->assertUnauthorized()
            ->assertJsonPath('status', false)
            ->assertJsonPath('data.token', '');
    }

    public function test_login_rejects_an_unknown_email(): void
    {
        $this->postJson('/api/v1/login', [
            'email' => 'unknown@example.com',
            'password' => 'password',
        ])
            ->assertUnauthorized()
            ->assertJsonPath('status', false)
            ->assertJsonPath('data.token', '');
    }

    public function test_login_validates_required_fields(): void
    {
        $this->postJson('/api/v1/login', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);
    }
}
