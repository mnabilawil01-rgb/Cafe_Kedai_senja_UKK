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
       Schema::create('pesanan', function (Blueprint $table) {
    $table->id();
    $table->string('kode_pesanan')->unique();
    $table->foreignId('kasir_id')->nullable()->constrained('users')->onDelete('set null');
    $table->foreignId('pelanggan_id')->nullable()->constrained('users')->onDelete('set null');
    $table->dateTime('tanggal');
    $table->integer('no_meja');
    $table->enum('metode_pembayaran', ['Tunai', 'QRIS']);
    $table->enum('status', ['Baru', 'Diproses', 'Selesai', 'Dibatalkan'])->default('Baru');
    $table->decimal('subtotal', 12, 2);
    $table->decimal('biaya_layanan', 12, 2);
    $table->decimal('pajak', 12, 2);
    $table->decimal('total', 12, 2);
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pesanan');
    }
};
