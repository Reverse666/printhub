@extends('layouts.app')

@section('title', 'Buat Pesanan Cetak')

@section('content')
<div class="max-w-4xl mx-auto space-y-6" 
     x-data="orderCalculator({{ json_encode($products) }}, {{ $selectedProductId ?? 'null' }})">
    
    <div>
        <h1 class="text-2xl font-bold text-slate-800">Form Pemesanan Cetak</h1>
        <p class="text-xs text-slate-500 mt-1">Konfigurasi pesanan Anda dan dapatkan kalkulasi harga transparan secara instan.</p>
    </div>

    <form action="{{ route('orders.store') }}" method="POST">
        @csrf

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Kolom Kiri: Pilihan Spesifikasi -->
            <div class="lg:col-span-2 space-y-6">
                <div class="bg-white rounded-2xl p-6 border border-slate-100 shadow-sm space-y-5">
                    <h2 class="text-sm font-bold text-slate-800 uppercase tracking-wider pb-3 border-b border-slate-100">
                        1. Spesifikasi Cetak
                    </h2>

                    <!-- 1. Pilih Produk -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                            Pilih Produk
                        </label>
                        <select name="items[0][product_id]" x-model="selectedProductId" @change="onProductChange()" required
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-brand-900 bg-white">
                            <option value="">-- Pilih Jenis Produk --</option>
                            <template x-for="p in products" :key="p.id">
                                <option :value="p.id" x-text="p.nama + ' (' + p.satuan + ')'"></option>
                            </template>
                        </select>
                    </div>

                    <!-- 2. Pilihan Ukuran & Warna (Tampil jika produk terpilih) -->
                    <div x-show="selectedProduct" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                                Ukuran
                            </label>
                            <select name="items[0][ukuran]" x-model="ukuran" @change="calculate()" required
                                    class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-brand-900 bg-white">
                                <template x-for="uk in availableUkuran" :key="uk">
                                    <option :value="uk" x-text="uk === '-' ? 'Standar / Default' : uk"></option>
                                </template>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                                Warna
                            </label>
                            <select name="items[0][warna]" x-model="warna" @change="calculate()" required
                                    class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-brand-900 bg-white">
                                <template x-for="w in availableWarna" :key="w">
                                    <option :value="w" x-text="w === 'bw' ? 'Hitam Putih (B/W)' : (w === 'warna' ? 'Full Warna' : 'Standar')"></option>
                                </template>
                            </select>
                        </div>
                    </div>

                    <!-- 3. Opsi Bolak-Balik (Hanya untuk satuan lembar) -->
                    <div x-show="isSatuanLembar" class="p-3.5 rounded-xl bg-slate-50 border border-slate-100 flex items-center justify-between">
                        <div>
                            <span class="text-xs font-semibold text-slate-700 block">Cetak Bolak-Balik</span>
                            <span class="text-[11px] text-slate-400">Hemat kertas dengan mencetak pada 2 sisi lembar</span>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="items[0][bolak_balik]" value="1" x-model="bolakBalik" @change="calculate()" class="sr-only peer">
                            <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-brand-900"></div>
                        </label>
                    </div>

                    <!-- 4. Jumlah & Salinan -->
                    <div x-show="selectedProduct" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5"
                                   x-text="isSatuanLembar ? 'Jumlah Halaman' : (selectedProduct?.satuan === 'meter' ? 'Panjang / Meter' : 'Jumlah (Pcs)')">
                            </label>
                            <input type="number" name="items[0][jumlah]" x-model.number="jumlah" @input="calculate()" min="1" required
                                   class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-brand-900">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                                Rangkap / Salinan (Set)
                            </label>
                            <input type="number" name="items[0][salinan]" x-model.number="salinan" @input="calculate()" min="1" required
                                   class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-brand-900">
                        </div>
                    </div>

                    <!-- 5. Catatan Tambahan -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                            Catatan untuk Operator (Opsional)
                        </label>
                        <textarea name="catatan" rows="3"
                                  class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-brand-900"
                                  placeholder="Contoh: Tolong jilid lakban hitam, potong rapi di tepi..."></textarea>
                    </div>
                </div>
            </div>

            <!-- Kolom Kanan: Rangkuman & Kalkulasi Realtime -->
            <div class="space-y-6">
                <div class="bg-white rounded-2xl p-6 border border-slate-100 shadow-sm sticky top-24 space-y-4">
                    <h2 class="text-sm font-bold text-slate-800 uppercase tracking-wider pb-3 border-b border-slate-100">
                        Estimasi Harga
                    </h2>

                    <!-- Loading state -->
                    <div x-show="isCalculating" class="text-center py-4 text-xs text-slate-400">
                        <span class="inline-block animate-spin mr-1">&#9696;</span> Menghitung harga...
                    </div>

                    <!-- Error kalkulasi -->
                    <div x-show="errorMessage && !isCalculating" class="p-3 rounded-xl bg-rose-50 text-rose-700 text-xs" x-text="errorMessage"></div>

                    <!-- Detail Rangkuman -->
                    <div x-show="calculatedData && !isCalculating" class="space-y-3 text-xs">
                        <div class="flex justify-between py-1 border-b border-slate-50">
                            <span class="text-slate-500">Produk:</span>
                            <span class="font-semibold text-slate-800 text-right" x-text="calculatedData?.nama_produk"></span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-50">
                            <span class="text-slate-500">Harga / Satuan:</span>
                            <span class="font-medium text-slate-700" x-text="formatRupiah(calculatedData?.harga_per_satuan)"></span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-50">
                            <span class="text-slate-500">Total Kuantitas:</span>
                            <span class="font-medium text-slate-700" x-text="calculatedData?.kuantitas + ' ' + (selectedProduct?.satuan || '')"></span>
                        </div>

                        <!-- Total Biaya -->
                        <div class="pt-3 border-t border-slate-100">
                            <div class="text-xs text-slate-400 uppercase tracking-wider mb-1">Total Biaya</div>
                            <div class="text-2xl font-extrabold text-brand-900" x-text="formatRupiah(calculatedData?.subtotal)"></div>
                        </div>

                        <!-- Tombol Submit -->
                        <button type="submit" :disabled="!calculatedData || isCalculating"
                                class="w-full mt-4 py-3 bg-brand-900 hover:bg-brand-800 disabled:bg-slate-300 text-white font-semibold text-sm rounded-xl transition duration-200 shadow-sm flex items-center justify-center space-x-1">
                            <span>Kirim Pesanan</span>
                            <span>&rarr;</span>
                        </button>
                    </div>

                    <!-- Empty state jika belum memilih produk -->
                    <div x-show="!selectedProduct && !isCalculating" class="text-center py-8 text-xs text-slate-400">
                        Silakan pilih produk untuk melihat rincian kalkulasi harga.
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
function orderCalculator(products, initialProductId) {
    return {
        products: products,
        selectedProductId: initialProductId || (products.length > 0 ? products[0].id : ''),
        selectedProduct: null,
        availableUkuran: [],
        availableWarna: [],
        ukuran: '',
        warna: '',
        bolakBalik: false,
        jumlah: 1,
        salinan: 1,
        isCalculating: false,
        calculatedData: null,
        errorMessage: '',

        init() {
            if (this.selectedProductId) {
                this.onProductChange();
            }
        },

        get isSatuanLembar() {
            return this.selectedProduct && this.selectedProduct.satuan === 'lembar';
        },

        onProductChange() {
            this.selectedProduct = this.products.find(p => p.id == this.selectedProductId);
            if (!this.selectedProduct) {
                this.availableUkuran = [];
                this.availableWarna = [];
                this.calculatedData = null;
                return;
            }

            const options = this.selectedProduct.price_options || [];
            
            // Ekstrak ukuran unik
            this.availableUkuran = [...new Set(options.map(o => o.ukuran))];
            this.ukuran = this.availableUkuran.length > 0 ? this.availableUkuran[0] : '-';

            // Update pilihan warna untuk ukuran ini
            this.updateAvailableWarna();

            this.calculate();
        },

        updateAvailableWarna() {
            const options = this.selectedProduct ? this.selectedProduct.price_options || [] : [];
            const filtered = options.filter(o => o.ukuran === this.ukuran);
            this.availableWarna = [...new Set(filtered.map(o => o.warna))];
            this.warna = this.availableWarna.length > 0 ? this.availableWarna[0] : '-';
        },

        async calculate() {
            if (!this.selectedProductId || !this.ukuran || !this.warna || this.jumlah < 1) {
                return;
            }

            this.isCalculating = true;
            this.errorMessage = '';

            try {
                const response = await fetch('{{ route("orders.calculate") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        product_id: this.selectedProductId,
                        ukuran: this.ukuran,
                        warna: this.warna,
                        bolak_balik: this.isSatuanLembar ? this.bolakBalik : false,
                        jumlah: this.jumlah,
                        salinan: this.salinan || 1,
                    })
                });

                const data = await response.json();

                if (response.ok && data.success) {
                    this.calculatedData = data.data;
                    this.errorMessage = '';
                } else {
                    this.calculatedData = null;
                    this.errorMessage = data.message || 'Kombinasi tidak tersedia.';
                }
            } catch (err) {
                this.calculatedData = null;
                this.errorMessage = 'Gagal menghubungi layanan kalkulator harga.';
            } finally {
                this.isCalculating = false;
            }
        },

        formatRupiah(value) {
            if (!value && value !== 0) return 'Rp0';
            return 'Rp' + Number(value).toLocaleString('id-ID');
        }
    }
}
</script>
@endpush
