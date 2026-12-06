<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePriceOptionRequest;
use App\Http\Requests\UpdatePriceOptionRequest;
use App\Models\Product;
use App\Models\PriceOption;

class PriceOptionController extends Controller
{
    /**
     * POST /api/products/{id}/options - Tambah opsi harga untuk produk (admin only)
     */
    public function store(StorePriceOptionRequest $request, $productId)
    {
        $product = Product::find($productId);

        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'Produk tidak ditemukan',
            ], 404);
        }

        // Cek kombinasi unik (product_id, ukuran, warna)
        $exists = PriceOption::where('product_id', $productId)
            ->where('ukuran', $request->ukuran)
            ->where('warna', $request->warna)
            ->exists();

        if ($exists) {
            return response()->json([
                'success' => false,
                'message' => 'Kombinasi ukuran dan warna sudah ada untuk produk ini',
            ], 422);
        }

        $option = $product->priceOptions()->create($request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Opsi harga berhasil ditambahkan',
            'data' => $option,
        ], 201);
    }

    /**
     * PUT/PATCH /api/options/{id} - Update opsi harga (admin only)
     */
    public function update(UpdatePriceOptionRequest $request, $id)
    {
        $option = PriceOption::find($id);

        if (!$option) {
            return response()->json([
                'success' => false,
                'message' => 'Opsi harga tidak ditemukan',
            ], 404);
        }

        $ukuran = $request->ukuran ?? $option->ukuran;
        $warna = $request->warna ?? $option->warna;

        // Cek kombinasi unik selain diri sendiri
        $exists = PriceOption::where('product_id', $option->product_id)
            ->where('ukuran', $ukuran)
            ->where('warna', $warna)
            ->where('id', '!=', $id)
            ->exists();

        if ($exists) {
            return response()->json([
                'success' => false,
                'message' => 'Kombinasi ukuran dan warna sudah ada untuk produk ini',
            ], 422);
        }

        $option->update($request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Opsi harga berhasil diperbarui',
            'data' => $option,
        ]);
    }

    /**
     * DELETE /api/options/{id} - Hapus opsi harga (admin only)
     */
    public function destroy($id)
    {
        $option = PriceOption::find($id);

        if (!$option) {
            return response()->json([
                'success' => false,
                'message' => 'Opsi harga tidak ditemukan',
            ], 404);
        }

        $option->delete();

        return response()->json([
            'success' => true,
            'message' => 'Opsi harga berhasil dihapus',
            'data' => null,
        ]);
    }
}
