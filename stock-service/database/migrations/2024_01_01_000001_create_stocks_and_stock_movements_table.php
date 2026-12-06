<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stocks', function (Blueprint $table) {
            $table->id();
            $table->string('bahan')->unique();
            $table->string('nama');
            $table->enum('satuan', ['lembar', 'meter', 'pcs']);
            $table->decimal('jumlah', 12, 2)->default(0);
            $table->decimal('batas_minimum', 12, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_id')->constrained('stocks')->cascadeOnDelete();
            $table->enum('tipe', ['masuk', 'keluar']);
            $table->decimal('jumlah', 12, 2);
            $table->unsignedBigInteger('order_id')->nullable()->index();
            $table->string('keterangan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('stocks');
    }
};
