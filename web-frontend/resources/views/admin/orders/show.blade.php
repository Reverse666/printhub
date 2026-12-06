@extends('layouts.app')

@section('title', 'Kelola Pesanan ' . $order['kode'])

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <a href="{{ route('admin.orders.index') }}" class="text-xs text-slate-500 hover:text-brand-900 inline-flex items-center space-x-1">
        <span>&larr;</span>
        <span>Kembali ke Daftar Pesanan</span>
    </a>

    <!-- Info Pesanan & Ubah Status -->
    <div class="bg-white rounded-2xl p-6 border border-slate-100 shadow-sm space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-100 pb-4">
            <div>
                <h1 class="text-xl font-extrabold text-slate-800">{{ $order['kode'] }}</h1>
                <p class="text-xs text-slate-500 mt-1">Pelanggan: <span class="font-semibold text-slate-700">{{ $order['nama_pelanggan'] }}</span></p>
            </div>
            <div class="text-left sm:text-right">
                <span class="text-xs text-slate-400 block">Total Tagihan</span>
                <span class="text-xl font-extrabold text-brand-900">Rp{{ number_format($order['total'], 0, ',', '.') }}</span>
            </div>
        </div>

        <!-- Form Transisi Status -->
        @php
            $nextOptions = match($order['status']) {
                'diterima' => ['dicetak' => 'Proses Cetak (Kurangi Stok)', 'dibatalkan' => 'Batalkan Pesanan'],
                'dicetak' => ['selesai' => 'Selesai Cetak'],
                'selesai' => ['diambil' => 'Sudah Diambil (Wajib Lunas)'],
                default => [],
            };
        @endphp

        @if(!empty($nextOptions))
        <form action="{{ route('admin.orders.status', $order['id']) }}" method="POST" class="p-4 rounded-xl bg-slate-50 border border-slate-200/70 space-y-3">
            @csrf
            @method('PATCH')
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Ubah Status ke</label>
                    <select name="status" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs bg-white">
                        @foreach($nextOptions as $val => $label)
                        <option value="{{ $val }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Estimasi Selesai (Opsional)</label>
                    <input type="datetime-local" name="estimasi_selesai" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs bg-white">
                </div>
                <button type="submit" class="px-4 py-2.5 rounded-xl bg-brand-900 hover:bg-brand-800 text-white text-xs font-semibold transition">
                    Simpan Status
                </button>
            </div>
        </form>
        @else
        <div class="p-3 rounded-xl bg-slate-50 text-xs text-slate-600">
            Status pesanan saat ini: <strong class="capitalize">{{ $order['status'] }}</strong> (final).
        </div>
        @endif

        <!-- Rincian Item -->
        <div class="divide-y divide-slate-100 border border-slate-100 rounded-xl overflow-hidden">
            @foreach($order['items'] ?? [] as $item)
            <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <div class="text-xs font-bold text-slate-800">{{ $item['nama_produk'] }}</div>
                    <div class="text-[11px] text-slate-500">
                        {{ $item['spesifikasi']['ukuran'] ?? '-' }} &bull; {{ $item['spesifikasi']['warna'] ?? '-' }}
                        @if(!empty($item['spesifikasi']['bolak_balik'])) &bull; Bolak-Balik @endif
                        &bull; Bahan: {{ $item['bahan'] }} ({{ $item['kebutuhan_bahan'] }})
                    </div>
                </div>
                <div class="text-xs font-bold text-brand-900">
                    {{ $item['kuantitas'] }} &times; Rp{{ number_format($item['harga_per_satuan'], 0, ',', '.') }} = Rp{{ number_format($item['subtotal'], 0, ',', '.') }}
                </div>
            </div>
            @endforeach
        </div>
    </div>

    <!-- File Cetak -->
    <div class="bg-white rounded-2xl p-6 border border-slate-100 shadow-sm space-y-4">
        <h2 class="text-base font-bold text-slate-800">File Cetak ({{ count($files) }})</h2>
        @if(empty($files))
        <p class="text-xs text-slate-400">Belum ada file yang diunggah pelanggan.</p>
        @else
        <div class="divide-y divide-slate-100 border border-slate-100 rounded-xl">
            @foreach($files as $file)
            <div class="p-3 flex items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-bold text-slate-800">{{ $file['nama_asli'] }}</p>
                    <p class="text-[11px] text-slate-400">
                        {{ number_format($file['ukuran'] / 1024, 1) }} KB
                        @if(!is_null($file['jumlah_halaman'])) &bull; {{ $file['jumlah_halaman'] }} halaman @endif
                    </p>
                </div>
                <a href="{{ route('files.download', $file['id']) }}" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-xs font-semibold text-slate-700">Unduh</a>
            </div>
            @endforeach
        </div>
        @endif
    </div>

    <!-- Pembayaran & Catat Tunai -->
    <div class="bg-white rounded-2xl p-6 border border-slate-100 shadow-sm space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="text-base font-bold text-slate-800">Status Pembayaran: <span class="uppercase text-brand-900">{{ str_replace('_', ' ', $paymentStatus) }}</span></h2>
            @if($order['status'] !== 'dibatalkan' && $paymentStatus !== 'lunas')
            <form action="{{ route('admin.orders.tunai', $order['id']) }}" method="POST" onsubmit="return confirm('Catat pembayaran tunai sebesar Rp{{ number_format($order['total'], 0, ',', '.') }}?');">
                @csrf
                <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold transition">
                    Catat Bayar Tunai
                </button>
            </form>
            @endif
        </div>

        @if(empty($payments))
        <p class="text-xs text-slate-400">Belum ada riwayat pembayaran.</p>
        @else
        <div class="divide-y divide-slate-100 border border-slate-100 rounded-xl">
            @foreach($payments as $pay)
            <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-bold text-slate-800 uppercase">{{ $pay['metode'] }} &bull; Rp{{ number_format($pay['jumlah'], 0, ',', '.') }} &bull; <span class="capitalize">{{ $pay['status'] }}</span></p>
                    @if(!empty($pay['catatan_admin']))
                    <p class="text-xs text-rose-600 mt-1">Catatan: {{ $pay['catatan_admin'] }}</p>
                    @endif
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    @if(!empty($pay['bukti']))
                    <a href="{{ route('payments.bukti', $pay['id']) }}" target="_blank" class="px-3 py-1.5 rounded-xl bg-slate-100 text-xs font-semibold text-slate-700">Lihat Bukti</a>
                    @endif
                    @if($pay['status'] === 'menunggu')
                    <form action="{{ route('admin.payments.verify', $pay['id']) }}" method="POST">
                        @csrf @method('PATCH')
                        <input type="hidden" name="status" value="diterima">
                        <button type="submit" class="px-3 py-1.5 rounded-xl bg-emerald-600 text-white text-xs font-semibold">Terima</button>
                    </form>
                    <form action="{{ route('admin.payments.verify', $pay['id']) }}" method="POST" class="flex items-center gap-1">
                        @csrf @method('PATCH')
                        <input type="hidden" name="status" value="ditolak">
                        <input type="text" name="catatan_admin" placeholder="Alasan tolak" required class="rounded-xl border border-slate-200 px-2.5 py-1 text-xs w-32">
                        <button type="submit" class="px-3 py-1.5 rounded-xl bg-rose-600 text-white text-xs font-semibold">Tolak</button>
                    </form>
                    @endif
                </div>
            </div>
            @endforeach
        </div>
        @endif
    </div>
</div>
@endsection
