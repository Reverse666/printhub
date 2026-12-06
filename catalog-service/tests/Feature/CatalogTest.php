<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Product;
use App\Models\PriceOption;
use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\RefreshDatabase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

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

    public function test_price_calculator_spec_example_success(): void
    {
        // Contoh SPEC: A4 bw, 5 halaman, bolak-balik, 2 salinan = 6 lembar x 500 = Rp3.000
        $token = $this->generateJwt(2, 'pelanggan');

        $dokumen = Product::where('jenis', 'dokumen')->first();

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/price/calculate', [
                'product_id' => $dokumen->id,
                'ukuran' => 'A4',
                'warna' => 'bw',
                'bolak_balik' => true,
                'jumlah' => 5,
                'salinan' => 2,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'product_id' => $dokumen->id,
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
            ]);
    }

    public function test_price_calculator_invalid_combination_returns_422(): void
    {
        $token = $this->generateJwt(2, 'pelanggan');

        $dokumen = Product::where('jenis', 'dokumen')->first();

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/price/calculate', [
                'product_id' => $dokumen->id,
                'ukuran' => 'B5', // Tidak ada opsi B5
                'warna' => 'bw',
                'jumlah' => 1,
            ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
            ]);
    }

    public function test_price_calculator_inactive_product_returns_422(): void
    {
        $token = $this->generateJwt(2, 'pelanggan');

        $dokumen = Product::where('jenis', 'dokumen')->first();
        $dokumen->update(['aktif' => false]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/price/calculate', [
                'product_id' => $dokumen->id,
                'ukuran' => 'A4',
                'warna' => 'bw',
                'jumlah' => 1,
            ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
            ]);
    }

    public function test_internal_price_calculate_with_service_key(): void
    {
        $dokumen = Product::where('jenis', 'dokumen')->first();

        $response = $this->withHeader('X-Service-Key', config('app.internal_key'))
            ->postJson('/internal/price/calculate', [
                'product_id' => $dokumen->id,
                'ukuran' => 'A4',
                'warna' => 'warna',
                'bolak_balik' => false,
                'jumlah' => 10,
                'salinan' => 1,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'kuantitas' => 10,
                    'subtotal' => 15000,
                ],
            ]);
    }

    public function test_get_products_list(): void
    {
        $token = $this->generateJwt(2, 'pelanggan');

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/products');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    '*' => [
                        'id',
                        'nama',
                        'jenis',
                        'satuan',
                        'price_options',
                    ],
                ],
            ]);
    }

    public function test_admin_can_create_product(): void
    {
        $adminToken = $this->generateJwt(1, 'admin');

        $response = $this->withHeader('Authorization', 'Bearer ' . $adminToken)
            ->postJson('/api/products', [
                'nama' => 'Brosur Lipat',
                'jenis' => 'dokumen',
                'satuan' => 'lembar',
                'deskripsi' => 'Brosur lipat promosi',
                'aktif' => true,
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'nama' => 'Brosur Lipat',
                ],
            ]);
    }

    public function test_customer_forbidden_to_create_product(): void
    {
        $pelangganToken = $this->generateJwt(2, 'pelanggan');

        $response = $this->withHeader('Authorization', 'Bearer ' . $pelangganToken)
            ->postJson('/api/products', [
                'nama' => 'Brosur Lipat',
                'jenis' => 'dokumen',
                'satuan' => 'lembar',
            ]);

        $response->assertStatus(403);
    }
}
