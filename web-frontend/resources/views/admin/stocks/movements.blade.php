@extends('layouts.app')

@section('title', 'Riwayat Stok ' . ($stock['nama'] ?? ''))

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <a href="{{ route('admin.stocks.index') }}" class="text-xs text-slate-500 hover:text-brand-900 inline-flex items-center space-x-1">
        <span>&larr;</span>
        <span>Kembali ke Kelola Stok</span>
    </a>

    <div class="bg-white rounded-2xl p-6 border border-slate-100 shadow-sm space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-4">
            <div>
                <h1 class="text-xl font-bold text-slate-800">Riwayat Stok: {{ $stock['nama'] ?? '-' }}</h1>
                <p class="text-xs text-slate-500 mt-0.5">Kode: {{ $stock['bahan'] ?? '-' }}</p>
            </div>
            <div class="text-right">
                <span class="text-xs text-slate-400 block">Stok Saat Ini</span>
                <span class="text-lg font-extrabold text-brand-900">{{ $stock['jumlah'] ?? 0 }} {{ $stock['satuan'] ?? '' }}</span>
            </div>
        </div>

        @if(empty($movements))
        <div class="text-center py-8 text-xs text-slate-400">
            Belum ada riwayat keluar masuk untuk bahan ini.
        </div>
        @else
        <div class="divide-y divide-slate-100 border border-slate-100 rounded-xl overflow-hidden">
            @foreach($movements as $mov)
            <div class="p-4 flex items-center justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="px-2 py-0.5 rounded-md text-[11px] font-bold uppercase {{ $mov['tipe'] === 'masuk' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                            {{ $mov['tipe'] }}
                        </span>
                        <span class="text-xs font-semibold text-slate-800">{{ $mov['keterangan'] ?? '-' }}</span>
                    </div>
                    <p class="text-[11px] text-slate-400 mt-1">
                        {{ \Carbon\Carbon::parse($mov['created_at'])->translatedFormat('d M Y, H:i') }}
                        @if(!empty($mov['order_id'])) &bull; Pesanan #{{ $mov['order_id'] }} @endif
                    </p>
                </div>
                <span class="text-sm font-extrabold {{ $mov['tipe'] === 'masuk' ? 'text-emerald-600' : 'text-rose-600' }}">
                    {{ $mov['tipe'] === 'masuk' ? '+' : '-' }}{{ $mov['jumlah'] }} {{ $stock['satuan'] ?? '' }}
                </span>
            </div>
            @endforeach
        </div>
        @endif
    </div>
</div>
@endsection
