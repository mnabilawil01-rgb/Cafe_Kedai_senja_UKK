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
        Schema::create('bahan', function (Blueprint $table) {
    $table->id();
    $table->string('nama_bahan', 100)->unique();
    $table->decimal('stok', 10, 2)->default(0);
    $table->decimal('stok_minimum', 10, 2)->default(0);
    $table->enum('satuan', ['g', 'ml', 'pcs']);
    $table->decimal('harga_per_satuan', 14, 4)->default(0);
    $table->dateTime('harga_diperbarui_pada')->nullable();
    $table->timestamps();
});

        
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bahan');
    }
};
