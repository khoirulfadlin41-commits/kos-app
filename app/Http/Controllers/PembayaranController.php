<?php

namespace App\Http\Controllers;

use App\Models\Pembayaran;
use App\Models\Tagihan;
use App\Services\TagihanService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use LogicException;

class PembayaranController extends Controller
{
    public function __construct(private TagihanService $tagihanService)
    {
    }

    /** POST /api/tagihan/{id}/pembayaran */
    public function store(Request $request, int $id): JsonResponse
    {
        $tagihan = Tagihan::find($id);

        if ($tagihan === null) {
            return ApiResponse::gagal('Tagihan tidak ditemukan', 404);
        }

        $v = $request->validate([
            'jumlah'  => ['required', 'numeric'],
            'metode'  => ['required', Rule::in(['tunai', 'transfer'])],
            'tanggal' => ['nullable', 'date'],
        ]);

        try {
            $pembayaran = $this->tagihanService->catatPembayaran(
                $tagihan,
                (float) $v['jumlah'],
                $v['metode'],
                $v['tanggal'] ?? null
            );
        } catch (InvalidArgumentException $e) {
            return ApiResponse::gagal($e->getMessage(), 422);   // jumlah nol / negatif (dari Model)
        } catch (LogicException $e) {
            return ApiResponse::gagal($e->getMessage(), 409);   // tagihan sudah lunas
        }

        return ApiResponse::sukses($this->format($pembayaran), 'Pembayaran dicatat, menunggu verifikasi', 201);
    }

    /** PATCH /api/pembayaran/{id}/verifikasi */
    public function verifikasi(int $id): JsonResponse
    {
        $pembayaran = Pembayaran::find($id);

        if ($pembayaran === null) {
            return ApiResponse::gagal('Pembayaran tidak ditemukan', 404);
        }

        try {
            $tagihan = $this->tagihanService->verifikasiPembayaran($pembayaran);
        } catch (LogicException $e) {
            return ApiResponse::gagal($e->getMessage(), 409);   // sudah diverifikasi
        }

        return ApiResponse::sukses([
            'pembayaran' => $this->format($pembayaran),
            'tagihan'    => [
                'id'            => $tagihan->id,
                'status'        => $tagihan->status->value,
                'label_status'  => $tagihan->status->label(),
                'total_dibayar' => $tagihan->totalDibayar(),
                'sisa_tagihan'  => $tagihan->sisaTagihan(),
            ],
        ], 'Pembayaran berhasil diverifikasi');
    }

    /** GET /api/pembayaran/{id}/kuitansi */
    public function kuitansi(int $id): JsonResponse
    {
        $pembayaran = Pembayaran::with('tagihan.penghuni')->find($id);

        if ($pembayaran === null) {
            return ApiResponse::gagal('Pembayaran tidak ditemukan', 404);
        }

        Gate::authorize('view', $pembayaran);   // PembayaranPolicy

        try {
            $data = $pembayaran->cetakKuitansi();
        } catch (LogicException $e) {
            return ApiResponse::gagal($e->getMessage(), 409);   // belum diverifikasi
        }

        return ApiResponse::sukses($data, 'Kuitansi pembayaran');
    }

    /** Bentuk data pembayaran untuk respons JSON. */
    private function format(Pembayaran $p): array
    {
        return [
            'id'            => $p->id,
            'tagihan_id'    => $p->tagihan_id,
            'tanggal'       => $p->tanggal->toDateString(),
            'jumlah_bayar'  => $p->jumlah_bayar,
            'metode'        => $p->metode,
            'terverifikasi' => $p->terverifikasi,
        ];
    }
}