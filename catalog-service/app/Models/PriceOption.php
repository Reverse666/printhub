<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PriceOption extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'ukuran',
        'warna',
        'harga_per_satuan',
        'bahan',
        'pemakaian_per_satuan',
    ];

    protected $casts = [
        'harga_per_satuan' => 'integer',
        'pemakaian_per_satuan' => 'float',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
