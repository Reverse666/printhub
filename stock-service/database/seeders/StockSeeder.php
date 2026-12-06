<?php

namespace Database\Seeders;

use App\Models\Stock;
use Illuminate\Database\Seeder;

class StockSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['bahan' => 'kertas_a4', 'nama' => 'Kertas HVS A4', 'satuan' => 'lembar', 'jumlah' => 5000, 'batas_minimum' => 500],
            ['bahan' => 'kertas_f4', 'nama' => 'Kertas HVS F4', 'satuan' => 'lembar', 'jumlah' => 3000, 'batas_minimum' => 300],
            ['bahan' => 'kertas_a3', 'nama' => 'Kertas A3', 'satuan' => 'lembar', 'jumlah' => 1000, 'batas_minimum' => 100],
            ['bahan' => 'vinyl_banner', 'nama' => 'Vinyl Banner', 'satuan' => 'meter', 'jumlah' => 50, 'batas_minimum' => 5],
            ['bahan' => 'kertas_stiker', 'nama' => 'Kertas Stiker A3', 'satuan' => 'lembar', 'jumlah' => 200, 'batas_minimum' => 20],
            ['bahan' => 'kertas_kartu', 'nama' => 'Kertas Kartu Nama', 'satuan' => 'pcs', 'jumlah' => 500, 'batas_minimum' => 50],
            ['bahan' => 'kertas_undangan', 'nama' => 'Kertas Undangan', 'satuan' => 'pcs', 'jumlah' => 500, 'batas_minimum' => 50],
        ];

        foreach ($items as $item) {
            Stock::updateOrCreate(['bahan' => $item['bahan']], $item);
        }
    }
}
