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
    Schema::create('users', function (Blueprint $table) {
    $table->id();
    $table->string('nama', 100);
    $table->string('username', 50)->nullable()->unique();
    $table->string('no_hp', 20)->nullable()->unique();
    $table->string('password');
    $table->enum('role', ['manajer', 'kasir', 'pelanggan']);
    $table->boolean('must_change_password')->default(false);
    $table->rememberToken();
    $table->timestamps();
});

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
