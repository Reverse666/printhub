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
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->enum('jenis', ['dokumen', 'fotokopi', 'banner', 'stiker', 'kartu_nama', 'undangan']);
            $table->enum('satuan', ['lembar', 'pcs', 'meter']);
            $table->text('deskripsi')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('price_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('ukuran');
            $table->enum('warna', ['bw', 'warna', '-']);
            $table->unsignedInteger('harga_per_satuan');
            $table->string('bahan');
            $table->decimal('pemakaian_per_satuan', 8, 2)->default(1);
            $table->timestamps();

            $table->unique(['product_id', 'ukuran', 'warna']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('price_options');
        Schema::dropIfExists('products');
    }
};
