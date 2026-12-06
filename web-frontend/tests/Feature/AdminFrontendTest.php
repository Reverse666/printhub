<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminFrontendTest extends TestCase
{
    private function adminSession(): array
    {
        return [
            'jwt_token' => 'fake-admin-jwt',
            'user' => ['id' => 1, 'name' => 'Admin PrintHub', 'role' => 'admin'],
        ];
    }

    private function customerSession(): array
    {
        return [
            'jwt_token' => 'fake-user-jwt',
            'user' => ['id' => 2, 'name' => 'Budi', 'role' => 'pelanggan'],
        ];
    }

    public function test_pelanggan_ditolak_masuk_halaman_admin(): void
    {
        $this->withSession($this->customerSession())
            ->get('/admin/dashboard')
            ->assertRedirect(route('catalog.index'))
            ->assertSessionHas('error');
    }

    public function test_halaman_admin_dashboard_pesanan_pembayaran_katalog_dan_stok_dapat_diakses(): void
    {
        Http::fake([
            '*/api/orders*' => Http::response(['success' => true, 'data' => []], 200),
            '*/api/reports/income*' => Http::response(['success' => true, 'data' => ['total_pendapatan' => 150000, 'jumlah_transaksi' => 3]], 200),
            '*/api/payments*' => Http::response(['success' => true, 'data' => []], 200),
            '*/api/stocks/menipis' => Http::response(['success' => true, 'data' => []], 200),
            '*/api/stocks' => Http::response(['success' => true, 'data' => []], 200),
            '*/api/products' => Http::response(['success' => true, 'data' => []], 200),
        ]);

        $session = $this->adminSession();

        $this->withSession($session)->get('/admin/dashboard')->assertStatus(200)->assertSee('Rp150.000');
        $this->withSession($session)->get('/admin/pesanan')->assertStatus(200);
        $this->withSession($session)->get('/admin/pembayaran')->assertStatus(200);
        $this->withSession($session)->get('/admin/katalog')->assertStatus(200);
        $this->withSession($session)->get('/admin/stok')->assertStatus(200);
    }

    public function test_admin_dapat_verifikasi_pembayaran_dan_restock(): void
    {
        Http::fake([
            '*/api/payments/5' => Http::response(['success' => true, 'message' => 'Pembayaran berhasil diterima.'], 200),
            '*/api/stocks/2/masuk' => Http::response(['success' => true, 'message' => 'Stok berhasil ditambahkan.'], 200),
        ]);

        $session = $this->adminSession();

        $this->withSession($session)
            ->patch('/admin/pembayaran/5', ['status' => 'diterima'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->withSession($session)
            ->post('/admin/stok/2/masuk', ['jumlah' => 50, 'keterangan' => 'Restock'])
            ->assertRedirect()
            ->assertSessionHas('success');
    }
}
