<?php

namespace App\Http\Controllers;

use App\Http\Requests\ConsumeStockRequest;
use App\Http\Requests\RestockRequest;
use App\Http\Requests\StoreStockRequest;
use App\Http\Requests\UpdateStockRequest;
use App\Models\Stock;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;

class StockController extends Controller
{
    /**
     * GET /api/stocks - Daftar stok bahan (admin).
     */
    public function index()
    {
        $stocks = Stock::orderBy('nama')->get();

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => $stocks,
        ]);
    }

    /**
     * POST /api/stocks - Tambah bahan baru (admin).
     */
    public function store(StoreStockRequest $request)
    {
        $stock = DB::transaction(function () use ($request) {
            $stock = Stock::create($request->validated());

            if ((float) $stock->jumlah > 0) {
                StockMovement::create([
                    'stock_id' => $stock->id,
                    'tipe' => 'masuk',
                    'jumlah' => $stock->jumlah,
                    'keterangan' => 'Stok awal bahan baru',
                ]);
            }

            return $stock;
        });

        return response()->json([
            'success' => true,
            'message' => 'Bahan stok berhasil ditambahkan.',
            'data' => $stock,
        ], 201);
    }

    /**
     * PUT /api/stocks/{id} - Ubah data bahan (admin).
     */
    public function update(UpdateStockRequest $request, $id)
    {
        $stock = Stock::find($id);
        if (!$stock) {
            return response()->json([
                'success' => false,
                'message' => 'Bahan stok tidak ditemukan.',
            ], 404);
        }

        $stock->update($request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Bahan stok berhasil diperbarui.',
            'data' => $stock,
        ]);
    }

    /**
     * DELETE /api/stocks/{id} - Hapus bahan (admin).
     */
    public function destroy($id)
    {
        $stock = Stock::find($id);
        if (!$stock) {
            return response()->json([
                'success' => false,
                'message' => 'Bahan stok tidak ditemukan.',
            ], 404);
        }

        $stock->delete();

        return response()->json([
            'success' => true,
            'message' => 'Bahan stok berhasil dihapus.',
            'data' => null,
        ]);
    }

    /**
     * POST /api/stocks/{id}/masuk - Tambah stok / restock (admin).
     */
    public function restock(RestockRequest $request, $id)
    {
        $stock = Stock::find($id);
        if (!$stock) {
            return response()->json([
                'success' => false,
                'message' => 'Bahan stok tidak ditemukan.',
            ], 404);
        }

        $updated = DB::transaction(function () use ($stock, $request) {
            $locked = Stock::where('id', $stock->id)->lockForUpdate()->first();
            $locked->jumlah = (float) $locked->jumlah + (float) $request->jumlah;
            $locked->save();

            StockMovement::create([
                'stock_id' => $locked->id,
                'tipe' => 'masuk',
                'jumlah' => (float) $request->jumlah,
                'keterangan' => $request->keterangan ?? 'Restock bahan',
            ]);

            return $locked;
        });

        return response()->json([
            'success' => true,
            'message' => 'Stok berhasil ditambahkan.',
            'data' => $updated,
        ]);
    }

    /**
     * GET /api/stocks/menipis - Daftar stok di bawah atau sama dengan batas_minimum (admin).
     */
    public function lowStock()
    {
        $stocks = Stock::whereColumn('jumlah', '<=', 'batas_minimum')
            ->orderBy('jumlah')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => $stocks,
        ]);
    }

    /**
     * GET /api/stocks/{id}/movements - Riwayat keluar masuk stok bahan (admin).
     */
    public function movements($id)
    {
        $stock = Stock::find($id);
        if (!$stock) {
            return response()->json([
                'success' => false,
                'message' => 'Bahan stok tidak ditemukan.',
            ], 404);
        }

        $movements = StockMovement::where('stock_id', $id)
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => [
                'stock' => $stock,
                'movements' => $movements,
            ],
        ]);
    }

    /**
     * POST /internal/stock/consume - Kurangi stok secara atomik dan idempoten untuk satu pesanan.
     */
    public function consume(ConsumeStockRequest $request)
    {
        $orderId = (int) $request->order_id;
        $rawItems = $request->items;

        // Agregasi kebutuhan per kunci bahan bila ada lebih dari satu item dengan bahan sama
        $aggregated = [];
        foreach ($rawItems as $item) {
            $bahan = $item['bahan'];
            $aggregated[$bahan] = ($aggregated[$bahan] ?? 0) + (float) $item['jumlah'];
        }

        $result = DB::transaction(function () use ($orderId, $aggregated) {
            // Idempoten: jika order_id sudah pernah dicatat keluar, abaikan panggilan kedua
            $alreadyConsumed = StockMovement::where('order_id', $orderId)
                ->where('tipe', 'keluar')
                ->exists();

            if ($alreadyConsumed) {
                return [
                    'status' => 200,
                    'success' => true,
                    'message' => 'Stok untuk pesanan ini sudah dikurangi sebelumnya.',
                    'data' => ['order_id' => $orderId, 'idempotent' => true],
                ];
            }

            $stocks = Stock::whereIn('bahan', array_keys($aggregated))
                ->lockForUpdate()
                ->get()
                ->keyBy('bahan');

            $kurang = [];
            foreach ($aggregated as $bahan => $needed) {
                $stock = $stocks->get($bahan);
                if (!$stock) {
                    $kurang[] = "Bahan '{$bahan}' tidak terdaftar di stok";
                    continue;
                }

                if ((float) $stock->jumlah < $needed) {
                    $kurang[] = "Stok {$stock->nama} ({$bahan}) tidak cukup: tersedia {$stock->jumlah} {$stock->satuan}, dibutuhkan {$needed} {$stock->satuan}";
                }
            }

            if (!empty($kurang)) {
                return [
                    'status' => 422,
                    'success' => false,
                    'message' => implode('; ', $kurang),
                    'data' => null,
                ];
            }

            foreach ($aggregated as $bahan => $needed) {
                $stock = $stocks->get($bahan);
                $stock->jumlah = (float) $stock->jumlah - $needed;
                $stock->save();

                StockMovement::create([
                    'stock_id' => $stock->id,
                    'tipe' => 'keluar',
                    'jumlah' => $needed,
                    'order_id' => $orderId,
                    'keterangan' => "Pemakaian pesanan #{$orderId}",
                ]);
            }

            return [
                'status' => 200,
                'success' => true,
                'message' => 'Stok berhasil dikurangi.',
                'data' => ['order_id' => $orderId, 'idempotent' => false],
            ];
        });

        return response()->json([
            'success' => $result['success'],
            'message' => $result['message'],
            'data' => $result['data'],
        ], $result['status']);
    }
}
