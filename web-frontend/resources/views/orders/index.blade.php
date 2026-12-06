@extends('layouts.app')

@section('title', 'Pesanan Saya')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Pesanan Saya</h1>
            <p class="text-xs text-slate-500 mt-1">Pantau status pencetakan dokumen dan riwayat pesanan Anda.</p>
        </div>
        <a href="{{ route('orders.create') }}" 
           class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-brand-900 hover:bg-brand-800 text-white font-medium text-xs transition duration-200 shadow-sm flex-shrink-0">
            + Buat Pesanan Baru
        </a>
    </div>

    @if(empty($orders))
    <div class="bg-white rounded-2xl p-12 text-center border border-slate-100 shadow-sm">
        <div class="w-16 h-16 mx-auto rounded-full bg-slate-50 flex items-center justify-center text-slate-400 mb-4">
            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
            </svg>
        </div>
        <h3 class="text-base font-semibold text-slate-700">Belum Ada Pesanan</h3>
        <p class="text-xs text-slate-500 mt-1 mb-6">Anda belum pernah membuat pesanan pencetakan sebelumnya.</p>
        <a href="{{ route('orders.create') }}" 
           class="inline-flex items-center justify-center px-5 py-2.5 rounded-xl bg-brand-900 text-white font-semibold text-xs hover:bg-brand-800 transition shadow-sm">
            Mulai Cetak Sekarang
        </a>
    </div>
    @else
    <div class="space-y-4">
        @foreach($orders as $order)
        <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm hover:shadow-md transition duration-200">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-3 border-b border-slate-100 gap-2">
                <div class="flex items-center space-x-3">
                    <span class="font-bold text-sm text-slate-800 tracking-tight">{{ $order['kode'] }}</span>
                    <span class="text-xs text-slate-400">
                        {{ \Carbon\Carbon::parse($order['created_at'])->translatedFormat('d M Y, H:i') }}
                    </span>
                </div>

                <!-- Status Badge -->
                <div>
                    @php
                        $statusStyles = [
                            'diterima' => 'bg-slate-100 text-slate-700 border-slate-200',
                            'dicetak' => 'bg-blue-50 text-blue-700 border-blue-200',
                            'selesai' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                            'diambil' => 'bg-teal-50 text-teal-800 border-teal-200',
                            'dibatalkan' => 'bg-rose-50 text-rose-700 border-rose-200',
                        ];
                        $badgeStyle = $statusStyles[$order['status']] ?? 'bg-slate-100 text-slate-700 border-slate-200';
                    @endphp
                    <span class="px-3 py-1 rounded-full text-[11px] font-semibold border {{ $badgeStyle }} capitalize">
                        {{ $order['status'] }}
                    </span>
                </div>
            </div>

            <div class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="space-y-1">
                    @foreach($order['items'] ?? [] as $item)
                    <div class="text-xs text-slate-700">
                        <span class="font-semibold">{{ $item['nama_produk'] }}</span>
                        <span class="text-slate-400">&times; {{ $item['kuantitas'] }}</span>
                        <span class="text-slate-400">
                            ({{ $item['spesifikasi']['ukuran'] ?? '-' }} / {{ ($item['spesifikasi']['warna'] ?? '-') === 'bw' ? 'B/W' : (($item['spesifikasi']['warna'] ?? '-') === 'warna' ? 'Warna' : '-') }})
                        </span>
                    </div>
                    @endforeach
                    @if(!empty($order['catatan']))
                    <p class="text-[11px] text-slate-400 italic">"{{ $order['catatan'] }}"</p>
                    @endif
                </div>

                <div class="flex items-center justify-between sm:justify-end sm:space-x-6">
                    <div class="text-right">
                        <div class="text-[11px] text-slate-400 uppercase tracking-wider">Total</div>
                        <div class="text-base font-bold text-brand-900">
                            Rp{{ number_format($order['total'], 0, ',', '.') }}
                        </div>
                    </div>

                    <a href="{{ route('orders.show', $order['id']) }}" 
                       class="px-4 py-2 rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-200 text-slate-700 text-xs font-semibold transition">
                        Detail &rarr;
                    </a>
                </div>
            </div>
        </div>
        @endforeach
    </div>
    @endif
</div>
@endsection
