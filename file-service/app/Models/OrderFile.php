<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrderFile extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'user_id',
        'nama_asli',
        'file_path',
        'mime',
        'ukuran',
        'jumlah_halaman',
    ];

    protected $casts = [
        'order_id' => 'integer',
        'user_id' => 'integer',
        'ukuran' => 'integer',
        'jumlah_halaman' => 'integer',
    ];
}
