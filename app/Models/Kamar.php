<?php

namespace App\Models;

use App\Enums\StatusKamar;
use App\Enums\TipeKamar;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use LogicException;
use Illuminate\Database\Eloquent\Collection;

/**
 * ABSTRACTION: kerangka umum semua jenis kamar.
 * Class ini tidak boleh di-new langsung.
 */
abstract class Kamar extends Model
{
    protected $table = 'kamars';

    protected $fillable = [
        'nomor_kamar',
        'luas',
        'harga_dasar',
        'biaya_fasilitas',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'tipe' => TipeKamar::class,
            'status' => StatusKamar::class,
            'luas' => 'float',
            'harga_dasar' => 'float',
            'biaya_fasilitas' => 'float',
        ];
    }

    /* ---------- ENCAPSULATION: validasi saat nilai diisi ---------- */

    protected function hargaDasar(): Attribute
    {
        return Attribute::make(
            set: function (float|int|string $nilai) {
                if ($nilai < 0) {
                    throw new InvalidArgumentException('Harga dasar tidak boleh negatif.');
                }
                return $nilai;
            },
        );
    }

    /* ---------- POLYMORPHISM: wajib di-override oleh turunan ---------- */

    abstract public function hitungHargaSewa(): float;

    abstract public function getLabelTipe(): string;

    /* ---------- Perilaku umum (diwariskan apa adanya) ---------- */

    public function isTersedia(): bool
    {
        return $this->status === StatusKamar::TERSEDIA;
    }

    public function tandaiTerisi(): void
    {
        if (! $this->isTersedia()) {
            throw new LogicException("Kamar {$this->nomor_kamar} tidak tersedia untuk dihuni.");
        }
        $this->status = StatusKamar::TERISI;
        $this->save();
    }

    public function tandaiTersedia(): void
    {
        $this->status = StatusKamar::TERSEDIA;
        $this->save();
    }

    public function tandaiPerbaikan(): void
    {
        $this->status = StatusKamar::PERBAIKAN;
        $this->save();
    }

        /**
     * Ambil semua kamar (Standar dan VIP) sebagai objek turunan yang tepat.
     * Dipakai karena Kamar abstrak, jadi Kamar::all() tidak bisa dipanggil.
     */
    public static function semua(): Collection
    {
        return (new KamarStandar)->newQueryWithoutScopes()->get();
    }

    public static function cari(int $id): ?Kamar
    {
        return (new KamarStandar)->newQueryWithoutScopes()->find($id);
    }

    /**
     * Saat data dibaca dari database, buat objek sesuai kolom "tipe":
     * baris 'vip' menjadi KamarVIP, selain itu KamarStandar.
     * (Karena Kamar abstrak, ia tidak bisa langsung di-instansiasi.)
     */
    public function newFromBuilder($attributes = [], $connection = null)
    {
        $attributes = (array) $attributes;

        $kelas = ($attributes['tipe'] ?? null) === TipeKamar::VIP->value
            ? KamarVIP::class
            : KamarStandar::class;

        $model = new $kelas;
        $model->exists = true;
        $model->setRawAttributes($attributes, true);
        $model->setConnection($connection ?: $this->getConnectionName());

        return $model;
    }
}