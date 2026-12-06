<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\PriceOption;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Cetak Dokumen
        $dokumen = Product::create([
            'nama' => 'Cetak Dokumen',
            'jenis' => 'dokumen',
            'satuan' => 'lembar',
            'deskripsi' => 'Cetak dokumen dokumen hitam putih atau warna berbagai ukuran',
            'aktif' => true,
        ]);
        PriceOption::insert([
            [
                'product_id' => $dokumen->id,
                'ukuran' => 'A4',
                'warna' => 'bw',
                'harga_per_satuan' => 500,
                'bahan' => 'kertas_a4',
                'pemakaian_per_satuan' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'product_id' => $dokumen->id,
                'ukuran' => 'A4',
                'warna' => 'warna',
                'harga_per_satuan' => 1500,
                'bahan' => 'kertas_a4',
                'pemakaian_per_satuan' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'product_id' => $dokumen->id,
                'ukuran' => 'F4',
                'warna' => 'bw',
                'harga_per_satuan' => 600,
                'bahan' => 'kertas_f4',
                'pemakaian_per_satuan' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'product_id' => $dokumen->id,
                'ukuran' => 'A3',
                'warna' => 'bw',
                'harga_per_satuan' => 1500,
                'bahan' => 'kertas_a3',
                'pemakaian_per_satuan' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'product_id' => $dokumen->id,
                'ukuran' => 'A3',
                'warna' => 'warna',
                'harga_per_satuan' => 4000,
                'bahan' => 'kertas_a3',
                'pemakaian_per_satuan' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        // 2. Fotokopi
        $fotokopi = Product::create([
            'nama' => 'Fotokopi',
            'jenis' => 'fotokopi',
            'satuan' => 'lembar',
            'deskripsi' => 'Fotokopi dokumen berbagai ukuran',
            'aktif' => true,
        ]);
        PriceOption::insert([
            [
                'product_id' => $fotokopi->id,
                'ukuran' => 'A4',
                'warna' => 'bw',
                'harga_per_satuan' => 300,
                'bahan' => 'kertas_a4',
                'pemakaian_per_satuan' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'product_id' => $fotokopi->id,
                'ukuran' => 'F4',
                'warna' => 'bw',
                'harga_per_satuan' => 350,
                'bahan' => 'kertas_f4',
                'pemakaian_per_satuan' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        // 3. Banner
        $banner = Product::create([
            'nama' => 'Banner',
            'jenis' => 'banner',
            'satuan' => 'meter',
            'deskripsi' => 'Cetak banner spanduk per meter',
            'aktif' => true,
        ]);
        PriceOption::create([
            'product_id' => $banner->id,
            'ukuran' => '-',
            'warna' => '-',
            'harga_per_satuan' => 25000,
            'bahan' => 'vinyl_banner',
            'pemakaian_per_satuan' => 1,
        ]);

        // 4. Stiker
        $stiker = Product::create([
            'nama' => 'Stiker',
            'jenis' => 'stiker',
            'satuan' => 'lembar',
            'deskripsi' => 'Cetak stiker lembaran A3',
            'aktif' => true,
        ]);
        PriceOption::create([
            'product_id' => $stiker->id,
            'ukuran' => 'A3',
            'warna' => '-',
            'harga_per_satuan' => 8000,
            'bahan' => 'kertas_stiker',
            'pemakaian_per_satuan' => 1,
        ]);

        // 5. Kartu Nama
        $kartuNama = Product::create([
            'nama' => 'Kartu Nama',
            'jenis' => 'kartu_nama',
            'satuan' => 'pcs',
            'deskripsi' => 'Cetak kartu nama per pcs',
            'aktif' => true,
        ]);
        PriceOption::create([
            'product_id' => $kartuNama->id,
            'ukuran' => '-',
            'warna' => '-',
            'harga_per_satuan' => 350,
            'bahan' => 'kertas_kartu',
            'pemakaian_per_satuan' => 1,
        ]);

        // 6. Undangan
        $undangan = Product::create([
            'nama' => 'Undangan',
            'jenis' => 'undangan',
            'satuan' => 'pcs',
            'deskripsi' => 'Cetak kartu undangan per pcs',
            'aktif' => true,
        ]);
        PriceOption::create([
            'product_id' => $undangan->id,
            'ukuran' => '-',
            'warna' => '-',
            'harga_per_satuan' => 2500,
            'bahan' => 'kertas_undangan',
            'pemakaian_per_satuan' => 1,
        ]);
    }
}
