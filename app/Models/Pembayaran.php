<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use InvalidArgumentException;
use LogicException;

class Pembayaran extends Model
{
    protected $table = 'pembayarans';
    protected $fillable = ['tagihan_id', 'tanggal', 'jumlah_bayar', 'metode', 'terverifikasi'];
    protected function casts(): array
    {
        return [
            'tanggal' => 'immutable_date',
            'jumlah_bayar' => 'float',
            'terverifikasi' => 'boolean',
        ];
    }

    protected function jumlahBayar(): Attribute
    {
        return Attribute::make(
            set: function (float| int| string $nilai) {
                if ($nilai <= 0) {
                    throw new InvalidArgumentException('jumlah bayar harus lebih dari nol.');
                }
                return $nilai;
            },
        );
    }

    public function tagihan(): BelongsTo
    {
        return $this->belongsTo(Tagihan::class);
    }

    public function isTerverifikasi(): bool
    {
        return $this->terverifikasi === true;
    }

    public function verifikasi(): void
    {
        if ($this->isTerverifikasi()) {
            throw new LogicException('pembayaran ini sudah diverifikasi.');
        }
        $this->terverifikasi = true;
        $this->save();
    }
    
    public function cetakKuitansi(): array
    {
        if (! $this->isTerverifikasi()) {
            throw new LogicException('Kuitansi hanya bisa dicetak untuk pembayaran yang sudah diverifikasi.');
        }

        return [
            'nomor' => 'KWT-' . str_pad((string) $this->id, 4, '0', STR_PAD_LEFT),
            'nama_penghuni' => $this->tagihan->penghuni->nama,
            'periode' => $this->tagihan->periode,
            'tanggal' => $this->tanggal->format('d-m-Y'),
            'jumlah' => $this->jumlah_bayar,
            'metode' => $this->metode,
        ];
    }
}
