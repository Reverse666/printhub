<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('kode')->unique();
            $table->unsignedBigInteger('user_id');
            $table->string('nama_pelanggan');
            $table->unsignedInteger('total');
            $table->enum('status', ['diterima', 'dicetak', 'selesai', 'diambil', 'dibatalkan'])->default('diterima');
            $table->dateTime('estimasi_selesai')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->unsignedBigInteger('product_id');
            $table->string('nama_produk');
            $table->json('spesifikasi');
            $table->unsignedInteger('kuantitas');
            $table->unsignedInteger('harga_per_satuan');
            $table->unsignedInteger('subtotal');
            $table->string('bahan');
            $table->decimal('kebutuhan_bahan', 10, 2);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
