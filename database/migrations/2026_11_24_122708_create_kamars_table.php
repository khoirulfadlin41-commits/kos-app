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
        Schema::create('kamars', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_kamar')->unique();
            $table->string('tipe');                                  // 'standar' atau 'vip'
            $table->decimal('luas', 5, 2);                           // m2
            $table->decimal('harga_dasar', 12, 2);
            $table->decimal('biaya_fasilitas', 12, 2)->default(0);   // dipakai KamarVIP
            $table->string('status')->default('tersedia');           // tersedia, terisi, perbaikan
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kamars');
    }
};
