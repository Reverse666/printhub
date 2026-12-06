@extends('layouts.app')

@section('title', 'Kelola Pesanan')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Kelola Pesanan</h1>
            <p class="text-xs text-slate-500 mt-1">Pantau dan perbarui status pesanan pelanggan.</p>
        </div>

        <form method="GET" action="{{ route('admin.orders.index') }}" class="flex flex-wrap items-center gap-2">
            <select name="status" class="rounded-xl border border-slate-200 px-3 py-2 text-xs bg-white">
                <option value="">Semua Status</option>
                @foreach(['diterima', 'dicetak', 'selesai', 'diambil', 'dibatalkan'] as $st)
                <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>
                @endforeach
            </select>
            <input type="date" name="tanggal" value="{{ request('tanggal') }}" class="rounded-xl border border-slate-200 px-3 py-2 text-xs bg-white">
            <button type="submit" class="px-4 py-2 rounded-xl bg-brand-900 text-white text-xs font-semibold hover:bg-brand-800 transition">Filter</button>
            @if(request('status') || request('tanggal'))
            <a href="{{ route('admin.orders.index') }}" class="px-3 py-2 rounded-xl bg-slate-100 text-slate-600 text-xs font-semibold">Reset</a>
            @endif
        </form>
    </div>

    @if(!empty($serviceUnavailable))
    <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-800 text-xs">
        Layanan pesanan sedang tidak tersedia. Silakan coba beberapa saat lagi.
    </div>
    @elseif(empty($orders))
    <div class="bg-white rounded-2xl p-12 text-center border border-slate-100 shadow-sm">
        <p class="text-sm font-semibold text-slate-700">Belum ada pesanan yang sesuai</p>
        <p class="text-xs text-slate-400 mt-1">Coba ubah filter status atau tanggal.</p>
    </div>
    @else
    <div class="space-y-3">
        @foreach($orders as $order)
        @php
            $statusStyles = [
                'diterima' => 'bg-slate-100 text-slate-700',
                'dicetak' => 'bg-blue-50 text-blue-700',
                'selesai' => 'bg-emerald-50 text-emerald-700',
                'diambil' => 'bg-teal-100 text-teal-800',
                'dibatalkan' => 'bg-rose-50 text-rose-700',
            ];
            $badge = $statusStyles[$order['status']] ?? 'bg-slate-100 text-slate-700';
        @endphp
        <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-1">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-sm font-bold text-slate-800">{{ $order['kode'] }}</span>
                    <span class="px-2.5 py-0.5 rounded-lg text-[11px] font-bold capitalize {{ $badge }}">{{ $order['status'] }}</span>
                </div>
                <p class="text-xs text-slate-600">Pelanggan: <span class="font-semibold">{{ $order['nama_pelanggan'] }}</span></p>
                <p class="text-[11px] text-slate-400">{{ \Carbon\Carbon::parse($order['created_at'])->translatedFormat('d M Y, H:i') }} &bull; {{ count($order['items'] ?? []) }} item</p>
            </div>

            <div class="flex items-center justify-between sm:justify-end gap-4">
                <div class="text-left sm:text-right">
                    <span class="text-[11px] text-slate-400 block">Total</span>
                    <span class="text-sm font-extrabold text-brand-900">Rp{{ number_format($order['total'], 0, ',', '.') }}</span>
                </div>
                <a href="{{ route('admin.orders.show', $order['id']) }}" class="px-4 py-2 rounded-xl bg-brand-900 hover:bg-brand-800 text-white text-xs font-semibold transition">
                    Kelola
                </a>
            </div>
        </div>
        @endforeach
    </div>
    @endif
</div>
@endsection
