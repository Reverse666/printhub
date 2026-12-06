<?php

namespace App\Http\Controllers;

use App\Http\Requests\UploadFileRequest;
use App\Models\OrderFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Smalot\PdfParser\Parser;

class FileController extends Controller
{
    /**
     * Ambil data pesanan dari order-service untuk verifikasi kepemilikan & status
     */
    private function fetchOrder(int|string $orderId): array
    {
        $orderUrl = rtrim(config('app.services.order'), '/');

        try {
            $response = Http::timeout(5)
                ->withHeaders([
                    'X-Service-Key' => config('app.internal_key'),
                    'Accept' => 'application/json',
                ])
                ->get("{$orderUrl}/internal/orders/{$orderId}");

            if ($response->status() === 404) {
                return ['error' => true, 'status' => 404, 'message' => 'Pesanan tidak ditemukan'];
            }

            if (!$response->successful()) {
                return ['error' => true, 'status' => 503, 'message' => 'Layanan pesanan tidak tersedia'];
            }

            return ['error' => false, 'data' => $response->json('data')];
        } catch (\Exception $e) {
            return ['error' => true, 'status' => 503, 'message' => 'Layanan pesanan tidak tersedia'];
        }
    }

    /**
     * Hitung jumlah halaman PDF secara otomatis; null untuk tipe selain PDF
     */
    private function countPdfPages(string $fullPath, string $extension, string $mime): ?int
    {
        if (strtolower($extension) !== 'pdf' && $mime !== 'application/pdf') {
            return null;
        }

        try {
            $parser = new Parser();
            $pdf = $parser->parseFile($fullPath);
            $pages = $pdf->getPages();

            return count($pages);
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * POST /api/orders/{order_id}/files - Unggah file cetak (pemilik pesanan)
     */
    public function store(UploadFileRequest $request, $orderId)
    {
        $userId = (int) ($request->input('jwt_sub') ?? $request->input('sub'));

        $orderResult = $this->fetchOrder($orderId);
        if ($orderResult['error']) {
            return response()->json([
                'success' => false,
                'message' => $orderResult['message'],
            ], $orderResult['status']);
        }

        $order = $orderResult['data'];
        if ((int) $order['user_id'] !== $userId) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak. Bukan pemilik pesanan.',
            ], 403);
        }

        $existingCount = OrderFile::where('order_id', $orderId)->count();
        if ($existingCount >= 5) {
            return response()->json([
                'success' => false,
                'message' => 'Maksimal 5 file per pesanan.',
            ], 422);
        }

        $uploadedFile = $request->file('file');
        $originalName = $uploadedFile->getClientOriginalName();
        $extension = $uploadedFile->getClientOriginalExtension();
        $mime = $uploadedFile->getMimeType() ?? $uploadedFile->getClientMimeType() ?? 'application/octet-stream';
        $size = $uploadedFile->getSize();

        $randomName = Str::uuid()->toString() . ($extension ? '.' . strtolower($extension) : '');
        $storedPath = $uploadedFile->storeAs('order_files', $randomName, 'local');

        $fullPath = Storage::disk('local')->path($storedPath);
        $jumlahHalaman = $this->countPdfPages($fullPath, $extension, $mime);

        $orderFile = OrderFile::create([
            'order_id' => (int) $orderId,
            'user_id' => $userId,
            'nama_asli' => $originalName,
            'file_path' => $storedPath,
            'mime' => $mime,
            'ukuran' => $size,
            'jumlah_halaman' => $jumlahHalaman,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'File berhasil diunggah',
            'data' => $orderFile,
        ], 201);
    }

    /**
     * GET /api/orders/{order_id}/files - Daftar file pesanan (pemilik/admin)
     */
    public function index(Request $request, $orderId)
    {
        $role = $request->input('jwt_role') ?? $request->input('role');
        $userId = (int) ($request->input('jwt_sub') ?? $request->input('sub'));

        $orderResult = $this->fetchOrder($orderId);
        if ($orderResult['error']) {
            return response()->json([
                'success' => false,
                'message' => $orderResult['message'],
            ], $orderResult['status']);
        }

        $order = $orderResult['data'];
        if ($role !== 'admin' && (int) $order['user_id'] !== $userId) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak. Bukan pemilik pesanan.',
            ], 403);
        }

        $files = OrderFile::where('order_id', $orderId)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => $files,
        ]);
    }

    /**
     * GET /api/files/{id}/download - Unduh file (pemilik/admin)
     */
    public function download(Request $request, $id)
    {
        $role = $request->input('jwt_role') ?? $request->input('role');
        $userId = (int) ($request->input('jwt_sub') ?? $request->input('sub'));

        $orderFile = OrderFile::find($id);
        if (!$orderFile) {
            return response()->json([
                'success' => false,
                'message' => 'File tidak ditemukan',
            ], 404);
        }

        if ($role !== 'admin' && (int) $orderFile->user_id !== $userId) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak. Bukan pemilik file.',
            ], 403);
        }

        if (!Storage::disk('local')->exists($orderFile->file_path)) {
            return response()->json([
                'success' => false,
                'message' => 'File fisik tidak ditemukan di penyimpanan',
            ], 404);
        }

        return Storage::disk('local')->download($orderFile->file_path, $orderFile->nama_asli);
    }

    /**
     * DELETE /api/files/{id} - Hapus file (pemilik, hanya saat status pesanan diterima)
     */
    public function destroy(Request $request, $id)
    {
        $userId = (int) ($request->input('jwt_sub') ?? $request->input('sub'));

        $orderFile = OrderFile::find($id);
        if (!$orderFile) {
            return response()->json([
                'success' => false,
                'message' => 'File tidak ditemukan',
            ], 404);
        }

        if ((int) $orderFile->user_id !== $userId) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak. Bukan pemilik file.',
            ], 403);
        }

        $orderResult = $this->fetchOrder($orderFile->order_id);
        if ($orderResult['error']) {
            return response()->json([
                'success' => false,
                'message' => $orderResult['message'],
            ], $orderResult['status']);
        }

        $order = $orderResult['data'];
        if ($order['status'] !== 'diterima') {
            return response()->json([
                'success' => false,
                'message' => 'File hanya dapat dihapus saat status pesanan masih diterima.',
            ], 422);
        }

        if (Storage::disk('local')->exists($orderFile->file_path)) {
            Storage::disk('local')->delete($orderFile->file_path);
        }

        $orderFile->delete();

        return response()->json([
            'success' => true,
            'message' => 'File berhasil dihapus',
            'data' => null,
        ]);
    }
}
