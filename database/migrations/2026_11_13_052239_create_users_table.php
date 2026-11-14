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
    $table->string('username', 50)->nullable()->unique();
    $table->enum('role', ['pelanggan', 'manajer', 'kasir']);
    $table->string('no_hp', 20)->nullable()->unique();
    $table->string('password');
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
