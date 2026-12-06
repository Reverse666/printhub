<?php

namespace Tests\Feature;

use App\Models\Order;
use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OrderPaymentRuleTest extends TestCase
{
    use RefreshDatabase;

    private function adminToken(): string
    {
        return JWT::encode([
            'sub' => 1,
            'name' => 'Admin',
            'role' => 'admin',
            'iat' => time(),
            'exp' => time() + 3600,
        ], config('app.jwt_secret'), 'HS256');
    }

    public function test_pesanan_belum_lunas_tidak_bisa_diambil(): void
    {
        $order = Order::create([
            'kode' => 'PRT-20261128-0001',
            'user_id' => 10,
            'nama_pelanggan' => 'Budi',
            'total' => 25000,
            'status' => 'selesai',
        ]);

        Http::fake([
            "*/internal/orders/{$order->id}/payment-status" => Http::response([
                'success' => true,
                'data' => ['payment_status' => 'belum_bayar'],
            ], 200),
        ]);

        $this->withToken($this->adminToken())
            ->patchJson("/api/orders/{$order->id}/status", ['status' => 'diambil'])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Pembayaran belum lunas');

        $this->assertEquals('selesai', $order->fresh()->status);
    }

    public function test_pesanan_lunas_bisa_diambil(): void
    {
        $order = Order::create([
            'kode' => 'PRT-20261128-0002',
            'user_id' => 10,
            'nama_pelanggan' => 'Budi',
            'total' => 25000,
            'status' => 'selesai',
        ]);

        Http::fake([
            "*/internal/orders/{$order->id}/payment-status" => Http::response([
                'success' => true,
                'data' => ['payment_status' => 'lunas'],
            ], 200),
        ]);

        $this->withToken($this->adminToken())
            ->patchJson("/api/orders/{$order->id}/status", ['status' => 'diambil'])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'diambil');
    }
}
