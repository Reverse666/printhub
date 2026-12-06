<?php

namespace App\Http\Controllers;

use App\Http\Requests\CalculatePriceRequest;
use App\Models\Product;
use App\Models\PriceOption;

class PriceController extends Controller
{
    /**
     * Hitung harga berdasarkan produk, ukuran, warna, jumlah, bolak-balik, dan salinan
     */
    public function calculate(CalculatePriceRequest $request)
    {
        $product = Product::where('id', $request->product_id)->where('aktif', true)->first();

        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'Kombinasi produk tidak ada atau produk tidak aktif',
            ], 422);
        }

        $option = PriceOption::where('product_id', $product->id)
            ->where('ukuran', $request->ukuran)
            ->where('warna', $request->warna)
            ->first();

        if (!$option) {
            return response()->json([
                'success' => false,
                'message' => 'Kombinasi ukuran dan warna tidak tersedia untuk produk ini',
            ], 422);
        }

        $jumlah = (int) $request->jumlah;
        $salinan = (int) ($request->salinan ?? 1);
        $bolakBalik = (bool) $request->bolak_balik;

        if ($product->satuan === 'lembar') {
            $lembarFisik = $bolakBalik ? (int) ceil($jumlah / 2) : $jumlah;
            $kuantitas = $lembarFisik * $salinan;
        } else {
            $kuantitas = $jumlah * $salinan;
        }

        $subtotal = $kuantitas * $option->harga_per_satuan;
        $kebutuhanBahan = (float) round($kuantitas * $option->pemakaian_per_satuan, 2);

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => [
                'product_id' => $product->id,
                'nama_produk' => $product->nama,
                'ukuran' => $option->ukuran,
                'warna' => $option->warna,
                'satuan' => $product->satuan,
                'harga_per_satuan' => $option->harga_per_satuan,
                'kuantitas' => $kuantitas,
                'subtotal' => $subtotal,
                'bahan' => $option->bahan,
                'kebutuhan_bahan' => $kebutuhanBahan,
            ],
        ]);
    }
}
