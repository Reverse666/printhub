<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'kode',
        'user_id',
        'nama_pelanggan',
        'total',
        'status',
        'estimasi_selesai',
        'catatan',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'total' => 'integer',
        'estimasi_selesai' => 'datetime',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public static function generateKode(): string
    {
        $prefix = 'PRT-' . date('Ymd') . '-';
        $lastOrder = static::where('kode', 'like', $prefix . '%')
            ->orderBy('id', 'desc')
            ->first();

        $sequence = 1;
        if ($lastOrder) {
            $lastNumber = (int) substr($lastOrder->kode, strlen($prefix));
            $sequence = $lastNumber + 1;
        }

        return $prefix . str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }
}
