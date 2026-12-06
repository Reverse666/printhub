<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ApiClient;
use Illuminate\Http\Request;

class StockController extends Controller
{
    public function index()
    {
        $response = ApiClient::get('stock', '/api/stocks', [], false);
        $stocks = ($response && $response->successful()) ? ($response->json('data') ?? []) : [];
        $serviceUnavailable = $response === null || $response->status() >= 500;

        $lowRes = ApiClient::get('stock', '/api/stocks/menipis', [], false);
        $lowStocks = ($lowRes && $lowRes->successful()) ? ($lowRes->json('data') ?? []) : [];

        return view('admin.stocks.index', compact('stocks', 'lowStocks', 'serviceUnavailable'));
    }

    public function store(Request $request)
    {
        $response = ApiClient::post('stock', '/api/stocks', [
            'bahan' => $request->bahan,
            'nama' => $request->nama,
            'satuan' => $request->satuan,
            'jumlah' => (float) $request->jumlah,
            'batas_minimum' => (float) $request->batas_minimum,
        ]);

        if ($response->successful()) {
            return back()->with('success', 'Bahan stok berhasil ditambahkan.');
        }

        return back()->withInput()->with('error', $response->json('message') ?? 'Gagal menambahkan bahan stok.');
    }

    public function update(Request $request, $id)
    {
        $response = ApiClient::put('stock', "/api/stocks/{$id}", [
            'nama' => $request->nama,
            'satuan' => $request->satuan,
            'batas_minimum' => (float) $request->batas_minimum,
        ]);

        if ($response->successful()) {
            return back()->with('success', 'Data bahan stok berhasil diperbarui.');
        }

        return back()->with('error', $response->json('message') ?? 'Gagal memperbarui bahan stok.');
    }

    public function destroy($id)
    {
        $response = ApiClient::delete('stock', "/api/stocks/{$id}");

        if ($response->successful()) {
            return back()->with('success', 'Bahan stok berhasil dihapus.');
        }

        return back()->with('error', $response->json('message') ?? 'Gagal menghapus bahan stok.');
    }

    public function restock(Request $request, $id)
    {
        $response = ApiClient::post('stock', "/api/stocks/{$id}/masuk", [
            'jumlah' => (float) $request->jumlah,
            'keterangan' => $request->keterangan,
        ]);

        if ($response->successful()) {
            return back()->with('success', 'Stok berhasil ditambahkan.');
        }

        return back()->with('error', $response->json('message') ?? 'Gagal menambah stok.');
    }

    public function movements($id)
    {
        $response = ApiClient::get('stock', "/api/stocks/{$id}/movements");
        if (!$response->successful()) {
            return redirect()->route('admin.stocks.index')
                ->with('error', $response->json('message') ?? 'Riwayat stok tidak ditemukan.');
        }

        $data = $response->json('data') ?? [];
        $stock = $data['stock'] ?? null;
        $movements = $data['movements'] ?? [];

        return view('admin.stocks.movements', compact('stock', 'movements'));
    }
}
