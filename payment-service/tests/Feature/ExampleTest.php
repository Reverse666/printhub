<?php

namespace Tests\Feature;

use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_service_mati_mengembalikan_503(): void
    {
        Storage::fake('local');
        Http::fake([
            '*' => Http::response(null, 503),
        ]);

        $token = JWT::encode([
            'sub' => 10,
            'name' => 'Budi',
            'role' => 'pelanggan',
            'iat' => time(),
            'exp' => time() + 3600,
        ], config('app.jwt_secret'), 'HS256');

        $this->withToken($token)
            ->post('/api/orders/1/payments', [
                'jumlah' => 25000,
                'bukti' => UploadedFile::fake()->image('bukti.jpg'),
            ])
            ->assertStatus(503);
    }
}
