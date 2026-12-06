@extends('layouts.app')

@section('title', 'Dashboard Admin')

@section('content')
<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-800">Dashboard Admin</h1>
        <p class="text-xs text-slate-500 mt-1">Ringkasan operasional PrintHub hari ini dan bulan ini.</p>
    </div>

    <!-- 4 Kartu Metrik -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <a href="{{ route('admin.orders.index', ['tanggal' => now()->toDateString()]) }}" class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm hover:border-brand-200 transition">
            <span class="text-xs font-medium text-slate-500">Pesanan Hari Ini</span>
            <div class="text-3xl font-extrabold text-brand-900 mt-2">{{ count($ordersToday) }}</div>
            <p class="text-[11px] text-slate-400 mt-1">{{ now()->translatedFormat('d F Y') }}</p>
        </a>

        <a href="{{ route('admin.payments.index', ['status' => 'diterima']) }}" class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm hover:border-brand-200 transition">
            <span class="text-xs font-medium text-slate-500">Pendapatan Bulan Ini</span>
            <div class="text-2xl font-extrabold text-emerald-700 mt-2">Rp{{ number_format($monthlyIncome, 0, ',', '.') }}</div>
            <p class="text-[11px] text-slate-400 mt-1">{{ $monthlyTransactions }} transaksi lunas</p>
        </a>

        <a href="{{ route('admin.payments.index', ['status' => 'menunggu']) }}" class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm hover:border-brand-200 transition">
            <span class="text-xs font-medium text-slate-500">Menunggu Verifikasi</span>
            <div class="text-3xl font-extrabold text-blue-700 mt-2">{{ count($pendingPayments) }}</div>
            <p class="text-[11px] text-slate-400 mt-1">Pembayaran transfer perlu dicek</p>
        </a>

        <a href="{{ route('admin.stocks.index') }}" class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm hover:border-brand-200 transition">
            <span class="text-xs font-medium text-slate-500">Stok Menipis</span>
            <div class="text-3xl font-extrabold {{ count($lowStocks) > 0 ? 'text-rose-600' : 'text-slate-800' }} mt-2">{{ count($lowStocks) }}</div>
            <p class="text-[11px] text-slate-400 mt-1">Bahan di bawah batas minimum</p>
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Pembayaran Menunggu Verifikasi -->
        <div class="bg-white rounded-2xl p-6 border border-slate-100 shadow-sm space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-bold text-slate-800">Pembayaran Menunggu Verifikasi</h2>
                <a href="{{ route('admin.payments.index', ['status' => 'menunggu']) }}" class="text-xs font-semibold text-brand-900 hover:underline">Lihat Semua</a>
            </div>

            @if(empty($pendingPayments))
            <div class="text-center py-8 text-xs text-slate-400">
                Tidak ada pembayaran yang menunggu verifikasi.
            </div>
            @else
            <div class="divide-y divide-slate-100">
                @foreach(array_slice($pendingPayments, 0, 5) as $pay)
                <div class="py-3 flex items-center justify-between gap-3">
                    <div>
                        <p class="text-xs font-bold text-slate-800">Pesanan #{{ $pay['order_id'] }}</p>
                        <p class="text-[11px] text-slate-500">Rp{{ number_format($pay['jumlah'], 0, ',', '.') }} &bull; {{ \Carbon\Carbon::parse($pay['created_at'])->translatedFormat('d M, H:i') }}</p>
                    </div>
                    <a href="{{ route('admin.orders.show', $pay['order_id']) }}" class="px-3 py-1.5 rounded-xl bg-brand-50 text-brand-900 text-xs font-semibold hover:bg-brand-100 transition">
                        Periksa
                    </a>
                </div>
                @endforeach
            </div>
            @endif
        </div>

        <!-- Stok Bahan Menipis -->
        <div class="bg-white rounded-2xl p-6 border border-slate-100 shadow-sm space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-bold text-slate-800">Peringatan Stok Menipis</h2>
                <a href="{{ route('admin.stocks.index') }}" class="text-xs font-semibold text-brand-900 hover:underline">Kelola Stok</a>
            </div>

            @if(empty($lowStocks))
            <div class="text-center py-8 text-xs text-slate-400">
                Semua stok bahan dalam kondisi aman.
            </div>
            @else
            <div class="divide-y divide-slate-100">
                @foreach($lowStocks as $stock)
                <div class="py-3 flex items-center justify-between gap-3">
                    <div>
                        <p class="text-xs font-bold text-slate-800">{{ $stock['nama'] }}</p>
                        <p class="text-[11px] text-slate-500">Kode: {{ $stock['bahan'] }} &bull; Min: {{ $stock['batas_minimum'] }} {{ $stock['satuan'] }}</p>
                    </div>
                    <span class="px-3 py-1 rounded-xl bg-rose-50 text-rose-700 text-xs font-bold">
                        Sisa {{ $stock['jumlah'] }} {{ $stock['satuan'] }}
                    </span>
                </div>
                @endforeach
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
