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
        Schema::create('tagihans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penghuni_id')->constrained('penghunis')->cascadeOnDelete();
            $table->string('periode', 7);             // contoh: 2026-11
            $table->decimal('jumlah', 12, 2);
            $table->decimal('denda', 12, 2)->default(0);
            $table->date('jatuh_tempo');
            $table->string('status')->default('belum_bayar');
            $table->timestamps();

            $table->unique(['penghuni_id', 'periode']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tagihans');
    }
};
