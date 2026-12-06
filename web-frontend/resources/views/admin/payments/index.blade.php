@extends('layouts.app')

@section('title', 'Verifikasi Pembayaran')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Verifikasi Pembayaran</h1>
            <p class="text-xs text-slate-500 mt-1">Periksa bukti transfer dan kelola status pembayaran pelanggan.</p>
        </div>

        <form method="GET" action="{{ route('admin.payments.index') }}" class="flex items-center gap-2">
            <select name="status" class="rounded-xl border border-slate-200 px-3 py-2 text-xs bg-white">
                <option value="">Semua Status</option>
                @foreach(['menunggu', 'diterima', 'ditolak'] as $st)
                <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>
                @endforeach
            </select>
            <button type="submit" class="px-4 py-2 rounded-xl bg-brand-900 text-white text-xs font-semibold hover:bg-brand-800 transition">Filter</button>
        </form>
    </div>

    @if(!empty($serviceUnavailable))
    <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-800 text-xs">
        Layanan pembayaran sedang tidak tersedia.
    </div>
    @elseif(empty($payments))
    <div class="bg-white rounded-2xl p-12 text-center border border-slate-100 shadow-sm">
        <p class="text-sm font-semibold text-slate-700">Belum ada data pembayaran</p>
        <p class="text-xs text-slate-400 mt-1">Pembayaran yang diunggah pelanggan akan muncul di sini.</p>
    </div>
    @else
    <div class="space-y-3">
        @foreach($payments as $pay)
        @php
            $badge = match($pay['status']) {
                'diterima' => 'bg-emerald-50 text-emerald-700',
                'ditolak' => 'bg-rose-50 text-rose-700',
                default => 'bg-blue-50 text-blue-700',
            };
        @endphp
        <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="space-y-1">
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('admin.orders.show', $pay['order_id']) }}" class="text-sm font-bold text-brand-900 hover:underline">
                        Pesanan #{{ $pay['order_id'] }}
                    </a>
                    <span class="px-2.5 py-0.5 rounded-lg text-[11px] font-bold uppercase bg-slate-100 text-slate-700">{{ $pay['metode'] }}</span>
                    <span class="px-2.5 py-0.5 rounded-lg text-[11px] font-bold capitalize {{ $badge }}">{{ $pay['status'] }}</span>
                </div>
                <p class="text-sm font-extrabold text-slate-800">Rp{{ number_format($pay['jumlah'], 0, ',', '.') }}</p>
                <p class="text-[11px] text-slate-400">{{ \Carbon\Carbon::parse($pay['created_at'])->translatedFormat('d M Y, H:i') }}</p>
                @if(!empty($pay['catatan_admin']))
                <p class="text-xs text-rose-600 bg-rose-50 px-2.5 py-1 rounded-lg inline-block mt-1">Catatan: {{ $pay['catatan_admin'] }}</p>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if(!empty($pay['bukti']))
                <a href="{{ route('payments.bukti', $pay['id']) }}" target="_blank" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition">
                    Lihat Bukti
                </a>
                @endif

                @if($pay['status'] === 'menunggu')
                <form action="{{ route('admin.payments.verify', $pay['id']) }}" method="POST">
                    @csrf @method('PATCH')
                    <input type="hidden" name="status" value="diterima">
                    <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold transition">
                        Terima
                    </button>
                </form>

                <form action="{{ route('admin.payments.verify', $pay['id']) }}" method="POST" class="flex items-center gap-1.5">
                    @csrf @method('PATCH')
                    <input type="hidden" name="status" value="ditolak">
                    <input type="text" name="catatan_admin" placeholder="Alasan penolakan..." required class="rounded-xl border border-slate-200 px-3 py-2 text-xs w-40">
                    <button type="submit" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold transition">
                        Tolak
                    </button>
                </form>
                @endif
            </div>
        </div>
        @endforeach
    </div>
    @endif
</div>
@endsection
