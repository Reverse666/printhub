<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Order;
use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    private function generateJwt(int $sub, string $role, string $name = 'User Test'): string
    {
        $payload = [
            'sub' => $sub,
            'name' => $name,
            'role' => $role,
            'iat' => time(),
            'exp' => time() + 3600,
        ];

        return JWT::encode($payload, config('app.jwt_secret'), 'HS256');
    }

    public function test_create_order_with_price_from_catalog_service(): void
    {
        // Mock respon catalog-service
        Http::fake([
            '*/internal/price/calculate' => Http::response([
                'success' => true,
                'message' => 'OK',
                'data' => [
                    'product_id' => 1,
                    'nama_produk' => 'Cetak Dokumen',
                    'ukuran' => 'A4',
                    'warna' => 'bw',
                    'satuan' => 'lembar',
                    'harga_per_satuan' => 500,
                    'kuantitas' => 6,
                    'subtotal' => 3000,
                    'bahan' => 'kertas_a4',
                    'kebutuhan_bahan' => 6.0,
                ],
            ], 200),
        ]);

        $token = $this->generateJwt(2, 'pelanggan', 'Budi Santoso');

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/orders', [
                'items' => [
                    [
                        'product_id' => 1,
                        'ukuran' => 'A4',
                        'warna' => 'bw',
                        'bolak_balik' => true,
                        'jumlah' => 5,
                        'salinan' => 2,
                    ],
                ],
                'catatan' => 'Tolong dijilid rapi',
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'user_id' => 2,
                    'nama_pelanggan' => 'Budi Santoso',
                    'total' => 3000,
                    'status' => 'diterima',
                    'catatan' => 'Tolong dijilid rapi',
                    'items' => [
                        [
                            'product_id' => 1,
                            'nama_produk' => 'Cetak Dokumen',
                            'kuantitas' => 6,
                            'harga_per_satuan' => 500,
                            'subtotal' => 3000,
                            'bahan' => 'kertas_a4',
                        ],
                    ],
                ],
            ]);

        $this->assertDatabaseHas('orders', [
            'user_id' => 2,
            'total' => 3000,
            'status' => 'diterima',
        ]);
    }

    public function test_catalog_service_down_returns_503_and_no_order_saved(): void
    {
        // Simulasikan catalog-service down (Connection Exception / 500)
        Http::fake([
            '*/internal/price/calculate' => function () {
                throw new \Illuminate\Http\Client\ConnectionException('Connection refused');
            },
        ]);

        $token = $this->generateJwt(2, 'pelanggan', 'Budi Santoso');

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/orders', [
                'items' => [
                    [
                        'product_id' => 1,
                        'ukuran' => 'A4',
                        'warna' => 'bw',
                        'jumlah' => 1,
                    ],
                ],
            ]);

        $response->assertStatus(503)
            ->assertJson([
                'success' => false,
                'message' => 'Layanan katalog tidak tersedia',
            ]);

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
    }

    public function test_customer_cannot_view_other_customers_order(): void
    {
        $orderMilikuBudi = Order::create([
            'kode' => 'PRT-20241117-0001',
            'user_id' => 2, // Budi
            'nama_pelanggan' => 'Budi Santoso',
            'total' => 5000,
            'status' => 'diterima',
        ]);

        // Token Siti (user_id = 3)
        $sitiToken = $this->generateJwt(3, 'pelanggan', 'Siti Rahayu');

        $response = $this->withHeader('Authorization', 'Bearer ' . $sitiToken)
            ->getJson('/api/orders/' . $orderMilikuBudi->id);

        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
                'message' => 'Akses ditolak. Bukan pemilik pesanan.',
            ]);
    }

    public function test_customer_only_lists_own_orders(): void
    {
        Order::create([
            'kode' => 'PRT-20241117-0001',
            'user_id' => 2, // Budi
            'nama_pelanggan' => 'Budi Santoso',
            'total' => 5000,
            'status' => 'diterima',
        ]);

        Order::create([
            'kode' => 'PRT-20241117-0002',
            'user_id' => 3, // Siti
            'nama_pelanggan' => 'Siti Rahayu',
            'total' => 10000,
            'status' => 'diterima',
        ]);

        // Budi login
        $budiToken = $this->generateJwt(2, 'pelanggan', 'Budi Santoso');
        $response = $this->withHeader('Authorization', 'Bearer ' . $budiToken)
            ->getJson('/api/orders');

        $response->assertStatus(200);
        $this->assertCount(1, $response->json('data'));
        $this->assertEquals(2, $response->json('data.0.user_id'));
    }

    public function test_invalid_status_transition_returns_422(): void
    {
        $order = Order::create([
            'kode' => 'PRT-20241117-0001',
            'user_id' => 2,
            'nama_pelanggan' => 'Budi Santoso',
            'total' => 5000,
            'status' => 'diterima',
        ]);

        $adminToken = $this->generateJwt(1, 'admin');

        // Transisi terlarang: diterima langsung ke selesai
        $response = $this->withHeader('Authorization', 'Bearer ' . $adminToken)
            ->patchJson("/api/orders/{$order->id}/status", [
                'status' => 'selesai',
            ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
            ]);

        // Status di DB tetap 'diterima'
        $this->assertEquals('diterima', $order->fresh()->status);
    }

    public function test_valid_status_transition_diterima_to_dicetak(): void
    {
        Http::fake([
            '*/internal/stock/consume' => Http::response([
                'success' => true,
                'message' => 'Stok berhasil dikurangi.',
            ], 200),
        ]);

        $order = Order::create([
            'kode' => 'PRT-20241117-0001',
            'user_id' => 2,
            'nama_pelanggan' => 'Budi Santoso',
            'total' => 5000,
            'status' => 'diterima',
        ]);

        $adminToken = $this->generateJwt(1, 'admin');

        $response = $this->withHeader('Authorization', 'Bearer ' . $adminToken)
            ->patchJson("/api/orders/{$order->id}/status", [
                'status' => 'dicetak',
                'estimasi_selesai' => now()->addHours(2)->toDateTimeString(),
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'status' => 'dicetak',
                ],
            ]);

        $this->assertEquals('dicetak', $order->fresh()->status);
    }

    public function test_customer_can_cancel_order_when_status_is_diterima(): void
    {
        $order = Order::create([
            'kode' => 'PRT-20241117-0001',
            'user_id' => 2,
            'nama_pelanggan' => 'Budi Santoso',
            'total' => 5000,
            'status' => 'diterima',
        ]);

        $budiToken = $this->generateJwt(2, 'pelanggan', 'Budi Santoso');

        $response = $this->withHeader('Authorization', 'Bearer ' . $budiToken)
            ->patchJson("/api/orders/{$order->id}/batal");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'status' => 'dibatalkan',
                ],
            ]);

        $this->assertEquals('dibatalkan', $order->fresh()->status);
    }

    public function test_cannot_cancel_order_after_printed(): void
    {
        $order = Order::create([
            'kode' => 'PRT-20241117-0001',
            'user_id' => 2,
            'nama_pelanggan' => 'Budi Santoso',
            'total' => 5000,
            'status' => 'dicetak',
        ]);

        $budiToken = $this->generateJwt(2, 'pelanggan', 'Budi Santoso');

        $response = $this->withHeader('Authorization', 'Bearer ' . $budiToken)
            ->patchJson("/api/orders/{$order->id}/batal");

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
            ]);

        $this->assertEquals('dicetak', $order->fresh()->status);
    }

    public function test_internal_order_endpoint(): void
    {
        $order = Order::create([
            'kode' => 'PRT-20241117-0001',
            'user_id' => 2,
            'nama_pelanggan' => 'Budi Santoso',
            'total' => 5000,
            'status' => 'diterima',
        ]);

        $response = $this->withHeader('X-Service-Key', config('app.internal_key'))
            ->getJson("/internal/orders/{$order->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $order->id,
                    'kode' => 'PRT-20241117-0001',
                    'user_id' => 2,
                    'total' => 5000,
                    'status' => 'diterima',
                ],
            ]);
    }
}
