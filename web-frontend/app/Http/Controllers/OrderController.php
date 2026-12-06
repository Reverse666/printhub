<?php

namespace App\Http\Controllers;

use App\Services\ApiClient;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    /**
     * Tampilkan form pemesanan
     */
    public function create(Request $request)
    {
        $response = ApiClient::get('catalog', '/api/products');
        $products = $response->successful() ? ($response->json('data') ?? []) : [];

        $selectedProductId = $request->query('product_id');

        return view('orders.create', compact('products', 'selectedProductId'));
    }

    /**
     * Hitung harga realtime untuk interaksi form Alpine.js
     */
    public function calculatePrice(Request $request)
    {
        $response = ApiClient::post('catalog', '/api/price/calculate', $request->all());

        return response()->json($response->json(), $response->status());
    }

    /**
     * Simpan pesanan baru
     */
    public function store(Request $request)
    {
        $response = ApiClient::post('order', '/api/orders', $request->all());

        if ($response->successful()) {
            $order = $response->json('data');
            return redirect()->route('orders.show', $order['id'])
                ->with('success', 'Pesanan Anda (' . $order['kode'] . ') berhasil dibuat! Silakan unggah file cetak Anda.');
        }

        $message = $response->json('message') ?? 'Gagal membuat pesanan.';
        $errors = $response->json('errors') ?? [];

        return back()->withInput()->with('error', $message)->withErrors($errors);
    }

    /**
     * Tampilkan riwayat "Pesanan Saya"
     */
    public function index()
    {
        $response = ApiClient::get('order', '/api/orders');
        $orders = $response->successful() ? ($response->json('data') ?? []) : [];

        return view('orders.index', compact('orders'));
    }

    /**
     * Tampilkan detail pesanan beserta daftar file cetak
     */
    public function show($id)
    {
        $response = ApiClient::get('order', "/api/orders/{$id}");

        if (!$response->successful()) {
            if ($response->status() === 403) {
                return redirect()->route('orders.index')->with('error', 'Akses ditolak. Bukan pesanan Anda.');
            }
            if ($response->status() === 404) {
                return redirect()->route('orders.index')->with('error', 'Pesanan tidak ditemukan.');
            }
            return redirect()->route('orders.index')->with('error', 'Layanan pesanan tidak tersedia.');
        }

        $order = $response->json('data');

        $files = [];
        $fileServiceUnavailable = false;
        $filesResponse = ApiClient::get('file', "/api/orders/{$id}/files", [], false);
        if ($filesResponse === null || $filesResponse->status() >= 500) {
            $fileServiceUnavailable = true;
        } elseif ($filesResponse->successful()) {
            $files = $filesResponse->json('data') ?? [];
        }

        $payments = [];
        $paymentStatus = 'belum_bayar';
        $paymentServiceUnavailable = false;
        $paymentResponse = ApiClient::get('payment', "/api/orders/{$id}/payments", [], false);
        if ($paymentResponse === null || $paymentResponse->status() >= 500) {
            $paymentServiceUnavailable = true;
        } elseif ($paymentResponse->successful()) {
            $paymentData = $paymentResponse->json('data') ?? [];
            $paymentStatus = $paymentData['payment_status'] ?? 'belum_bayar';
            $payments = $paymentData['payments'] ?? [];
        }

        return view('orders.show', compact(
            'order',
            'files',
            'fileServiceUnavailable',
            'payments',
            'paymentStatus',
            'paymentServiceUnavailable'
        ));
    }

    /**
     * Batalkan pesanan
     */
    public function batal($id)
    {
        $response = ApiClient::patch('order', "/api/orders/{$id}/batal");

        if ($response->successful()) {
            return back()->with('success', 'Pesanan berhasil dibatalkan.');
        }

        $message = $response->json('message') ?? 'Gagal membatalkan pesanan.';
        return back()->with('error', $message);
    }

    /**
     * Unggah file cetak ke file-service
     */
    public function uploadFile(Request $request, $id)
    {
        $request->validate([
            'file' => 'required|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:20480',
        ], [
            'file.required' => 'Pilih file terlebih dahulu.',
            'file.mimes' => 'Format file harus PDF, DOC, DOCX, JPG, atau PNG.',
            'file.max' => 'Ukuran file maksimal 20 MB.',
        ]);

        $response = ApiClient::postFile('file', "/api/orders/{$id}/files", 'file', $request->file('file'));

        if ($response->successful()) {
            return back()->with('success', 'File berhasil diunggah.');
        }

        $message = $response->json('message') ?? 'Gagal mengunggah file.';
        return back()->with('error', $message);
    }

    /**
     * Unduh file cetak melalui proxy controller (file privat di file-service)
     */
    public function downloadFile($fileId)
    {
        $response = ApiClient::get('file', "/api/files/{$fileId}/download");

        if (!$response->successful()) {
            $message = $response->json('message') ?? 'Gagal mengunduh file.';
            return back()->with('error', $message);
        }

        $contentType = $response->header('Content-Type') ?? 'application/octet-stream';
        $disposition = $response->header('Content-Disposition') ?? 'attachment';

        return response($response->body(), 200)
            ->header('Content-Type', $contentType)
            ->header('Content-Disposition', $disposition);
    }

    /**
     * Hapus file cetak
     */
    public function deleteFile($fileId)
    {
        $response = ApiClient::delete('file', "/api/files/{$fileId}");

        if ($response->successful()) {
            return back()->with('success', 'File berhasil dihapus.');
        }

        $message = $response->json('message') ?? 'Gagal menghapus file.';
        return back()->with('error', $message);
    }

    /**
     * Unggah bukti pembayaran ke payment-service
     */
    public function uploadPayment(Request $request, $id)
    {
        $request->validate([
            'jumlah' => 'required|integer|min:1',
            'bukti' => 'required|file|mimes:jpg,jpeg,png,pdf|max:2048',
        ], [
            'jumlah.required' => 'Jumlah pembayaran wajib diisi.',
            'jumlah.integer' => 'Jumlah pembayaran harus berupa angka.',
            'bukti.required' => 'Pilih file bukti transfer terlebih dahulu.',
            'bukti.mimes' => 'Bukti transfer harus berformat JPG, PNG, atau PDF.',
            'bukti.max' => 'Ukuran file bukti maksimal 2 MB.',
        ]);

        $response = ApiClient::postFile(
            'payment',
            "/api/orders/{$id}/payments",
            'bukti',
            $request->file('bukti'),
            ['jumlah' => (int) $request->jumlah]
        );

        if ($response->successful()) {
            return back()->with('success', 'Bukti pembayaran berhasil diunggah dan menunggu verifikasi admin.');
        }

        $message = $response->json('message') ?? 'Gagal mengunggah bukti pembayaran.';
        return back()->with('error', $message);
    }

    /**
     * Unduh / lihat bukti pembayaran melalui proxy controller
     */
    public function downloadPaymentBukti($paymentId)
    {
        $response = ApiClient::get('payment', "/api/payments/{$paymentId}/bukti");

        if (!$response->successful()) {
            $message = $response->json('message') ?? 'Gagal membuka bukti pembayaran.';
            return back()->with('error', $message);
        }

        $contentType = $response->header('Content-Type') ?? 'application/octet-stream';
        $disposition = $response->header('Content-Disposition') ?? 'inline';

        return response($response->body(), 200)
            ->header('Content-Type', $contentType)
            ->header('Content-Disposition', $disposition);
    }
}
