<?php

namespace Tests\Feature;

use App\Models\Order;
use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OrderStockRuleTest extends TestCase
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

    private function createOrderWithItem(): Order
    {
        $order = Order::create([
            'kode' => 'PRT-20261128-0099',
            'user_id' => 10,
            'nama_pelanggan' => 'Budi',
            'total' => 5000,
            'status' => 'diterima',
        ]);

        $order->items()->create([
            'product_id' => 1,
            'nama_produk' => 'Cetak Dokumen',
            'spesifikasi' => ['ukuran' => 'A4', 'warna' => 'bw', 'bolak_balik' => false, 'jumlah' => 10, 'salinan' => 1],
            'kuantitas' => 10,
            'harga_per_satuan' => 500,
            'subtotal' => 5000,
            'bahan' => 'kertas_a4',
            'kebutuhan_bahan' => 10,
        ]);

        return $order;
    }

    public function test_stok_kurang_menolak_transisi_dicetak_dan_meneruskan_pesan(): void
    {
        $order = $this->createOrderWithItem();

        Http::fake([
            '*/internal/stock/consume' => Http::response([
                'success' => false,
                'message' => 'Stok Kertas HVS A4 (kertas_a4) tidak cukup',
            ], 422),
        ]);

        $this->withToken($this->adminToken())
            ->patchJson("/api/orders/{$order->id}/status", ['status' => 'dicetak'])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Stok Kertas HVS A4 (kertas_a4) tidak cukup');

        $this->assertEquals('diterima', $order->fresh()->status);
    }

    public function test_stok_cukup_berhasil_mengubah_status_ke_dicetak(): void
    {
        $order = $this->createOrderWithItem();

        Http::fake([
            '*/internal/stock/consume' => Http::response([
                'success' => true,
                'message' => 'Stok berhasil dikurangi.',
                'data' => ['order_id' => $order->id, 'idempotent' => false],
            ], 200),
        ]);

        $this->withToken($this->adminToken())
            ->patchJson("/api/orders/{$order->id}/status", ['status' => 'dicetak'])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'dicetak');
    }
}
