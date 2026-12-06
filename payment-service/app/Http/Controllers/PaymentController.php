<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCashPaymentRequest;
use App\Http\Requests\StorePaymentRequest;
use App\Http\Requests\VerifyPaymentRequest;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PaymentController extends Controller
{
    /**
     * Ambil data pesanan dari order-service via endpoint internal.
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
     * Hitung status pembayaran turunan: lunas, menunggu_verifikasi, atau belum_bayar.
     */
    private function resolvePaymentStatus(int|string $orderId, int $orderTotal): string
    {
        $hasAccepted = Payment::where('order_id', $orderId)
            ->where('status', 'diterima')
            ->where('jumlah', $orderTotal)
            ->exists();

        if ($hasAccepted) {
            return 'lunas';
        }

        $hasPending = Payment::where('order_id', $orderId)
            ->where('status', 'menunggu')
            ->exists();

        if ($hasPending) {
            return 'menunggu_verifikasi';
        }

        return 'belum_bayar';
    }

    /**
     * POST /api/orders/{order_id}/payments - Unggah bukti transfer (pemilik pesanan).
     */
    public function store(StorePaymentRequest $request, $orderId)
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

        if ($order['status'] === 'dibatalkan') {
            return response()->json([
                'success' => false,
                'message' => 'Pesanan yang sudah dibatalkan tidak dapat dibayar.',
            ], 422);
        }

        $orderTotal = (int) $order['total'];
        $derivedStatus = $this->resolvePaymentStatus($orderId, $orderTotal);

        if ($derivedStatus === 'lunas') {
            return response()->json([
                'success' => false,
                'message' => 'Pesanan ini sudah lunas dan tidak menerima pembayaran baru.',
            ], 422);
        }

        if ($derivedStatus === 'menunggu_verifikasi') {
            return response()->json([
                'success' => false,
                'message' => 'Masih ada pembayaran yang sedang menunggu verifikasi admin.',
            ], 422);
        }

        if ((int) $request->jumlah !== $orderTotal) {
            return response()->json([
                'success' => false,
                'message' => 'Jumlah pembayaran harus sama dengan total pesanan (Rp' . number_format($orderTotal, 0, ',', '.') . ').',
            ], 422);
        }

        $file = $request->file('bukti');
        $extension = $file->getClientOriginalExtension();
        $filename = Str::uuid()->toString() . ($extension ? ".{$extension}" : '');
        $path = $file->storeAs("payments/{$orderId}", $filename, 'local');

        $payment = Payment::create([
            'order_id' => (int) $orderId,
            'user_id' => $userId,
            'jumlah' => (int) $request->jumlah,
            'metode' => 'transfer',
            'bukti' => $path,
            'status' => 'menunggu',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Bukti pembayaran berhasil diunggah dan menunggu verifikasi.',
            'data' => $payment,
        ], 201);
    }

    /**
     * POST /api/orders/{order_id}/payments/tunai - Catat pembayaran tunai (admin).
     */
    public function storeCash(StoreCashPaymentRequest $request, $orderId)
    {
        $adminId = (int) ($request->input('jwt_sub') ?? $request->input('sub'));

        $orderResult = $this->fetchOrder($orderId);
        if ($orderResult['error']) {
            return response()->json([
                'success' => false,
                'message' => $orderResult['message'],
            ], $orderResult['status']);
        }

        $order = $orderResult['data'];
        if ($order['status'] === 'dibatalkan') {
            return response()->json([
                'success' => false,
                'message' => 'Pesanan yang sudah dibatalkan tidak dapat dibayar.',
            ], 422);
        }

        $orderTotal = (int) $order['total'];
        if ($this->resolvePaymentStatus($orderId, $orderTotal) === 'lunas') {
            return response()->json([
                'success' => false,
                'message' => 'Pesanan ini sudah lunas.',
            ], 422);
        }

        $jumlah = $request->filled('jumlah') ? (int) $request->jumlah : $orderTotal;
        if ($jumlah !== $orderTotal) {
            return response()->json([
                'success' => false,
                'message' => 'Jumlah pembayaran harus sama dengan total pesanan (Rp' . number_format($orderTotal, 0, ',', '.') . ').',
            ], 422);
        }

        $payment = Payment::create([
            'order_id' => (int) $orderId,
            'user_id' => (int) $order['user_id'],
            'jumlah' => $jumlah,
            'metode' => 'tunai',
            'bukti' => null,
            'status' => 'diterima',
            'catatan_admin' => $request->catatan_admin,
            'diverifikasi_oleh' => $adminId,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Pembayaran tunai berhasil dicatat.',
            'data' => $payment,
        ], 201);
    }

    /**
     * PATCH /api/payments/{id} - Verifikasi pembayaran: terima atau tolak (admin).
     */
    public function verify(VerifyPaymentRequest $request, $id)
    {
        $adminId = (int) ($request->input('jwt_sub') ?? $request->input('sub'));

        $payment = Payment::find($id);
        if (!$payment) {
            return response()->json([
                'success' => false,
                'message' => 'Data pembayaran tidak ditemukan.',
            ], 404);
        }

        if ($payment->status !== 'menunggu') {
            return response()->json([
                'success' => false,
                'message' => 'Hanya pembayaran berstatus menunggu yang dapat diverifikasi.',
            ], 422);
        }

        $payment->status = $request->status;
        $payment->catatan_admin = $request->catatan_admin;
        $payment->diverifikasi_oleh = $adminId;
        $payment->save();

        $msg = $payment->status === 'diterima'
            ? 'Pembayaran berhasil diterima.'
            : 'Pembayaran ditolak.';

        return response()->json([
            'success' => true,
            'message' => $msg,
            'data' => $payment,
        ]);
    }

    /**
     * GET /api/orders/{order_id}/payments - Riwayat pembayaran pesanan (pemilik/admin).
     */
    public function byOrder(Request $request, $orderId)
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

        $payments = Payment::where('order_id', $orderId)
            ->orderBy('created_at', 'desc')
            ->get();

        $paymentStatus = $this->resolvePaymentStatus($orderId, (int) $order['total']);

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => [
                'order_id' => (int) $orderId,
                'payment_status' => $paymentStatus,
                'payments' => $payments,
            ],
        ]);
    }

    /**
     * GET /api/payments - Daftar semua pembayaran dengan filter status (admin).
     */
    public function index(Request $request)
    {
        $query = Payment::orderBy('created_at', 'desc');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => $query->get(),
        ]);
    }

    /**
     * GET /api/payments/{id}/bukti - Unduh / lihat file bukti pembayaran (pemilik/admin).
     */
    public function downloadBukti(Request $request, $id)
    {
        $role = $request->input('jwt_role') ?? $request->input('role');
        $userId = (int) ($request->input('jwt_sub') ?? $request->input('sub'));

        $payment = Payment::find($id);
        if (!$payment || !$payment->bukti) {
            return response()->json([
                'success' => false,
                'message' => 'Bukti pembayaran tidak ditemukan.',
            ], 404);
        }

        if ($role !== 'admin' && (int) $payment->user_id !== $userId) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak.',
            ], 403);
        }

        if (!Storage::disk('local')->exists($payment->bukti)) {
            return response()->json([
                'success' => false,
                'message' => 'File bukti tidak ditemukan di penyimpanan.',
            ], 404);
        }

        return Storage::disk('local')->response($payment->bukti);
    }

    /**
     * GET /api/reports/income - Laporan pendapatan pembayaran diterima (admin).
     */
    public function incomeReport(Request $request)
    {
        $query = Payment::where('status', 'diterima');

        if ($request->filled('from')) {
            $query->whereDate('created_at', '>=', $request->from);
        }

        if ($request->filled('to')) {
            $query->whereDate('created_at', '<=', $request->to);
        }

        $totalPendapatan = (int) (clone $query)->sum('jumlah');
        $jumlahTransaksi = (clone $query)->count();

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => [
                'from' => $request->from,
                'to' => $request->to,
                'total_pendapatan' => $totalPendapatan,
                'jumlah_transaksi' => $jumlahTransaksi,
            ],
        ]);
    }

    /**
     * GET /internal/orders/{order_id}/payment-status - Status pembayaran turunan untuk service lain.
     */
    public function internalPaymentStatus($orderId)
    {
        $orderResult = $this->fetchOrder($orderId);
        if ($orderResult['error']) {
            return response()->json([
                'success' => false,
                'message' => $orderResult['message'],
            ], $orderResult['status']);
        }

        $order = $orderResult['data'];
        $status = $this->resolvePaymentStatus($orderId, (int) $order['total']);

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => [
                'order_id' => (int) $orderId,
                'payment_status' => $status,
            ],
        ]);
    }
}
