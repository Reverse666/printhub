<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

class FrontendTest extends TestCase
{
    public function test_login_page_is_accessible(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('Masuk');
    }

    public function test_register_page_is_accessible(): void
    {
        $response = $this->get('/register');
        $response->assertStatus(200);
        $response->assertSee('Daftar Akun');
    }

    public function test_guest_redirected_to_login(): void
    {
        $response = $this->get('/katalog');
        $response->assertRedirect('/login');

        $response = $this->get('/pesanan');
        $response->assertRedirect('/login');
    }

    public function test_login_successful_redirects_to_catalog(): void
    {
        Http::fake([
            '*/api/login' => Http::response([
                'success' => true,
                'message' => 'Login berhasil',
                'data' => [
                    'token' => 'dummy-jwt-token-for-test',
                    'user' => [
                        'id' => 2,
                        'name' => 'Budi Santoso',
                        'email' => 'budi@example.com',
                        'role' => 'pelanggan',
                    ],
                ],
            ], 200),
        ]);

        $response = $this->post('/login', [
            'email' => 'budi@example.com',
            'password' => 'password',
        ]);

        $response->assertRedirect('/katalog');
        $this->assertEquals('dummy-jwt-token-for-test', session('jwt_token'));
        $this->assertEquals('Budi Santoso', session('user.name'));
    }

    public function test_catalog_page_displays_products(): void
    {
        Http::fake([
            '*/api/products' => Http::response([
                'success' => true,
                'message' => 'OK',
                'data' => [
                    [
                        'id' => 1,
                        'nama' => 'Cetak Dokumen',
                        'satuan' => 'lembar',
                        'deskripsi' => 'Cetak dokumen A4/F4',
                        'price_options' => [
                            [
                                'id' => 1,
                                'ukuran' => 'A4',
                                'warna' => 'bw',
                                'harga_per_satuan' => 500,
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $response = $this->withSession(['jwt_token' => 'dummy-token'])
            ->get('/katalog');

        $response->assertStatus(200);
        $response->assertSee('Cetak Dokumen');
        $response->assertSee('500');
    }

    public function test_order_calculate_endpoint_proxies_to_catalog_service(): void
    {
        Http::fake([
            '*/api/price/calculate' => Http::response([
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

        $response = $this->withSession(['jwt_token' => 'dummy-token'])
            ->postJson('/pesanan/hitung-harga', [
                'product_id' => 1,
                'ukuran' => 'A4',
                'warna' => 'bw',
                'bolak_balik' => true,
                'jumlah' => 5,
                'salinan' => 2,
            ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'data' => [
                'subtotal' => 3000,
                'kuantitas' => 6,
            ],
        ]);
    }

    public function test_order_store_creates_order_and_redirects_to_show(): void
    {
        Http::fake([
            '*/api/orders' => Http::response([
                'success' => true,
                'message' => 'Pesanan berhasil dibuat',
                'data' => [
                    'id' => 10,
                    'kode' => 'PRT-20241117-0010',
                    'total' => 3000,
                    'status' => 'diterima',
                ],
            ], 201),
        ]);

        $response = $this->withSession(['jwt_token' => 'dummy-token'])
            ->post('/pesanan', [
                'items' => [
                    [
                        'product_id' => 1,
                        'ukuran' => 'A4',
                        'warna' => 'bw',
                        'jumlah' => 5,
                    ],
                ],
            ]);

        $response->assertRedirect('/pesanan/10');
    }

    public function test_orders_index_lists_customer_orders(): void
    {
        Http::fake([
            '*/api/orders' => Http::response([
                'success' => true,
                'message' => 'OK',
                'data' => [
                    [
                        'id' => 1,
                        'kode' => 'PRT-20241117-0001',
                        'total' => 3000,
                        'status' => 'diterima',
                        'created_at' => now()->toDateTimeString(),
                        'items' => [],
                    ],
                ],
            ], 200),
        ]);

        $response = $this->withSession(['jwt_token' => 'dummy-token'])
            ->get('/pesanan');

        $response->assertStatus(200);
        $response->assertSee('PRT-20241117-0001');
    }

    public function test_logout_clears_session(): void
    {
        $response = $this->withSession([
            'jwt_token' => 'dummy-token',
            'user' => ['name' => 'Budi'],
        ])->post('/logout');

        $response->assertRedirect('/login');
        $this->assertFalse(session()->has('jwt_token'));
    }

    public function test_order_show_displays_files_and_upload_form(): void
    {
        Http::fake([
            '*/api/orders/1' => Http::response([
                'success' => true,
                'data' => [
                    'id' => 1,
                    'kode' => 'PRT-20261125-0001',
                    'total' => 5000,
                    'status' => 'diterima',
                    'created_at' => now()->toDateTimeString(),
                    'items' => [],
                ],
            ], 200),
            '*/api/orders/1/files' => Http::response([
                'success' => true,
                'data' => [
                    [
                        'id' => 7,
                        'nama_asli' => 'skripsi.pdf',
                        'ukuran' => 204800,
                        'jumlah_halaman' => 12,
                    ],
                ],
            ], 200),
        ]);

        $response = $this->withSession(['jwt_token' => 'dummy-token'])
            ->get('/pesanan/1');

        $response->assertStatus(200);
        $response->assertSee('skripsi.pdf');
        $response->assertSee('12 halaman');
        $response->assertSee('Unggah File');
    }

    public function test_upload_file_to_order_proxies_to_file_service(): void
    {
        Http::fake([
            '*/api/orders/1/files' => Http::response([
                'success' => true,
                'message' => 'File berhasil diunggah',
                'data' => ['id' => 8],
            ], 201),
        ]);

        $file = UploadedFile::fake()->create('lampiran.pdf', 100, 'application/pdf');

        $response = $this->withSession(['jwt_token' => 'dummy-token'])
            ->post('/pesanan/1/files', [
                'file' => $file,
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success', 'File berhasil diunggah.');
    }
}
