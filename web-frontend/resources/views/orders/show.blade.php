@extends('layouts.app')

@section('title', 'Detail Pesanan ' . $order['kode'])

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Tombol Kembali & Judul -->
    <div class="flex items-center justify-between">
        <a href="{{ route('orders.index') }}" class="text-xs text-slate-500 hover:text-brand-900 inline-flex items-center space-x-1">
            <span>&larr;</span>
            <span>Kembali ke Pesanan Saya</span>
        </a>

        @if($order['status'] === 'diterima')
        <form action="{{ route('orders.batal', $order['id']) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan pesanan ini?');">
            @csrf
            <button type="submit" class="text-xs font-semibold text-rose-600 hover:text-rose-800 bg-rose-50 hover:bg-rose-100 border border-rose-200 px-3 py-1.5 rounded-xl transition">
                Batalkan Pesanan
            </button>
        </form>
        @endif
    </div>

    <!-- Kartu Status & Info Utama -->
    <div class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-100 shadow-sm space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-6 border-b border-slate-100 gap-4">
            <div>
                <span class="text-xs text-slate-400 block uppercase tracking-wider">Kode Pesanan</span>
                <h1 class="text-2xl font-extrabold text-slate-800 tracking-tight">{{ $order['kode'] }}</h1>
                <p class="text-xs text-slate-500 mt-1">
                    Dipesan pada {{ \Carbon\Carbon::parse($order['created_at'])->translatedFormat('l, d F Y - H:i') }}
                </p>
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
                <span class="px-4 py-2 rounded-xl text-xs font-bold border {{ $badgeStyle }} capitalize inline-block">
                    Status: {{ $order['status'] }}
                </span>
            </div>
        </div>

        @if(!empty($order['estimasi_selesai']))
        <div class="p-4 rounded-xl bg-blue-50 border border-blue-100 flex items-center space-x-3 text-xs text-blue-800">
            <svg class="w-5 h-5 text-blue-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            <div>
                <span class="font-bold">Estimasi Selesai Cetak:</span>
                <span>{{ \Carbon\Carbon::parse($order['estimasi_selesai'])->translatedFormat('d M Y, H:i') }} WIB</span>
            </div>
        </div>
        @endif

        <!-- Rincian Item Pesanan -->
        <div>
            <h2 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-3">Rincian Item Cetak</h2>
            <div class="divide-y divide-slate-100 border border-slate-100 rounded-xl overflow-hidden">
                @foreach($order['items'] ?? [] as $item)
                <div class="p-4 bg-slate-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="space-y-1">
                        <div class="font-bold text-sm text-slate-800">{{ $item['nama_produk'] }}</div>
                        <div class="text-xs text-slate-500">
                            Ukuran: <span class="font-medium text-slate-700">{{ $item['spesifikasi']['ukuran'] ?? '-' }}</span> &bull; 
                            Warna: <span class="font-medium text-slate-700">{{ ($item['spesifikasi']['warna'] ?? '-') === 'bw' ? 'Hitam Putih' : (($item['spesifikasi']['warna'] ?? '-') === 'warna' ? 'Full Warna' : '-') }}</span>
                            @if(!empty($item['spesifikasi']['bolak_balik']))
                            &bull; <span class="font-medium text-brand-900">Bolak-Balik</span>
                            @endif
                        </div>
                        <div class="text-xs text-slate-500">
                            Jumlah Halaman/Satuan: <span class="font-medium text-slate-700">{{ $item['spesifikasi']['jumlah'] ?? 1 }}</span> &bull; 
                            Salinan: <span class="font-medium text-slate-700">{{ $item['spesifikasi']['salinan'] ?? 1 }}</span>
                        </div>
                    </div>

                    <div class="text-left sm:text-right">
                        <div class="text-xs text-slate-400">
                            {{ $item['kuantitas'] }} &times; Rp{{ number_format($item['harga_per_satuan'], 0, ',', '.') }}
                        </div>
                        <div class="text-sm font-bold text-brand-900">
                            Rp{{ number_format($item['subtotal'], 0, ',', '.') }}
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>

        @if(!empty($order['catatan']))
        <div class="p-4 rounded-xl bg-slate-50 border border-slate-100">
            <span class="text-xs font-semibold text-slate-500 block uppercase tracking-wider mb-1">Catatan Pesanan:</span>
            <p class="text-xs text-slate-700 italic">{{ $order['catatan'] }}</p>
        </div>
        @endif

        <!-- Ringkasan Total Pembayaran -->
        <div class="pt-4 border-t border-slate-100 flex items-center justify-between">
            <span class="text-sm font-semibold text-slate-600">Total Pembayaran</span>
            <span class="text-2xl font-extrabold text-brand-900">
                Rp{{ number_format($order['total'], 0, ',', '.') }}
            </span>
        </div>
    </div>

    <!-- Kartu File Cetak -->
    <div class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-100 shadow-sm space-y-5">
        <div class="flex items-center justify-between border-b border-slate-100 pb-4">
            <div>
                <h2 class="text-base font-bold text-slate-800">File Cetak</h2>
                <p class="text-xs text-slate-500 mt-0.5">Unggah dokumen yang ingin dicetak (PDF, DOC, DOCX, JPG, PNG &bull; Maks 20 MB, maks 5 file)</p>
            </div>
            <span class="text-xs font-semibold text-slate-500 bg-slate-100 px-3 py-1 rounded-full">
                {{ count($files ?? []) }} / 5 File
            </span>
        </div>

        @if(!empty($fileServiceUnavailable))
        <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs">
            Layanan file sedang tidak tersedia saat ini. Silakan coba beberapa saat lagi.
        </div>
        @else
            <!-- Form Unggah File (hanya saat status diterima dan < 5 file) -->
            @if($order['status'] === 'diterima' && count($files ?? []) < 5)
            <form action="{{ route('orders.files.upload', $order['id']) }}" method="POST" enctype="multipart/form-data" class="p-4 rounded-xl bg-slate-50 border border-dashed border-slate-200 space-y-3">
                @csrf
                <div class="flex flex-col sm:flex-row sm:items-center gap-3">
                    <input type="file" name="file" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" required
                           class="block w-full text-xs text-slate-600 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-brand-50 file:text-brand-900 hover:file:bg-brand-100 cursor-pointer">
                    <button type="submit" class="px-5 py-2.5 bg-brand-900 hover:bg-brand-800 text-white text-xs font-semibold rounded-xl transition shadow-sm flex-shrink-0">
                        Unggah File
                    </button>
                </div>
                @error('file')
                <p class="text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </form>
            @elseif($order['status'] === 'diterima' && count($files ?? []) >= 5)
            <div class="p-3 rounded-xl bg-slate-50 text-slate-600 text-xs">
                Batas maksimal 5 file per pesanan sudah tercapai.
            </div>
            @endif

            <!-- Daftar File Terunggah -->
            @if(empty($files))
            <div class="text-center py-8 text-xs text-slate-400">
                Belum ada file yang diunggah untuk pesanan ini.
            </div>
            @else
            <div class="divide-y divide-slate-100 border border-slate-100 rounded-xl overflow-hidden">
                @foreach($files as $file)
                <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-slate-50/70 transition">
                    <div class="flex items-start space-x-3 min-w-0">
                        <div class="w-9 h-9 rounded-xl bg-brand-50 text-brand-900 flex items-center justify-center flex-shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-slate-800 truncate">{{ $file['nama_asli'] }}</p>
                            <div class="flex flex-wrap items-center gap-2 mt-1 text-[11px] text-slate-500">
                                <span>
                                    @if($file['ukuran'] >= 1048576)
                                        {{ number_format($file['ukuran'] / 1048576, 2) }} MB
                                    @else
                                        {{ number_format($file['ukuran'] / 1024, 1) }} KB
                                    @endif
                                </span>
                                @if(!is_null($file['jumlah_halaman']))
                                <span class="px-2 py-0.5 rounded-md bg-blue-50 text-blue-700 font-semibold">
                                    {{ $file['jumlah_halaman'] }} halaman
                                </span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center space-x-2 flex-shrink-0">
                        <a href="{{ route('files.download', $file['id']) }}" 
                           class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition">
                            Unduh
                        </a>
                        @if($order['status'] === 'diterima')
                        <form action="{{ route('files.destroy', $file['id']) }}" method="POST" onsubmit="return confirm('Hapus file ini?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-semibold transition">
                                Hapus
                            </button>
                        </form>
                        @endif
                    </div>
                </div>
                @endforeach
            </div>
            @endif
        @endif
    </div>

    <!-- Kartu Pembayaran -->
    <div class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-100 shadow-sm space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between border-b border-slate-100 pb-4 gap-3">
            <div>
                <h2 class="text-base font-bold text-slate-800">Pembayaran</h2>
                <p class="text-xs text-slate-500 mt-0.5">Unggah bukti transfer sesuai total tagihan (JPG, PNG, PDF &bull; Maks 2 MB)</p>
            </div>
            @php
                $payBadgeStyles = [
                    'belum_bayar' => 'bg-amber-50 text-amber-700 border-amber-200',
                    'menunggu_verifikasi' => 'bg-blue-50 text-blue-700 border-blue-200',
                    'lunas' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                ];
                $payLabels = [
                    'belum_bayar' => 'Belum Bayar',
                    'menunggu_verifikasi' => 'Menunggu Verifikasi',
                    'lunas' => 'Lunas',
                ];
                $payBadge = $payBadgeStyles[$paymentStatus ?? 'belum_bayar'] ?? $payBadgeStyles['belum_bayar'];
                $payLabel = $payLabels[$paymentStatus ?? 'belum_bayar'] ?? 'Belum Bayar';
            @endphp
            <span class="px-3.5 py-1.5 rounded-xl text-xs font-bold border {{ $payBadge }} inline-block self-start sm:self-auto">
                {{ $payLabel }}
            </span>
        </div>

        @if(!empty($paymentServiceUnavailable))
        <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs">
            Layanan pembayaran sedang tidak tersedia saat ini. Silakan coba beberapa saat lagi.
        </div>
        @else
            @if($order['status'] !== 'dibatalkan' && ($paymentStatus ?? 'belum_bayar') === 'belum_bayar')
            <form action="{{ route('orders.payments.upload', $order['id']) }}" method="POST" enctype="multipart/form-data" class="p-4 rounded-xl bg-slate-50 border border-dashed border-slate-200 space-y-3">
                @csrf
                <input type="hidden" name="jumlah" value="{{ $order['total'] }}">
                <div class="flex items-center justify-between text-xs text-slate-600">
                    <span>Nominal Transfer:</span>
                    <span class="font-bold text-brand-900 text-sm">Rp{{ number_format($order['total'], 0, ',', '.') }}</span>
                </div>
                <div class="flex flex-col sm:flex-row sm:items-center gap-3">
                    <input type="file" name="bukti" accept=".jpg,.jpeg,.png,.pdf" required
                           class="block w-full text-xs text-slate-600 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-brand-50 file:text-brand-900 hover:file:bg-brand-100 cursor-pointer">
                    <button type="submit" class="px-5 py-2.5 bg-brand-900 hover:bg-brand-800 text-white text-xs font-semibold rounded-xl transition shadow-sm flex-shrink-0">
                        Unggah Bukti Bayar
                    </button>
                </div>
                @error('bukti')
                <p class="text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </form>
            @elseif(($paymentStatus ?? 'belum_bayar') === 'menunggu_verifikasi')
            <div class="p-4 rounded-xl bg-blue-50 border border-blue-100 text-blue-800 text-xs">
                Bukti pembayaran Anda sedang dalam proses verifikasi oleh admin.
            </div>
            @elseif(($paymentStatus ?? 'belum_bayar') === 'lunas')
            <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-100 text-emerald-800 text-xs font-medium">
                Pembayaran telah lunas. Terima kasih!
            </div>
            @endif

            @if(!empty($payments))
            <div class="space-y-2">
                <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider">Riwayat Pembayaran</h3>
                <div class="divide-y divide-slate-100 border border-slate-100 rounded-xl overflow-hidden">
                    @foreach($payments as $pay)
                    <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="space-y-1">
                            <div class="flex items-center space-x-2">
                                <span class="text-xs font-bold text-slate-800 uppercase">{{ $pay['metode'] }}</span>
                                <span class="text-xs font-semibold text-brand-900">Rp{{ number_format($pay['jumlah'], 0, ',', '.') }}</span>
                                @php
                                    $itemStatusClass = match($pay['status']) {
                                        'diterima' => 'bg-emerald-50 text-emerald-700',
                                        'ditolak' => 'bg-rose-50 text-rose-700',
                                        default => 'bg-blue-50 text-blue-700',
                                    };
                                @endphp
                                <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold capitalize {{ $itemStatusClass }}">
                                    {{ $pay['status'] }}
                                </span>
                            </div>
                            <p class="text-[11px] text-slate-400">
                                {{ \Carbon\Carbon::parse($pay['created_at'])->translatedFormat('d M Y, H:i') }}
                            </p>
                            @if(!empty($pay['catatan_admin']))
                            <p class="text-xs text-rose-600 bg-rose-50 px-2.5 py-1 rounded-lg mt-1">
                                Catatan Admin: {{ $pay['catatan_admin'] }}
                            </p>
                            @endif
                        </div>

                        @if(!empty($pay['bukti']))
                        <a href="{{ route('payments.bukti', $pay['id']) }}" target="_blank"
                           class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition self-start sm:self-auto">
                            Lihat Bukti
                        </a>
                        @endif
                    </div>
                    @endforeach
                </div>
            </div>
            @endif
        @endif
    </div>
</div>
@endsection
