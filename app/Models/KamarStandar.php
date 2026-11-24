<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;

/** INHERITANCE: mewarisi semua atribut dan perilaku Kamar. */
class KamarStandar extends Kamar
{
    protected $attributes = [
        'tipe' => 'standar',
        'status' => 'tersedia',
    ];

    protected static function booted(): void
    {
        // KamarStandar::all() hanya mengembalikan kamar bertipe standar
        static::addGlobalScope('tipe', fn (Builder $q) => $q->where('tipe', 'standar'));
    }

    public function hitungHargaSewa(): float
    {
        return $this->harga_dasar; // hanya harga dasar
    }

    public function getLabelTipe(): string
    {
        return 'Standar';
    }
}