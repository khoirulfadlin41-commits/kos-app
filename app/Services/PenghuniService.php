<?php

namespace App\Services;

use App\Models\Kamar;
use App\Models\Penghuni;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use LogicException;

/**
 * Logika bisnis penghuni: check-in dan check-out.
 *
 * Aturan penting:
 * - Kamar abstrak diambil lewat Kamar::cari(), bukan Kamar::find().
 * - Status kamar hanya diubah lewat method model (tandaiTerisi/tandaiTersedia).
 * - Setiap operasi yang menyentuh penghuni + kamar berjalan dalam satu transaction.
 */
class PenghuniService
{
    /**
     * Check-in penghuni baru ke kamar yang tersedia.
     *
     * @param  array{nama: string, no_hp: string, tgl_masuk: string, user_id?: int|null}  $data
     */
    public function checkIn(array $data, int $kamarId): Penghuni
    {
        foreach (['nama', 'no_hp', 'tgl_masuk'] as $field) {
            if (empty($data[$field])) {
                throw new InvalidArgumentException("Field {$field} wajib diisi.");
            }
        }

        return DB::transaction(function () use ($data, $kamarId): Penghuni {
            $kamar = Kamar::cari($kamarId);

            if (! $kamar instanceof Kamar) {
                throw (new ModelNotFoundException)->setModel(Kamar::class, [$kamarId]);
            }

            if (! $kamar->isTersedia()) {
                throw new LogicException("Kamar {$kamar->nomor_kamar} tidak tersedia untuk dihuni.");
            }

            $penghuni = Penghuni::create([
                'nama' => $data['nama'],
                'no_hp' => $data['no_hp'],
                'tgl_masuk' => $data['tgl_masuk'],
                'user_id' => $data['user_id'] ?? null,
                'kamar_id' => $kamar->id,
            ]);

            // Encapsulation: jangan menyentuh kolom status langsung.
            $kamar->tandaiTerisi();

            return $penghuni->load('kamar');
        });
    }

    /**
     * Check-out penghuni dan mengembalikan kamarnya menjadi tersedia.
     */
    public function checkOut(int $penghuniId, ?string $tanggalKeluar = null): Penghuni
    {
        return DB::transaction(function () use ($penghuniId, $tanggalKeluar): Penghuni {
            $penghuni = Penghuni::findOrFail($penghuniId);

            if (! $penghuni->isAktif()) {
                throw new LogicException("Penghuni {$penghuni->nama} sudah check-out.");
            }

            $penghuni->tgl_keluar = $tanggalKeluar ?? now()->toDateString();
            $penghuni->save();

            $kamar = Kamar::cari($penghuni->kamar_id);

            if ($kamar instanceof Kamar) {
                // Encapsulation: pakai method model, bukan assignment langsung.
                $kamar->tandaiTersedia();
            }

            return $penghuni->load('kamar');
        });
    }
}
