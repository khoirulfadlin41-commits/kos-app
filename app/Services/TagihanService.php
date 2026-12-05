<?php

namespace App\Services;

use App\Enums\StatusBayar;
use App\Models\Pembayaran;
use App\Models\Penghuni;
use App\Models\Tagihan;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use LogicException;

class TagihanService
{
    public function terbitkan(Penghuni $penghuni, string $periode): Tagihan
    {
        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $periode)) {
            throw new InvalidArgumentException('Format periode harus YYYY-MM, contoh 2026-11.');
        }
        if (! $penghuni->isAktif()) {
            throw new LogicException('Penghuni sudah tidak aktif.');
        }

        $kamar = $penghuni->kamar;
        if ($kamar === null) {
            throw new LogicException('Penghuni belum punya kamar.');
        }

        $sudahAda = Tagihan::where('penghuni_id', $penghuni->id)
            ->where('periode', $periode)
            ->exists();
        if ($sudahAda) {
            throw new LogicException("Tagihan periode {$periode} sudah ada.");
        }

        return Tagihan::create([
            'penghuni_id' => $penghuni->id,
            'periode' => $periode,
            'jumlah' => $kamar->hitungHargaSewa(),   // POLYMORPHISM
            'denda' => 0,
            'jatuh_tempo' => $this->hitungJatuhTempo($penghuni, $periode),
            'status' => StatusBayar::BELUM_BAYAR,
        ]);
    }

    public function perbaruiStatus(Tagihan $tagihan): Tagihan
    {
        if ($tagihan->status === StatusBayar::LUNAS) {
            return $tagihan;  
        }

        $tagihan->denda = $tagihan->hitungDenda();

        if ($tagihan->sisaTagihan() <= 0) {
            $tagihan->status = StatusBayar::LUNAS;
        } elseif ($tagihan->sudahLewatJatuhTempo()) {
            $tagihan->status = StatusBayar::TERLAMBAT;
        } else {
            $tagihan->status = StatusBayar::BELUM_BAYAR;
        }

        $tagihan->save();

        return $tagihan;
    }

    public function catatPembayaran(Tagihan $tagihan, float $jumlah, string $metode, ?string $tanggal = null): Pembayaran
    {
        if ($tagihan->status === StatusBayar::LUNAS) {
            throw new LogicException('Tagihan sudah lunas.');
        }

        return $tagihan->pembayarans()->create([
            'tanggal' => $tanggal ?? today()->toDateString(),
            'jumlah_bayar' => $jumlah,
            'metode' => $metode,
            'terverifikasi' => false,
        ]);
    }

    public function verifikasiPembayaran(Pembayaran $pembayaran): Tagihan
    {
        return DB::transaction(function () use ($pembayaran) {
            $pembayaran->verifikasi();

            return $this->perbaruiStatus($pembayaran->tagihan);
        });
    }

    private function hitungJatuhTempo(Penghuni $penghuni, string $periode): CarbonImmutable
    {
        $awal = CarbonImmutable::createFromFormat('!Y-m', $periode);
        $hari = min($penghuni->tgl_masuk->day, $awal->daysInMonth);

        return $awal->day($hari);
    }
}