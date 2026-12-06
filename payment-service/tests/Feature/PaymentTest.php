<?php

namespace Tests\Feature;

use App\Models\Payment;
use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    private function makeToken(int $sub, string $role = 'pelanggan', string $name = 'Budi'): string
    {
        return JWT::encode([
            'sub' => $sub,
            'name' => $name,
            'role' => $role,
            'iat' => time(),
            'exp' => time() + 3600,
        ], config('app.jwt_secret'), 'HS256');
    }

    private function fakeOrder(int $orderId = 1, int $userId = 10, int $total = 25000, string $status = 'diterima'): void
    {
        Http::fake([
            '*/internal/orders/' . $orderId => Http::response([
                'success' => true,
                'message' => 'OK',
                'data' => [
                    'id' => $orderId,
                    'kode' => 'PRT-20261128-0001',
                    'user_id' => $userId,
                    'total' => $total,
                    'status' => $status,
                ],
            ], 200),
        ]);
    }

    public function test_alur_belum_bayar_menunggu_verifikasi_dan_lunas(): void
    {
        Storage::fake('local');
        $this->fakeOrder(1, 10, 25000, 'diterima');

        $pelangganToken = $this->makeToken(10, 'pelanggan');
        $adminToken = $this->makeToken(1, 'admin', 'Admin');

        // 1. Awal: belum_bayar
        $statusRes = $this->withHeader('X-Service-Key', config('app.internal_key'))
            ->getJson('/internal/orders/1/payment-status');
        $statusRes->assertStatus(200)->assertJsonPath('data.payment_status', 'belum_bayar');

        // 2. Pelanggan unggah bukti transfer
        $file = UploadedFile::fake()->image('bukti.jpg', 300, 300);
        $uploadRes = $this->withToken($pelangganToken)
            ->post('/api/orders/1/payments', [
                'jumlah' => 25000,
                'bukti' => $file,
            ]);
        $uploadRes->assertStatus(201)->assertJsonPath('data.status', 'menunggu');
        $paymentId = $uploadRes->json('data.id');

        // 3. Status menjadi menunggu_verifikasi
        $this->withHeader('X-Service-Key', config('app.internal_key'))
            ->getJson('/internal/orders/1/payment-status')
            ->assertStatus(200)
            ->assertJsonPath('data.payment_status', 'menunggu_verifikasi');

        // 4. Admin menerima pembayaran
        $verifyRes = $this->withToken($adminToken)
            ->patchJson("/api/payments/{$paymentId}", [
                'status' => 'diterima',
            ]);
        $verifyRes->assertStatus(200)->assertJsonPath('data.status', 'diterima');

        // 5. Status menjadi lunas
        $this->withHeader('X-Service-Key', config('app.internal_key'))
            ->getJson('/internal/orders/1/payment-status')
            ->assertStatus(200)
            ->assertJsonPath('data.payment_status', 'lunas');

        // 6. Pesanan sudah lunas tidak menerima pembayaran baru
        $this->withToken($pelangganToken)
            ->post('/api/orders/1/payments', [
                'jumlah' => 25000,
                'bukti' => UploadedFile::fake()->image('bukti2.jpg'),
            ])
            ->assertStatus(422);
    }

    public function test_penolakan_pembayaran_wajib_catatan_dan_bisa_upload_ulang(): void
    {
        Storage::fake('local');
        $this->fakeOrder(2, 10, 30000, 'diterima');

        $pelangganToken = $this->makeToken(10, 'pelanggan');
        $adminToken = $this->makeToken(1, 'admin', 'Admin');

        $uploadRes = $this->withToken($pelangganToken)
            ->post('/api/orders/2/payments', [
                'jumlah' => 30000,
                'bukti' => UploadedFile::fake()->image('blur.png'),
            ]);
        $paymentId = $uploadRes->json('data.id');

        // Tolak tanpa catatan_admin -> 422
        $this->withToken($adminToken)
            ->patchJson("/api/payments/{$paymentId}", ['status' => 'ditolak'])
            ->assertStatus(422);

        // Tolak dengan catatan_admin -> 200 & status kembali belum_bayar
        $this->withToken($adminToken)
            ->patchJson("/api/payments/{$paymentId}", [
                'status' => 'ditolak',
                'catatan_admin' => 'Foto buram',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'ditolak');

        $this->withHeader('X-Service-Key', config('app.internal_key'))
            ->getJson('/internal/orders/2/payment-status')
            ->assertStatus(200)
            ->assertJsonPath('data.payment_status', 'belum_bayar');

        // Pelanggan bisa unggah ulang
        $this->withToken($pelangganToken)
            ->post('/api/orders/2/payments', [
                'jumlah' => 30000,
                'bukti' => UploadedFile::fake()->image('jelas.png'),
            ])
            ->assertStatus(201);
    }

    public function test_pembayaran_tunai_admin_dan_laporan_pendapatan(): void
    {
        $this->fakeOrder(3, 10, 50000, 'selesai');
        $adminToken = $this->makeToken(1, 'admin', 'Admin');

        $this->withToken($adminToken)
            ->postJson('/api/orders/3/payments/tunai', [])
            ->assertStatus(201)
            ->assertJsonPath('data.metode', 'tunai')
            ->assertJsonPath('data.status', 'diterima');

        $today = now()->toDateString();
        $this->withToken($adminToken)
            ->getJson("/api/reports/income?from={$today}&to={$today}")
            ->assertStatus(200)
            ->assertJsonPath('data.total_pendapatan', 50000)
            ->assertJsonPath('data.jumlah_transaksi', 1);
    }

    public function test_validasi_kepemilikan_jumlah_dan_pesanan_dibatalkan(): void
    {
        Storage::fake('local');
        $this->fakeOrder(4, 10, 20000, 'diterima');

        // Bukan pemilik -> 403
        $otherToken = $this->makeToken(99, 'pelanggan', 'Orang Lain');
        $this->withToken($otherToken)
            ->post('/api/orders/4/payments', [
                'jumlah' => 20000,
                'bukti' => UploadedFile::fake()->image('bukti.jpg'),
            ])
            ->assertStatus(403);

        // Jumlah tidak sesuai -> 422
        $ownerToken = $this->makeToken(10, 'pelanggan');
        $this->withToken($ownerToken)
            ->post('/api/orders/4/payments', [
                'jumlah' => 15000,
                'bukti' => UploadedFile::fake()->image('bukti.jpg'),
            ])
            ->assertStatus(422);

        // Pesanan dibatalkan -> 422
        $this->fakeOrder(5, 10, 20000, 'dibatalkan');
        $this->withToken($ownerToken)
            ->post('/api/orders/5/payments', [
                'jumlah' => 20000,
                'bukti' => UploadedFile::fake()->image('bukti.jpg'),
            ])
            ->assertStatus(422);
    }
}
