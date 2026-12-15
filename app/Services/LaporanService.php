<?php

namespace App\Services;

use App\Enums\StatusBayar;
use App\Enums\StatusKamar;
use App\Models\Kamar;
use App\Models\Pembayaran;
use App\Models\Tagihan;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class LaporanService
{
    // Service lain disuntikkan lewat constructor (dependency injection)
    public function __construct(private TagihanService $tagihanService)
    {
    }

    /** Tagihan yang akan jatuh tempo dalam $hari ke depan, dan yang sudah terlambat. */
    public function pengingat(int $hari = 3): array
    {
        $this->segarkanTagihan();

        $hariIni = now()->startOfDay();
        $batas = $hariIni->copy()->addDays($hari);

        $akan = $this->belumLunas()
            ->whereBetween('jatuh_tempo', [$hariIni->toDateString(), $batas->toDateString()])
            ->orderBy('jatuh_tempo')
            ->get()
            ->map(fn (Tagihan $t) => $this->baris($t) + [
                'sisa_hari' => abs((int) $hariIni->diffInDays($t->jatuh_tempo)),
            ])
            ->values()
            ->all();

        $terlambat = $this->belumLunas()
            ->where('status', StatusBayar::TERLAMBAT->value)
            ->orderBy('jatuh_tempo')
            ->get()
            ->map(fn (Tagihan $t) => $this->baris($t) + [
                'hari_terlambat' => abs((int) $t->jatuh_tempo->diffInDays($hariIni)),
            ])
            ->values()
            ->all();

        return [
            'hari_ke_depan'      => $hari,
            'akan_jatuh_tempo'   => $akan,
            'sudah_terlambat'    => $terlambat,
        ];
    }

    /** Daftar penghuni yang menunggak, dikelompokkan per penghuni. */
    public function tunggakan(): array
    {
        $this->segarkanTagihan();

        $perPenghuni = Tagihan::with('penghuni')
            ->where('status', StatusBayar::TERLAMBAT->value)
            ->get()
            ->groupBy('penghuni_id')
            ->map(function (Collection $kelompok) {
                $penghuni = $kelompok->first()->penghuni;

                return [
                    'penghuni_id'     => $penghuni?->id,
                    'nama'            => $penghuni?->nama,
                    'no_hp'           => $penghuni?->no_hp,
                    'jumlah_tagihan'  => $kelompok->count(),
                    'periode'         => $kelompok->pluck('periode')->sort()->values()->all(),
                    'total_tunggakan' => $kelompok->sum(fn (Tagihan $t) => $t->sisaTagihan()),
                ];
            })
            ->sortByDesc('total_tunggakan')
            ->values();

        return [
            'jumlah_penghuni' => $perPenghuni->count(),
            'total_tunggakan' => $perPenghuni->sum('total_tunggakan'),
            'daftar'          => $perPenghuni->all(),
        ];
    }

    /** Rekap pemasukan satu bulan (format periode: 2026-12). Hanya pembayaran terverifikasi. */
    public function pemasukan(string $periode): array
    {
        $awal = Carbon::createFromFormat('!Y-m', $periode)->startOfMonth();
        $akhir = $awal->copy()->endOfMonth();

        $pembayaran = Pembayaran::where('terverifikasi', true)
            ->whereBetween('tanggal', [$awal->toDateString(), $akhir->toDateString()])
            ->get();

        $perMetode = $pembayaran
            ->groupBy('metode')
            ->map(fn (Collection $k, string $metode) => [
                'metode'           => $metode,
                'jumlah_transaksi' => $k->count(),
                'total'            => (float) $k->sum('jumlah_bayar'),
            ])
            ->values()
            ->all();

        $tagihan = Tagihan::where('periode', $periode)->get();

        return [
            'periode'          => $periode,
            'total_pemasukan'  => (float) $pembayaran->sum('jumlah_bayar'),
            'jumlah_transaksi' => $pembayaran->count(),
            'per_metode'       => $perMetode,
            'tagihan_periode'  => [
                'jumlah_tagihan'  => $tagihan->count(),
                'jumlah_lunas'    => $tagihan->filter(fn (Tagihan $t) => $t->status === StatusBayar::LUNAS)->count(),
                'total_ditagihkan' => (float) $tagihan->sum('jumlah'),
            ],
        ];
    }

    /** Tingkat hunian kamar. */
    public function tingkatHunian(): array
    {
        $kamar = Kamar::semua();
        $total = $kamar->count();

        $terisi = $kamar->filter(fn (Kamar $k) => $k->status === StatusKamar::TERISI);
        $tersedia = $kamar->filter(fn (Kamar $k) => $k->status === StatusKamar::TERSEDIA);
        $perbaikan = $kamar->filter(fn (Kamar $k) => $k->status === StatusKamar::PERBAIKAN);

        $perTipe = $kamar
            ->groupBy(fn (Kamar $k) => $k->getLabelTipe())
            ->map(fn (Collection $k, string $tipe) => [
                'tipe'   => $tipe,
                'total'  => $k->count(),
                'terisi' => $k->filter(fn (Kamar $x) => $x->status === StatusKamar::TERISI)->count(),
            ])
            ->values()
            ->all();

        return [
            'total_kamar'   => $total,
            'terisi'        => $terisi->count(),
            'tersedia'      => $tersedia->count(),
            'perbaikan'     => $perbaikan->count(),
            'persen_hunian' => $total > 0 ? round($terisi->count() / $total * 100, 1) : 0.0,
            // POLYMORPHISM: tiap tipe kamar menghitung harga sewanya sendiri
            'potensi_pendapatan_bulanan' => (float) $terisi->sum(fn (Kamar $k) => $k->hitungHargaSewa()),
            'per_tipe'      => $perTipe,
        ];
    }

    /** Hitung ulang denda dan status semua tagihan yang belum lunas. */
    private function segarkanTagihan(): void
    {
        $this->belumLunas()->get()->each(
            fn (Tagihan $t) => $this->tagihanService->perbaruiStatus($t)
        );
    }

    private function belumLunas(): Builder
    {
        return Tagihan::with('penghuni')->where('status', '!=', StatusBayar::LUNAS->value);
    }

    private function baris(Tagihan $t): array
    {
        return [
            'tagihan_id'  => $t->id,
            'penghuni'    => $t->penghuni?->nama,
            'no_hp'       => $t->penghuni?->no_hp,
            'periode'     => $t->periode,
            'jatuh_tempo' => $t->jatuh_tempo->toDateString(),
            'denda'       => $t->denda,
            'sisa'        => $t->sisaTagihan(),
        ];
    }
}