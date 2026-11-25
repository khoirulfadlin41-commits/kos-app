<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Penghuni extends Model
{
    protected $table = 'penghunis';

    protected $fillable = ['user_id', 'kamar_id', 'nama', 'no_hp', 'tgl_masuk', 'tgl_keluar'];

    protected function casts(): array
    {
        return [
            'tgl_masuk' => 'immutable_date',
            'tgl_keluar' => 'immutable_date',
        ];
    }

    /**
     * ASSOCIATION: Penghuni menempati satu Kamar.
     * Pakai KamarStandar + withoutGlobalScopes karena Kamar abstrak;
     * hasilnya tetap KamarVIP / KamarStandar yang tepat (via newFromBuilder).
     */
    public function kamar(): BelongsTo
    {
        return $this->belongsTo(KamarStandar::class, 'kamar_id')->withoutGlobalScopes();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** ASSOCIATION: Penghuni menerima banyak Tagihan (model Tagihan dibuat Regina). */
    public function tagihans(): HasMany
    {
        return $this->hasMany(Tagihan::class);
    }

    public function isAktif(): bool
    {
        return $this->tgl_keluar === null;
    }
}