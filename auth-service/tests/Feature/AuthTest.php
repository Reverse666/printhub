<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_register_returns_token_and_user(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Pelanggan Baru',
            'email' => 'pelangganbaru@example.com',
            'no_hp' => '08987654321',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'token',
                    'user' => ['id', 'name', 'email', 'no_hp', 'role'],
                ],
            ])
            ->assertJson([
                'success' => true,
                'data' => [
                    'user' => [
                        'email' => 'pelangganbaru@example.com',
                        'role' => 'pelanggan',
                    ],
                ],
            ]);
    }

    public function test_login_returns_token_and_user(): void
    {
        $response = $this->postJson('/api/login', [
            'email' => 'admin@printhub.test',
            'password' => 'password',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'token',
                    'user' => ['id', 'name', 'email', 'no_hp', 'role'],
                ],
            ])
            ->assertJson([
                'success' => true,
                'data' => [
                    'user' => [
                        'role' => 'admin',
                    ],
                ],
            ]);
    }

    public function test_me_without_token_returns_401(): void
    {
        $response = $this->getJson('/api/me');
        $response->assertStatus(401)
            ->assertJson([
                'success' => false,
            ]);
    }

    public function test_me_with_token_returns_profile(): void
    {
        $loginResponse = $this->postJson('/api/login', [
            'email' => 'budi@example.com',
            'password' => 'password',
        ]);

        $token = $loginResponse->json('data.token');

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/me');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'email' => 'budi@example.com',
                    'role' => 'pelanggan',
                ],
            ]);
    }

    public function test_users_forbidden_for_pelanggan(): void
    {
        $loginResponse = $this->postJson('/api/login', [
            'email' => 'budi@example.com',
            'password' => 'password',
        ]);

        $token = $loginResponse->json('data.token');

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/users');

        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
            ]);
    }

    public function test_users_allowed_for_admin(): void
    {
        $loginResponse = $this->postJson('/api/login', [
            'email' => 'admin@printhub.test',
            'password' => 'password',
        ]);

        $token = $loginResponse->json('data.token');

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/users');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);
    }

    public function test_internal_user_by_id(): void
    {
        $response = $this->withHeader('X-Service-Key', config('app.internal_key'))
            ->getJson('/internal/users/1');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => 1,
                    'role' => 'admin',
                ],
            ]);
    }
}
