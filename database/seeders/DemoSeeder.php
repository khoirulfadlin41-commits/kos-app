<?php

namespace Database\Seeders;

use App\Models\KamarStandar;
use App\Models\KamarVIP;
use App\Models\User;
use App\Services\PenghuniService;
use App\Services\TagihanService;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    public function run(PenghuniService $penghuniService, TagihanService $tagihanService): void
    {
        // --- Kamar ---
        $vip = KamarVIP::create([
            'nomor_kamar' => 'V1', 'luas' => 16,
            'harga_dasar' => 1200000, 'biaya_fasilitas' => 300000,
        ]);
        $a1 = KamarStandar::create(['nomor_kamar' => 'A1', 'luas' => 9, 'harga_dasar' => 800000]);
        KamarStandar::create(['nomor_kamar' => 'A2', 'luas' => 9, 'harga_dasar' => 800000]);
        $a3 = KamarStandar::create(['nomor_kamar' => 'A3', 'luas' => 9, 'harga_dasar' => 800000]);
        $a3->tandaiPerbaikan();

        // --- Tanggal relatif terhadap hari ini ---
        $dua = now()->startOfMonth()->subMonthsNoOverflow(2);
        $bulanLalu = now()->startOfMonth()->subMonthNoOverflow()->format('Y-m');
        $bulanIni = now()->format('Y-m');

        // --- Penghuni terhubung ke akun (user_id) ---
        $budi = $penghuniService->checkIn([
            'user_id'   => User::where('email', 'budi@kos.test')->value('id'),
            'nama'      => 'Budi',
            'no_hp'     => '081234567890',
            'tgl_masuk' => $dua->copy()->day(5)->toDateString(),
        ], $vip->id);

        $ani = $penghuniService->checkIn([
            'user_id'   => User::where('email', 'ani@kos.test')->value('id'),
            'nama'      => 'Ani',
            'no_hp'     => '081298765432',
            'tgl_masuk' => $dua->copy()->day(20)->toDateString(),
        ], $a1->id);

        // --- Tagihan ---
        $tagihanService->terbitkan($budi, $bulanLalu);   // terlambat, belum dibayar
        $tagihanService->terbitkan($budi, $bulanIni);

        $aniLalu = $tagihanService->terbitkan($ani, $bulanLalu);
        $tagihanService->terbitkan($ani, $bulanIni);

                // Ani membayar tagihan bulan lalu LENGKAP dengan denda, lalu diverifikasi
        $aniLalu = $tagihanService->perbaruiStatus($aniLalu->fresh()); // segarkan denda dulu
        $bayar = $tagihanService->catatPembayaran(
            $aniLalu,
            $aniLalu->totalTagihan(),
            'transfer'
        );
        $tagihanService->verifikasiPembayaran($bayar);
    }
}