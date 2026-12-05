<?php

namespace App\Models;

use App\Enums\StatusBayar;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tagihan extends Model
{
    public const TARIF_DENDA_PER_HARI = 0.01;  
    public const BATAS_DENDA = 0.10;           
    Protected $table = 'tagihans';
    Protected $fillable = ['penghuni_id', 'periode', 'jumlah', 'denda', 'jatuh_tempo', 'status'];
    protected function casts(): array
    {
        return [
            'jumlah' => 'float',
            'denda' => 'float',
            'jatuh_tempo' => 'immutable_date',
            'status' => StatusBayar::class,
        ];
    }

    public function penghuni(): BelongsTo
    {
        return $this->belongsTo(penghuni::class);
    }

    public function pembayaran(): HasMany
    {
        return $this->hasMany(pambayaran::class);
    }
        public function totalTagihan(): float
    {
        return $this->jumlah + $this->denda;
    }
    
    public function totalDibayar(): float
    {
        return (float) $this->pembayarans()
            ->where('terverifikasi', true)
            ->sum('jumlah_bayar');
    }

    public function sisaTagihan(): float
    {
        return max(0, $this->totalTagihan() - $this->totalDibayar());
    }

    public function sudahLewatJatuhTempo(): bool
    {
        return today()->greaterThan($this->jatuh_tempo);
    }

    public function hitungDenda(): float
    {
        if (! $this->sudahLewatJatuhTempo()) {
            return 0.0;
        }

        $hariTerlambat = (int) $this->jatuh_tempo->diffInDays(today());
        $denda = $this->jumlah * self::TARIF_DENDA_PER_HARI * $hariTerlambat;
        $batas = $this->jumlah * self::BATAS_DENDA;

        return min($denda, $batas);
    }
}
