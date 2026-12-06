<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'product_id',
        'nama_produk',
        'spesifikasi',
        'kuantitas',
        'harga_per_satuan',
        'subtotal',
        'bahan',
        'kebutuhan_bahan',
    ];

    protected $casts = [
        'spesifikasi' => 'array',
        'product_id' => 'integer',
        'kuantitas' => 'integer',
        'harga_per_satuan' => 'integer',
        'subtotal' => 'integer',
        'kebutuhan_bahan' => 'float',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
