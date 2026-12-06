<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ApiClient;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function index()
    {
        $response = ApiClient::get('catalog', '/api/products', [], false);
        $products = ($response && $response->successful()) ? ($response->json('data') ?? []) : [];
        $serviceUnavailable = $response === null || $response->status() >= 500;

        return view('admin.catalog.index', compact('products', 'serviceUnavailable'));
    }

    public function storeProduct(Request $request)
    {
        $response = ApiClient::post('catalog', '/api/products', [
            'nama' => $request->nama,
            'jenis' => $request->jenis,
            'satuan' => $request->satuan,
            'deskripsi' => $request->deskripsi,
            'aktif' => $request->boolean('aktif', true),
        ]);

        if ($response->successful()) {
            return back()->with('success', 'Produk berhasil ditambahkan.');
        }

        return back()->withInput()->with('error', $response->json('message') ?? 'Gagal menambahkan produk.');
    }

    public function updateProduct(Request $request, $id)
    {
        $response = ApiClient::put('catalog', "/api/products/{$id}", [
            'nama' => $request->nama,
            'jenis' => $request->jenis,
            'satuan' => $request->satuan,
            'deskripsi' => $request->deskripsi,
            'aktif' => $request->boolean('aktif'),
        ]);

        if ($response->successful()) {
            return back()->with('success', 'Produk berhasil diperbarui.');
        }

        return back()->with('error', $response->json('message') ?? 'Gagal memperbarui produk.');
    }

    public function destroyProduct($id)
    {
        $response = ApiClient::delete('catalog', "/api/products/{$id}");

        if ($response->successful()) {
            return back()->with('success', 'Produk berhasil dihapus.');
        }

        return back()->with('error', $response->json('message') ?? 'Gagal menghapus produk.');
    }

    public function storeOption(Request $request, $productId)
    {
        $response = ApiClient::post('catalog', "/api/products/{$productId}/options", [
            'ukuran' => $request->ukuran,
            'warna' => $request->warna,
            'harga_per_satuan' => (int) $request->harga_per_satuan,
            'bahan' => $request->bahan,
            'pemakaian_per_satuan' => (float) ($request->pemakaian_per_satuan ?: 1),
        ]);

        if ($response->successful()) {
            return back()->with('success', 'Opsi harga berhasil ditambahkan.');
        }

        return back()->with('error', $response->json('message') ?? 'Gagal menambahkan opsi harga.');
    }

    public function updateOption(Request $request, $optionId)
    {
        $response = ApiClient::put('catalog', "/api/options/{$optionId}", [
            'ukuran' => $request->ukuran,
            'warna' => $request->warna,
            'harga_per_satuan' => (int) $request->harga_per_satuan,
            'bahan' => $request->bahan,
            'pemakaian_per_satuan' => (float) ($request->pemakaian_per_satuan ?: 1),
        ]);

        if ($response->successful()) {
            return back()->with('success', 'Opsi harga berhasil diperbarui.');
        }

        return back()->with('error', $response->json('message') ?? 'Gagal memperbarui opsi harga.');
    }

    public function destroyOption($optionId)
    {
        $response = ApiClient::delete('catalog', "/api/options/{$optionId}");

        if ($response->successful()) {
            return back()->with('success', 'Opsi harga berhasil dihapus.');
        }

        return back()->with('error', $response->json('message') ?? 'Gagal menghapus opsi harga.');
    }
}
