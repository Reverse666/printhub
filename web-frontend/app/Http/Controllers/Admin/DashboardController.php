<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ApiClient;

class DashboardController extends Controller
{
    public function index()
    {
        $today = now()->toDateString();
        $fromMonth = now()->startOfMonth()->toDateString();
        $toMonth = now()->endOfMonth()->toDateString();

        $ordersToday = [];
        $orderRes = ApiClient::get('order', '/api/orders', ['tanggal' => $today], false);
        if ($orderRes && $orderRes->successful()) {
            $ordersToday = $orderRes->json('data') ?? [];
        }

        $monthlyIncome = 0;
        $monthlyTransactions = 0;
        $incomeRes = ApiClient::get('payment', '/api/reports/income', ['from' => $fromMonth, 'to' => $toMonth], false);
        if ($incomeRes && $incomeRes->successful()) {
            $monthlyIncome = (int) ($incomeRes->json('data.total_pendapatan') ?? 0);
            $monthlyTransactions = (int) ($incomeRes->json('data.jumlah_transaksi') ?? 0);
        }

        $pendingPayments = [];
        $payRes = ApiClient::get('payment', '/api/payments', ['status' => 'menunggu'], false);
        if ($payRes && $payRes->successful()) {
            $pendingPayments = $payRes->json('data') ?? [];
        }

        $lowStocks = [];
        $stockRes = ApiClient::get('stock', '/api/stocks/menipis', [], false);
        if ($stockRes && $stockRes->successful()) {
            $lowStocks = $stockRes->json('data') ?? [];
        }

        return view('admin.dashboard', compact(
            'ordersToday',
            'monthlyIncome',
            'monthlyTransactions',
            'pendingPayments',
            'lowStocks'
        ));
    }
}
