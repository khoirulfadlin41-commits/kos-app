<?php

namespace App\Http\Controllers;

use App\Models\Penghuni;
use App\Models\Tagihan;
use App\Services\TagihanService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SayaController extends Controller
{
    // Service disuntikkan otomatis oleh Laravel (dependency injection)
    public function __construct(private TagihanService $tagihanService)
    {
    }

    /** GET /api/saya : profil dan kamar penghuni yang login */
    public function profil(Request $request): JsonResponse
    {
        $penghuni = $this->penghuniLogin($request);

        if ($penghuni === null) {
            return ApiResponse::gagal('Akun ini belum terhubung dengan data penghuni.', 404);
        }

        $kamar = $penghuni->kamar;

        return ApiResponse::sukses([
            'id'         => $penghuni->id,
            'nama'       => $penghuni->nama,
            'no_hp'      => $penghuni->no_hp,
            'tgl_masuk'  => $penghuni->tgl_masuk?->toDateString(),
            'tgl_keluar' => $penghuni->tgl_keluar?->toDateString(),
            'aktif'      => $penghuni->isAktif(),
            'kamar'      => $kamar === null ? null : [
                'nomor_kamar' => $kamar->nomor_kamar,
                'tipe'        => $kamar->getLabelTipe(),
                'harga_sewa'  => $kamar->hitungHargaSewa(), // POLYMORPHISM
            ],
        ], 'Profil penghuni');
    }

    /** GET /api/saya/tagihan : hanya tagihan milik sendiri */
    public function tagihan(Request $request): JsonResponse
    {
        $penghuni = $this->penghuniLogin($request);

        if ($penghuni === null) {
            return ApiResponse::gagal('Akun ini belum terhubung dengan data penghuni.', 404);
        }

        $data = $penghuni->tagihans()
            ->orderByDesc('periode')
            ->get()
            ->map(fn (Tagihan $t) => $this->format($this->tagihanService->perbaruiStatus($t)));

        return ApiResponse::sukses($data, 'Daftar tagihan saya');
    }

    private function penghuniLogin(Request $request): ?Penghuni
    {
        return $request->user()->penghuni;
    }

    private function format(Tagihan $t): array
    {
        return [
            'id'            => $t->id,
            'periode'       => $t->periode,
            'jumlah'        => $t->jumlah,
            'denda'         => $t->denda,
            'total'         => $t->totalTagihan(),
            'sudah_dibayar' => $t->totalDibayar(),
            'sisa'          => $t->sisaTagihan(),
            'jatuh_tempo'   => $t->jatuh_tempo->toDateString(),
            'status'        => $t->status->value,
            'label_status'  => $t->status->label(),
        ];
    }
}