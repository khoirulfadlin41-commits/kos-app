<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;

class KamarVIP extends Kamar
{
    protected $attributes = [
        'tipe' => 'vip',
        'status' => 'tersedia',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope('tipe', fn (Builder $q) => $q->where('tipe', 'vip'));
    }

    /** OVERRIDE: VIP = harga dasar + biaya fasilitas */
    public function hitungHargaSewa(): float
    {
        return $this->harga_dasar + $this->biaya_fasilitas;
    }

    public function getLabelTipe(): string
    {
        return 'VIP';
    }
}