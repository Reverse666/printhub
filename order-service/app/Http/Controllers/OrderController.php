<?php

namespace App\Http\Controllers;

use App\Http\Requests\CreateOrderRequest;
use App\Http\Requests\UpdateOrderStatusRequest;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class OrderController extends Controller
{
    /**
     * POST /api/orders - Buat pesanan (pelanggan only)
     */
    public function store(CreateOrderRequest $request)
    {
        $userId = (int) ($request->input('jwt_sub') ?? $request->input('sub'));
        $namaPelanggan = $request->input('jwt_name') ?? $request->input('name') ?? 'Pelanggan';

        $itemsCalculated = [];
        $totalPesanan = 0;

        $catalogUrl = rtrim(config('app.services.catalog'), '/');

        foreach ($request->items as $item) {
            try {
                $response = Http::timeout(5)
                    ->withHeaders([
                        'X-Service-Key' => config('app.internal_key'),
                        'Accept' => 'application/json',
                    ])
                    ->post("{$catalogUrl}/internal/price/calculate", [
                        'product_id' => $item['product_id'],
                        'ukuran' => $item['ukuran'],
                        'warna' => $item['warna'],
                        'bolak_balik' => $item['bolak_balik'] ?? false,
                        'jumlah' => $item['jumlah'],
                        'salinan' => $item['salinan'] ?? 1,
                    ]);

                if ($response->status() === 422) {
                    return response()->json([
                        'success' => false,
                        'message' => $response->json('message') ?? 'Kombinasi spesifikasi produk tidak valid',
                        'errors' => $response->json('errors'),
                    ], 422);
                }

                if (!$response->successful()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Layanan katalog tidak tersedia',
                    ], 503);
                }

                $calculatedData = $response->json('data');

                $itemsCalculated[] = [
                    'product_id' => $item['product_id'],
                    'nama_produk' => $calculatedData['nama_produk'],
                    'spesifikasi' => [
                        'ukuran' => $item['ukuran'],
                        'warna' => $item['warna'],
                        'bolak_balik' => $item['bolak_balik'] ?? false,
                        'jumlah' => $item['jumlah'],
                        'salinan' => $item['salinan'] ?? 1,
                    ],
                    'kuantitas' => $calculatedData['kuantitas'],
                    'harga_per_satuan' => $calculatedData['harga_per_satuan'],
                    'subtotal' => $calculatedData['subtotal'],
                    'bahan' => $calculatedData['bahan'],
                    'kebutuhan_bahan' => $calculatedData['kebutuhan_bahan'],
                ];

                $totalPesanan += $calculatedData['subtotal'];
            } catch (\Exception $e) {
                return response()->json([
                    'success' => false,
                    'message' => 'Layanan katalog tidak tersedia',
                ], 503);
            }
        }

        $order = DB::transaction(function () use ($userId, $namaPelanggan, $totalPesanan, $request, $itemsCalculated) {
            $order = Order::create([
                'kode' => Order::generateKode(),
                'user_id' => $userId,
                'nama_pelanggan' => $namaPelanggan,
                'total' => $totalPesanan,
                'status' => 'diterima',
                'catatan' => $request->catatan,
            ]);

            foreach ($itemsCalculated as $itemData) {
                $order->items()->create($itemData);
            }

            return $order->load('items');
        });

        return response()->json([
            'success' => true,
            'message' => 'Pesanan berhasil dibuat',
            'data' => $order,
        ], 201);
    }

    /**
     * GET /api/orders - Daftar pesanan (login: pelanggan milik sendiri, admin semua)
     */
    public function index(Request $request)
    {
        $role = $request->input('jwt_role') ?? $request->input('role');
        $userId = (int) ($request->input('jwt_sub') ?? $request->input('sub'));

        $query = Order::with('items')->orderBy('created_at', 'desc');

        if ($role === 'pelanggan') {
            $query->where('user_id', $userId);
        } else {
            // Admin filters
            if ($request->has('status') && $request->status) {
                $query->where('status', $request->status);
            }
            if ($request->has('tanggal') && $request->tanggal) {
                $query->whereDate('created_at', $request->tanggal);
            }
        }

        $orders = $query->get();

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => $orders,
        ]);
    }

    /**
     * GET /api/orders/{id} - Detail pesanan (pemilik / admin)
     */
    public function show(Request $request, $id)
    {
        $role = $request->input('jwt_role') ?? $request->input('role');
        $userId = (int) ($request->input('jwt_sub') ?? $request->input('sub'));

        $order = Order::with('items')->find($id);

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Pesanan tidak ditemukan',
            ], 404);
        }

        if ($role !== 'admin' && $order->user_id !== $userId) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak. Bukan pemilik pesanan.',
            ], 403);
        }

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => $order,
        ]);
    }

    /**
     * PATCH /api/orders/{id}/status - Ubah status pesanan (admin only)
     */
    public function updateStatus(UpdateOrderStatusRequest $request, $id)
    {
        $order = Order::with('items')->find($id);

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Pesanan tidak ditemukan',
            ], 404);
        }

        $currentStatus = $order->status;
        $newStatus = $request->status;

        $validTransitions = [
            'diterima' => ['dicetak', 'dibatalkan'],
            'dicetak' => ['selesai'],
            'selesai' => ['diambil'],
        ];

        if (!isset($validTransitions[$currentStatus]) || !in_array($newStatus, $validTransitions[$currentStatus])) {
            return response()->json([
                'success' => false,
                'message' => "Transisi status dari {$currentStatus} ke {$newStatus} tidak diperbolehkan.",
            ], 422);
        }

        if ($currentStatus === 'diterima' && $newStatus === 'dicetak') {
            $stockUrl = rtrim(config('app.services.stock'), '/');
            $consumeItems = $order->items->map(fn ($item) => [
                'bahan' => $item->bahan,
                'jumlah' => (float) $item->kebutuhan_bahan,
            ])->values()->all();

            try {
                $stockResponse = Http::timeout(5)
                    ->withHeaders([
                        'X-Service-Key' => config('app.internal_key'),
                        'Accept' => 'application/json',
                    ])
                    ->post("{$stockUrl}/internal/stock/consume", [
                        'order_id' => $order->id,
                        'items' => $consumeItems,
                    ]);

                if ($stockResponse->status() === 422) {
                    return response()->json([
                        'success' => false,
                        'message' => $stockResponse->json('message') ?? 'Stok bahan tidak mencukupi.',
                    ], 422);
                }

                if (!$stockResponse->successful()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Layanan stok tidak tersedia',
                    ], 503);
                }
            } catch (\Exception $e) {
                return response()->json([
                    'success' => false,
                    'message' => 'Layanan stok tidak tersedia',
                ], 503);
            }
        }

        if ($currentStatus === 'selesai' && $newStatus === 'diambil') {
            $paymentUrl = rtrim(config('app.services.payment'), '/');

            try {
                $paymentResponse = Http::timeout(5)
                    ->withHeaders([
                        'X-Service-Key' => config('app.internal_key'),
                        'Accept' => 'application/json',
                    ])
                    ->get("{$paymentUrl}/internal/orders/{$order->id}/payment-status");

                if (!$paymentResponse->successful()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Layanan pembayaran tidak tersedia',
                    ], 503);
                }

                if ($paymentResponse->json('data.payment_status') !== 'lunas') {
                    return response()->json([
                        'success' => false,
                        'message' => 'Pembayaran belum lunas',
                    ], 422);
                }
            } catch (\Exception $e) {
                return response()->json([
                    'success' => false,
                    'message' => 'Layanan pembayaran tidak tersedia',
                ], 503);
            }
        }

        $order->status = $newStatus;
        if ($request->has('estimasi_selesai')) {
            $order->estimasi_selesai = $request->estimasi_selesai;
        }
        $order->save();

        return response()->json([
            'success' => true,
            'message' => 'Status pesanan berhasil diperbarui',
            'data' => $order,
        ]);
    }

    /**
     * PATCH /api/orders/{id}/batal - Batalkan pesanan (pemilik / admin, hanya saat diterima)
     */
    public function batal(Request $request, $id)
    {
        $role = $request->input('jwt_role') ?? $request->input('role');
        $userId = (int) ($request->input('jwt_sub') ?? $request->input('sub'));

        $order = Order::with('items')->find($id);

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Pesanan tidak ditemukan',
            ], 404);
        }

        if ($role !== 'admin' && $order->user_id !== $userId) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak. Bukan pemilik pesanan.',
            ], 403);
        }

        if ($order->status !== 'diterima') {
            return response()->json([
                'success' => false,
                'message' => 'Pesanan hanya dapat dibatalkan saat status masih diterima.',
            ], 422);
        }

        $order->status = 'dibatalkan';
        $order->save();

        return response()->json([
            'success' => true,
            'message' => 'Pesanan berhasil dibatalkan',
            'data' => $order,
        ]);
    }

    /**
     * GET /internal/orders/{id} - Data order untuk service lain
     */
    public function internalShow($id)
    {
        $order = Order::select('id', 'kode', 'user_id', 'total', 'status')->find($id);

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Pesanan tidak ditemukan',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => $order,
        ]);
    }
}
