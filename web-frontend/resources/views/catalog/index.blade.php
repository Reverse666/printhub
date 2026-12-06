@extends('layouts.app')

@section('title', 'Katalog Layanan Cetak')

@section('content')
<div class="space-y-6">
    <!-- Header banner -->
    <div class="bg-gradient-to-r from-brand-900 to-brand-700 rounded-2xl p-6 sm:p-8 text-white shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight">Katalog Layanan Cetak</h1>
            <p class="text-brand-100 text-sm mt-1">Pilih layanan percetakan berkualitas dengan harga transparan dan kalkulasi instan.</p>
        </div>
        <a href="{{ route('orders.create') }}" 
           class="inline-flex items-center justify-center px-5 py-3 rounded-xl bg-white text-brand-900 font-semibold text-sm hover:bg-brand-50 transition shadow-sm flex-shrink-0">
            Mulai Pesanan Baru &rarr;
        </a>
    </div>

    <!-- Product Grid -->
    @if(empty($products))
    <div class="bg-white rounded-2xl p-12 text-center border border-slate-100 shadow-sm">
        <div class="w-16 h-16 mx-auto rounded-full bg-slate-100 flex items-center justify-center text-slate-400 mb-4">
            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"></path>
            </svg>
        </div>
        <h3 class="text-lg font-semibold text-slate-700">Belum Ada Produk</h3>
        <p class="text-sm text-slate-500 mt-1">Saat ini belum ada produk aktif yang tersedia di katalog.</p>
    </div>
    @else
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @foreach($products as $product)
        <div class="bg-white rounded-2xl border border-slate-100 shadow-sm flex flex-col justify-between hover:shadow-md transition duration-200 overflow-hidden">
            <div class="p-6">
                <div class="flex items-start justify-between gap-2">
                    <h3 class="text-lg font-bold text-slate-800">{{ $product['nama'] }}</h3>
                    <span class="px-2.5 py-1 text-[11px] font-semibold rounded-lg bg-brand-50 text-brand-800 uppercase tracking-wide">
                        {{ $product['satuan'] }}
                    </span>
                </div>
                <p class="text-xs text-slate-500 mt-2 line-clamp-2">
                    {{ $product['deskripsi'] ?? 'Layanan cetak berkualitas tinggi.' }}
                </p>

                <!-- Daftar Opsi Harga -->
                <div class="mt-4 pt-4 border-t border-slate-100">
                    <span class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider block mb-2">Pilihan Opsi & Harga:</span>
                    <div class="space-y-1.5 max-h-40 overflow-y-auto pr-1">
                        @foreach($product['price_options'] ?? [] as $option)
                        <div class="flex items-center justify-between text-xs py-1 px-2 rounded-lg bg-slate-50 border border-slate-100">
                            <span class="text-slate-700 font-medium">
                                {{ $option['ukuran'] !== '-' ? $option['ukuran'] : 'Standar' }}
                                @if($option['warna'] !== '-')
                                    <span class="text-slate-400">({{ $option['warna'] === 'bw' ? 'Hitam Putih' : 'Warna' }})</span>
                                @endif
                            </span>
                            <span class="font-bold text-brand-900">
                                Rp{{ number_format($option['harga_per_satuan'], 0, ',', '.') }}
                            </span>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Footer Card: Tombol Pesan -->
            <div class="p-6 pt-0 mt-2">
                <a href="{{ route('orders.create', ['product_id' => $product['id']]) }}" 
                   class="w-full inline-flex items-center justify-center py-2.5 px-4 rounded-xl bg-brand-900 hover:bg-brand-800 text-white font-medium text-xs transition duration-200 shadow-sm">
                    Pesan Produk Ini
                </a>
            </div>
        </div>
        @endforeach
    </div>
    @endif
</div>
@endsection
