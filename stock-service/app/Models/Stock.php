<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Stock extends Model
{
    use HasFactory;

    protected $fillable = [
        'bahan',
        'nama',
        'satuan',
        'jumlah',
        'batas_minimum',
    ];

    protected $casts = [
        'jumlah' => 'float',
        'batas_minimum' => 'float',
    ];

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }
}
