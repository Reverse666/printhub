<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ApiClient;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $query = array_filter([
            'status' => $request->query('status'),
        ]);

        $response = ApiClient::get('payment', '/api/payments', $query, false);
        $payments = ($response && $response->successful()) ? ($response->json('data') ?? []) : [];
        $serviceUnavailable = $response === null || $response->status() >= 500;

        return view('admin.payments.index', compact('payments', 'serviceUnavailable'));
    }

    public function verify(Request $request, $id)
    {
        $response = ApiClient::patch('payment', "/api/payments/{$id}", [
            'status' => $request->status,
            'catatan_admin' => $request->catatan_admin,
        ]);

        if ($response->successful()) {
            $msg = $request->status === 'diterima' ? 'Pembayaran berhasil diterima.' : 'Pembayaran ditolak.';
            return back()->with('success', $msg);
        }

        return back()->with('error', $response->json('message') ?? 'Gagal memverifikasi pembayaran.');
    }
}
