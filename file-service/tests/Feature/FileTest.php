<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\OrderFile;
use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class FileTest extends TestCase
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

    private function makeMinimalPdf(): string
    {
        $obj1 = "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";
        $obj2 = "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n";
        $obj3 = "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] >>\nendobj\n";

        $header = "%PDF-1.4\n";
        $offset1 = strlen($header);
        $offset2 = $offset1 + strlen($obj1);
        $offset3 = $offset2 + strlen($obj2);
        $xrefOffset = $offset3 + strlen($obj3);

        $xref = "xref\n0 4\n"
            . "0000000000 65535 f \n"
            . sprintf("%010d 00000 n \n", $offset1)
            . sprintf("%010d 00000 n \n", $offset2)
            . sprintf("%010d 00000 n \n", $offset3);

        $trailer = "trailer\n<< /Size 4 /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF";

        return $header . $obj1 . $obj2 . $obj3 . $xref . $trailer;
    }

    public function test_upload_pdf_to_own_order_succeeds_and_is_private(): void
    {
        Storage::fake('local');

        Http::fake([
            '*/internal/orders/1' => Http::response([
                'success' => true,
                'data' => [
                    'id' => 1,
                    'kode' => 'PRT-20261125-0001',
                    'user_id' => 2,
                    'total' => 5000,
                    'status' => 'diterima',
                ],
            ], 200),
        ]);

        $token = $this->generateJwt(2, 'pelanggan', 'Budi');
        $pdfFile = UploadedFile::fake()->createWithContent('dokumen.pdf', $this->makeMinimalPdf());

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->post('/api/orders/1/files', [
                'file' => $pdfFile,
            ], ['Accept' => 'application/json']);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'order_id' => 1,
                    'user_id' => 2,
                    'nama_asli' => 'dokumen.pdf',
                    'jumlah_halaman' => 1,
                ],
            ]);

        $filePath = $response->json('data.file_path');
        Storage::disk('local')->assertExists($filePath);

        // Pastikan tidak bisa diakses lewat URL publik langsung (403 atau 404)
        $publicAttempt = $this->get('/storage/' . $filePath);
        $this->assertTrue(in_array($publicAttempt->status(), [403, 404]));
    }

    public function test_upload_image_sets_jumlah_halaman_null(): void
    {
        Storage::fake('local');

        Http::fake([
            '*/internal/orders/1' => Http::response([
                'success' => true,
                'data' => ['id' => 1, 'user_id' => 2, 'status' => 'diterima'],
            ], 200),
        ]);

        $token = $this->generateJwt(2, 'pelanggan');
        $img = UploadedFile::fake()->image('desain.png');

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->post('/api/orders/1/files', ['file' => $img], ['Accept' => 'application/json']);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'nama_asli' => 'desain.png',
                    'jumlah_halaman' => null,
                ],
            ]);
    }

    public function test_upload_to_other_users_order_returns_403(): void
    {
        Storage::fake('local');

        Http::fake([
            '*/internal/orders/1' => Http::response([
                'success' => true,
                'data' => ['id' => 1, 'user_id' => 2, 'status' => 'diterima'],
            ], 200),
        ]);

        $otherToken = $this->generateJwt(3, 'pelanggan', 'Siti');
        $img = UploadedFile::fake()->image('desain.jpg');

        $response = $this->withHeader('Authorization', 'Bearer ' . $otherToken)
            ->post('/api/orders/1/files', ['file' => $img], ['Accept' => 'application/json']);

        $response->assertStatus(403)
            ->assertJson(['success' => false]);

        $this->assertDatabaseCount('order_files', 0);
    }

    public function test_max_5_files_per_order_returns_422(): void
    {
        Storage::fake('local');

        Http::fake([
            '*/internal/orders/1' => Http::response([
                'success' => true,
                'data' => ['id' => 1, 'user_id' => 2, 'status' => 'diterima'],
            ], 200),
        ]);

        for ($i = 1; $i <= 5; $i++) {
            OrderFile::create([
                'order_id' => 1,
                'user_id' => 2,
                'nama_asli' => "file{$i}.png",
                'file_path' => "order_files/file{$i}.png",
                'mime' => 'image/png',
                'ukuran' => 1024,
            ]);
        }

        $token = $this->generateJwt(2, 'pelanggan');
        $img = UploadedFile::fake()->image('ke6.png');

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->post('/api/orders/1/files', ['file' => $img], ['Accept' => 'application/json']);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'Maksimal 5 file per pesanan.',
            ]);
    }

    public function test_order_service_down_returns_503(): void
    {
        Storage::fake('local');

        Http::fake([
            '*/internal/orders/1' => function () {
                throw new ConnectionException('Connection refused');
            },
        ]);

        $token = $this->generateJwt(2, 'pelanggan');
        $img = UploadedFile::fake()->image('desain.png');

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->post('/api/orders/1/files', ['file' => $img], ['Accept' => 'application/json']);

        $response->assertStatus(503)
            ->assertJson(['success' => false]);
    }

    public function test_download_file_allowed_for_owner_and_forbidden_for_other(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('order_files/test-uuid.png', 'fake-image-content');

        $file = OrderFile::create([
            'order_id' => 1,
            'user_id' => 2,
            'nama_asli' => 'desain.png',
            'file_path' => 'order_files/test-uuid.png',
            'mime' => 'image/png',
            'ukuran' => 18,
        ]);

        $ownerToken = $this->generateJwt(2, 'pelanggan');
        $otherToken = $this->generateJwt(3, 'pelanggan');

        $this->withHeader('Authorization', 'Bearer ' . $otherToken)
            ->getJson("/api/files/{$file->id}/download")
            ->assertStatus(403);

        $this->withHeader('Authorization', 'Bearer ' . $ownerToken)
            ->get("/api/files/{$file->id}/download")
            ->assertStatus(200);
    }

    public function test_delete_file_only_allowed_when_order_diterima(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('order_files/delete-me.png', 'content');

        $file = OrderFile::create([
            'order_id' => 1,
            'user_id' => 2,
            'nama_asli' => 'delete-me.png',
            'file_path' => 'order_files/delete-me.png',
            'mime' => 'image/png',
            'ukuran' => 7,
        ]);

        $ownerToken = $this->generateJwt(2, 'pelanggan');

        // Panggilan 1: status dicetak (422), Panggilan 2: status diterima (200)
        Http::fake([
            '*/internal/orders/1' => Http::sequence()
                ->push(['success' => true, 'data' => ['id' => 1, 'user_id' => 2, 'status' => 'dicetak']], 200)
                ->push(['success' => true, 'data' => ['id' => 1, 'user_id' => 2, 'status' => 'diterima']], 200),
        ]);

        $this->withHeader('Authorization', 'Bearer ' . $ownerToken)
            ->deleteJson("/api/files/{$file->id}")
            ->assertStatus(422);

        $this->withHeader('Authorization', 'Bearer ' . $ownerToken)
            ->deleteJson("/api/files/{$file->id}")
            ->assertStatus(200);

        $this->assertDatabaseCount('order_files', 0);
        Storage::disk('local')->assertMissing('order_files/delete-me.png');
    }
}
