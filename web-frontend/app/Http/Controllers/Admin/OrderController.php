<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ApiClient;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $query = array_filter([
            'status' => $request->query('status'),
            'tanggal' => $request->query('tanggal'),
        ]);

        $response = ApiClient::get('order', '/api/orders', $query, false);
        $orders = ($response && $response->successful()) ? ($response->json('data') ?? []) : [];
        $serviceUnavailable = $response === null || $response->status() >= 500;

        return view('admin.orders.index', compact('orders', 'serviceUnavailable'));
    }

    public function show($id)
    {
        $response = ApiClient::get('order', "/api/orders/{$id}");
        if (!$response->successful()) {
            return redirect()->route('admin.orders.index')
                ->with('error', $response->json('message') ?? 'Pesanan tidak ditemukan.');
        }

        $order = $response->json('data');

        $files = [];
        $filesRes = ApiClient::get('file', "/api/orders/{$id}/files", [], false);
        if ($filesRes && $filesRes->successful()) {
            $files = $filesRes->json('data') ?? [];
        }

        $payments = [];
        $paymentStatus = 'belum_bayar';
        $payRes = ApiClient::get('payment', "/api/orders/{$id}/payments", [], false);
        if ($payRes && $payRes->successful()) {
            $paymentStatus = $payRes->json('data.payment_status') ?? 'belum_bayar';
            $payments = $payRes->json('data.payments') ?? [];
        }

        return view('admin.orders.show', compact('order', 'files', 'payments', 'paymentStatus'));
    }

    public function updateStatus(Request $request, $id)
    {
        $payload = ['status' => $request->status];
        if ($request->filled('estimasi_selesai')) {
            $payload['estimasi_selesai'] = $request->estimasi_selesai;
        }

        $response = ApiClient::patch('order', "/api/orders/{$id}/status", $payload);

        if ($response->successful()) {
            return back()->with('success', 'Status pesanan berhasil diperbarui.');
        }

        return back()->with('error', $response->json('message') ?? 'Gagal memperbarui status pesanan.');
    }

    public function storeCashPayment(Request $request, $id)
    {
        $response = ApiClient::post('payment', "/api/orders/{$id}/payments/tunai", [
            'catatan_admin' => $request->catatan_admin,
        ]);

        if ($response->successful()) {
            return back()->with('success', 'Pembayaran tunai berhasil dicatat.');
        }

        return back()->with('error', $response->json('message') ?? 'Gagal mencatat pembayaran tunai.');
    }
}
