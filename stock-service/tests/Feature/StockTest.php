<?php

namespace Tests\Feature;

use App\Models\Stock;
use App\Models\StockMovement;
use Database\Seeders\StockSeeder;
use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockTest extends TestCase
{
    use RefreshDatabase;

    private function makeToken(string $role = 'admin'): string
    {
        return JWT::encode([
            'sub' => 1,
            'name' => $role === 'admin' ? 'Admin' : 'Pelanggan',
            'role' => $role,
            'iat' => time(),
            'exp' => time() + 3600,
        ], config('app.jwt_secret'), 'HS256');
    }

    public function test_seeder_restock_menipis_dan_riwayat(): void
    {
        $this->seed(StockSeeder::class);

        // Pelanggan ditolak 403
        $this->withToken($this->makeToken('pelanggan'))
            ->getJson('/api/stocks')
            ->assertStatus(403);

        // Admin bisa lihat daftar stok
        $this->withToken($this->makeToken('admin'))
            ->getJson('/api/stocks')
            ->assertStatus(200)
            ->assertJsonCount(7, 'data');

        // Buat stok di bawah batas minimum lalu cek /api/stocks/menipis
        $vinyl = Stock::where('bahan', 'vinyl_banner')->first();
        $vinyl->update(['jumlah' => 4]);

        $this->withToken($this->makeToken('admin'))
            ->getJson('/api/stocks/menipis')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.bahan', 'vinyl_banner');

        // Restock menambah jumlah dan mencatat movement masuk
        $this->withToken($this->makeToken('admin'))
            ->postJson("/api/stocks/{$vinyl->id}/masuk", [
                'jumlah' => 10,
                'keterangan' => 'Kulakan supplier',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.jumlah', 14);

        $this->withToken($this->makeToken('admin'))
            ->getJson("/api/stocks/{$vinyl->id}/movements")
            ->assertStatus(200)
            ->assertJsonPath('data.movements.0.tipe', 'masuk')
            ->assertJsonPath('data.movements.0.jumlah', 10);
    }

    public function test_consume_atomik_dan_idempoten(): void
    {
        $this->seed(StockSeeder::class);

        // Tanpa internal key -> 401
        $this->postJson('/internal/stock/consume', [
            'order_id' => 1,
            'items' => [['bahan' => 'kertas_a4', 'jumlah' => 10]],
        ])->assertStatus(401);

        // Atomik: kertas_a4 cukup (5000), vinyl_banner kurang (butuh 100, tersedia 50) -> 422, kertas_a4 tidak berkurang
        $this->withHeader('X-Service-Key', config('app.internal_key'))
            ->postJson('/internal/stock/consume', [
                'order_id' => 101,
                'items' => [
                    ['bahan' => 'kertas_a4', 'jumlah' => 10],
                    ['bahan' => 'vinyl_banner', 'jumlah' => 100],
                ],
            ])
            ->assertStatus(422)
            ->assertSee('vinyl_banner');

        $this->assertEquals(5000, Stock::where('bahan', 'kertas_a4')->first()->jumlah);
        $this->assertEquals(50, Stock::where('bahan', 'vinyl_banner')->first()->jumlah);
        $this->assertEquals(0, StockMovement::where('order_id', 101)->count());

        // Consume berhasil -> stok berkurang & movement tercatat
        $this->withHeader('X-Service-Key', config('app.internal_key'))
            ->postJson('/internal/stock/consume', [
                'order_id' => 102,
                'items' => [
                    ['bahan' => 'kertas_a4', 'jumlah' => 25],
                    ['bahan' => 'kertas_a4', 'jumlah' => 15],
                ],
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.idempotent', false);

        $this->assertEquals(4960, Stock::where('bahan', 'kertas_a4')->first()->jumlah);

        // Panggilan ganda untuk order_id 102 -> idempoten, tidak mengurangi dua kali
        $this->withHeader('X-Service-Key', config('app.internal_key'))
            ->postJson('/internal/stock/consume', [
                'order_id' => 102,
                'items' => [
                    ['bahan' => 'kertas_a4', 'jumlah' => 40],
                ],
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.idempotent', true);

        $this->assertEquals(4960, Stock::where('bahan', 'kertas_a4')->first()->jumlah);
    }
}
