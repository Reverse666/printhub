@extends('layouts.app')

@section('title', 'Kelola Katalog')

@section('content')
<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-800">Kelola Katalog & Harga</h1>
        <p class="text-xs text-slate-500 mt-1">Tambah atau ubah produk cetak serta opsi ukuran, warna, dan pemakaian bahan.</p>
    </div>

    <!-- Form Tambah Produk -->
    <div class="bg-white rounded-2xl p-6 border border-slate-100 shadow-sm space-y-4">
        <h2 class="text-sm font-bold text-slate-800">Tambah Produk Baru</h2>
        <form action="{{ route('admin.catalog.products.store') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
            @csrf
            <div>
                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Nama Produk</label>
                <input type="text" name="nama" required placeholder="Misal: Cetak Poster" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Jenis</label>
                <select name="jenis" required class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs bg-white">
                    @foreach(['dokumen', 'fotokopi', 'banner', 'stiker', 'kartu_nama', 'undangan'] as $j)
                    <option value="{{ $j }}">{{ ucfirst(str_replace('_', ' ', $j)) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Satuan</label>
                <select name="satuan" required class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs bg-white">
                    <option value="lembar">Lembar</option>
                    <option value="pcs">Pcs</option>
                    <option value="meter">Meter</option>
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Deskripsi</label>
                <input type="text" name="deskripsi" placeholder="Opsional" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
            </div>
            <button type="submit" class="px-4 py-2.5 rounded-xl bg-brand-900 hover:bg-brand-800 text-white text-xs font-semibold transition">
                + Tambah Produk
            </button>
        </form>
    </div>

    @if(!empty($serviceUnavailable))
    <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-800 text-xs">
        Layanan katalog sedang tidak tersedia.
    </div>
    @elseif(empty($products))
    <div class="bg-white rounded-2xl p-12 text-center border border-slate-100 shadow-sm">
        <p class="text-sm font-semibold text-slate-700">Belum ada produk</p>
        <p class="text-xs text-slate-400 mt-1">Gunakan formulir di atas untuk menambahkan produk cetak.</p>
    </div>
    @else
    <div class="space-y-4">
        @foreach($products as $product)
        <div class="bg-white rounded-2xl p-6 border border-slate-100 shadow-sm space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 pb-4">
                <div>
                    <div class="flex items-center gap-2">
                        <h3 class="text-base font-bold text-slate-800">{{ $product['nama'] }}</h3>
                        <span class="px-2.5 py-0.5 rounded-lg text-[11px] font-semibold bg-slate-100 text-slate-600 capitalize">{{ str_replace('_', ' ', $product['jenis']) }}</span>
                        <span class="px-2.5 py-0.5 rounded-lg text-[11px] font-semibold bg-brand-50 text-brand-900">{{ $product['satuan'] }}</span>
                    </div>
                    @if(!empty($product['deskripsi']))
                    <p class="text-xs text-slate-500 mt-1">{{ $product['deskripsi'] }}</p>
                    @endif
                </div>
                <form action="{{ route('admin.catalog.products.destroy', $product['id']) }}" method="POST" onsubmit="return confirm('Hapus produk {{ $product['nama'] }}?');">
                    @csrf @method('DELETE')
                    <button type="submit" class="px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-semibold">Hapus Produk</button>
                </form>
            </div>

            <!-- Daftar Opsi Harga -->
            <div class="space-y-2">
                <h4 class="text-xs font-bold text-slate-500 uppercase tracking-wider">Opsi Harga</h4>
                @if(empty($product['price_options']))
                <p class="text-xs text-slate-400">Belum ada opsi harga.</p>
                @else
                <div class="divide-y divide-slate-100 border border-slate-100 rounded-xl">
                    @foreach($product['price_options'] as $opt)
                    <div class="p-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                        <div>
                            <span class="font-bold text-slate-800">{{ $opt['ukuran'] }}</span> &bull;
                            <span class="uppercase">{{ $opt['warna'] }}</span> &bull;
                            <span class="font-bold text-brand-900">Rp{{ number_format($opt['harga_per_satuan'], 0, ',', '.') }}</span> &bull;
                            <span class="text-slate-500">Bahan: {{ $opt['bahan'] }} ({{ $opt['pemakaian_per_satuan'] }})</span>
                        </div>
                        <form action="{{ route('admin.catalog.options.destroy', $opt['id']) }}" method="POST" onsubmit="return confirm('Hapus opsi harga ini?');">
                            @csrf @method('DELETE')
                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-50 text-rose-600 text-[11px] font-semibold">Hapus</button>
                        </form>
                    </div>
                    @endforeach
                </div>
                @endif

                <!-- Form Tambah Opsi Harga -->
                <form action="{{ route('admin.catalog.options.store', $product['id']) }}" method="POST" class="grid grid-cols-2 sm:grid-cols-6 gap-2 pt-2">
                    @csrf
                    <input type="text" name="ukuran" required placeholder="Ukuran (A4/-)" class="rounded-xl border border-slate-200 px-2.5 py-1.5 text-xs">
                    <select name="warna" required class="rounded-xl border border-slate-200 px-2.5 py-1.5 text-xs bg-white">
                        <option value="bw">BW</option>
                        <option value="warna">Warna</option>
                        <option value="-">-</option>
                    </select>
                    <input type="number" name="harga_per_satuan" required min="1" placeholder="Harga (Rp)" class="rounded-xl border border-slate-200 px-2.5 py-1.5 text-xs">
                    <input type="text" name="bahan" required placeholder="Kunci bahan" class="rounded-xl border border-slate-200 px-2.5 py-1.5 text-xs">
                    <input type="number" step="0.01" name="pemakaian_per_satuan" value="1" min="0.01" placeholder="Pemakaian" class="rounded-xl border border-slate-200 px-2.5 py-1.5 text-xs">
                    <button type="submit" class="px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold">+ Opsi</button>
                </form>
            </div>
        </div>
        @endforeach
    </div>
    @endif
</div>
@endsection
