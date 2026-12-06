@extends('layouts.app')

@section('title', 'Kelola Stok Bahan')

@section('content')
<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-800">Kelola Stok Bahan</h1>
        <p class="text-xs text-slate-500 mt-1">Pantau ketersediaan bahan cetak, lakukan restock, dan lihat riwayat keluar masuk.</p>
    </div>

    @if(!empty($lowStocks))
    <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs">
        <strong>Perhatian:</strong> Ada {{ count($lowStocks) }} bahan dengan stok menipis (di bawah atau sama dengan batas minimum).
    </div>
    @endif

    <!-- Form Tambah Bahan -->
    <div class="bg-white rounded-2xl p-6 border border-slate-100 shadow-sm space-y-4">
        <h2 class="text-sm font-bold text-slate-800">Tambah Bahan Baru</h2>
        <form action="{{ route('admin.stocks.store') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
            @csrf
            <div>
                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Kunci Bahan</label>
                <input type="text" name="bahan" required placeholder="kertas_a4" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Nama Bahan</label>
                <input type="text" name="nama" required placeholder="Kertas HVS A4" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Satuan</label>
                <select name="satuan" required class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs bg-white">
                    <option value="lembar">Lembar</option>
                    <option value="meter">Meter</option>
                    <option value="pcs">Pcs</option>
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Stok Awal</label>
                <input type="number" step="0.01" name="jumlah" required min="0" value="0" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Batas Min</label>
                <input type="number" step="0.01" name="batas_minimum" required min="0" value="10" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
            </div>
            <button type="submit" class="px-4 py-2.5 rounded-xl bg-brand-900 hover:bg-brand-800 text-white text-xs font-semibold transition">
                + Tambah
            </button>
        </form>
    </div>

    @if(!empty($serviceUnavailable))
    <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-800 text-xs">
        Layanan stok sedang tidak tersedia.
    </div>
    @elseif(empty($stocks))
    <div class="bg-white rounded-2xl p-12 text-center border border-slate-100 shadow-sm">
        <p class="text-sm font-semibold text-slate-700">Belum ada data stok bahan</p>
        <p class="text-xs text-slate-400 mt-1">Tambahkan bahan melalui formulir di atas.</p>
    </div>
    @else
    <div class="space-y-3">
        @foreach($stocks as $stock)
        @php $isLow = $stock['jumlah'] <= $stock['batas_minimum']; @endphp
        <div class="bg-white rounded-2xl p-5 border {{ $isLow ? 'border-rose-200' : 'border-slate-100' }} shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="space-y-1">
                <div class="flex items-center gap-2">
                    <span class="text-sm font-bold text-slate-800">{{ $stock['nama'] }}</span>
                    <span class="px-2 py-0.5 rounded-md text-[11px] font-mono bg-slate-100 text-slate-600">{{ $stock['bahan'] }}</span>
                    @if($isLow)
                    <span class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-rose-50 text-rose-700">Menipis</span>
                    @endif
                </div>
                <p class="text-xs text-slate-600">
                    Stok: <strong class="{{ $isLow ? 'text-rose-600' : 'text-brand-900' }}">{{ $stock['jumlah'] }} {{ $stock['satuan'] }}</strong>
                    &bull; Batas Minimum: {{ $stock['batas_minimum'] }} {{ $stock['satuan'] }}
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <form action="{{ route('admin.stocks.restock', $stock['id']) }}" method="POST" class="flex items-center gap-1.5">
                    @csrf
                    <input type="number" step="0.01" name="jumlah" min="0.01" required placeholder="+ Jumlah" class="w-24 rounded-xl border border-slate-200 px-2.5 py-1.5 text-xs">
                    <input type="text" name="keterangan" placeholder="Catatan" class="w-28 rounded-xl border border-slate-200 px-2.5 py-1.5 text-xs">
                    <button type="submit" class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">Restock</button>
                </form>
                <a href="{{ route('admin.stocks.movements', $stock['id']) }}" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">
                    Riwayat
                </a>
                <form action="{{ route('admin.stocks.destroy', $stock['id']) }}" method="POST" onsubmit="return confirm('Hapus bahan {{ $stock['nama'] }}?');">
                    @csrf @method('DELETE')
                    <button type="submit" class="px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-semibold">Hapus</button>
                </form>
            </div>
        </div>
        @endforeach
    </div>
    @endif
</div>
@endsection
