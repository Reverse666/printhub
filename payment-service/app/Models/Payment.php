<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'user_id',
        'jumlah',
        'metode',
        'bukti',
        'status',
        'catatan_admin',
        'diverifikasi_oleh',
    ];

    protected $casts = [
        'order_id' => 'integer',
        'user_id' => 'integer',
        'jumlah' => 'integer',
        'diverifikasi_oleh' => 'integer',
    ];
}
