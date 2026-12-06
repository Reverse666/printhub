<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\Product;

class ProductController extends Controller
{
    /**
     * GET /api/products - Produk aktif beserta opsi harga
     */
    public function index()
    {
        $products = Product::where('aktif', true)
            ->with('priceOptions')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => $products,
        ]);
    }

    /**
     * GET /api/products/{id} - Detail produk
     */
    public function show($id)
    {
        $product = Product::with('priceOptions')->find($id);

        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'Produk tidak ditemukan',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => $product,
        ]);
    }

    /**
     * POST /api/products - Tambah produk (admin only)
     */
    public function store(StoreProductRequest $request)
    {
        $product = Product::create($request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Produk berhasil ditambahkan',
            'data' => $product,
        ], 201);
    }

    /**
     * PUT/PATCH /api/products/{id} - Update produk (admin only)
     */
    public function update(UpdateProductRequest $request, $id)
    {
        $product = Product::find($id);

        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'Produk tidak ditemukan',
            ], 404);
        }

        $product->update($request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Produk berhasil diperbarui',
            'data' => $product,
        ]);
    }

    /**
     * DELETE /api/products/{id} - Hapus produk (admin only)
     */
    public function destroy($id)
    {
        $product = Product::find($id);

        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'Produk tidak ditemukan',
            ], 404);
        }

        $product->delete();

        return response()->json([
            'success' => true,
            'message' => 'Produk berhasil dihapus',
            'data' => null,
        ]);
    }
}
