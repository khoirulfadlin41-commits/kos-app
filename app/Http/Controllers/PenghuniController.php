<?php

namespace App\Http\Controllers;

use App\Models\Penghuni;
use App\Services\PenghuniService;
use App\Support\ApiResponse;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use LogicException;

class PenghuniController extends Controller
{
    public function __construct(private readonly PenghuniService $penghuniService) {}

    /** GET /api/penghuni (?aktif=1 hanya yang belum check-out, ?aktif=0 yang sudah) */
    public function index(Request $request): JsonResponse
    {
        $query = Penghuni::with('kamar');

        if ($request->has('aktif')) {
            $request->boolean('aktif')
                ? $query->whereNull('tgl_keluar')
                : $query->whereNotNull('tgl_keluar');
        }

        $data = $query->orderBy('nama')->get()->map(fn (Penghuni $p) => $this->format($p));

        return ApiResponse::sukses($data, 'Daftar penghuni');
    }

    /** GET /api/penghuni/{id} */
    public function show(int $id): JsonResponse
    {
        $penghuni = Penghuni::with('kamar')->find($id);

        if ($penghuni === null) {
            return ApiResponse::gagal('Penghuni tidak ditemukan', 404);
        }

        // PenghuniPolicy: admin boleh melihat semua, penghuni hanya dirinya sendiri.
        Gate::authorize('view', $penghuni);

        return ApiResponse::sukses($this->format($penghuni), 'Detail penghuni');
    }

    /** POST /api/penghuni/check-in */
    public function checkIn(Request $request): JsonResponse
    {
        $v = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'no_hp' => ['required', 'string', 'max:20'],
            'tgl_masuk' => ['required', 'date'],
            'kamar_id' => ['required', 'integer'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        try {
            $penghuni = $this->penghuniService->checkIn($v, $v['kamar_id']);
        } catch (InvalidArgumentException $e) {
            // Kamar tidak ditemukan (field wajib sudah dicek lewat validasi).
            return ApiResponse::gagal($e->getMessage(), 404);
        } catch (LogicException $e) {
            // Kamar tidak tersedia karena sedang dihuni / perbaikan.
            return ApiResponse::gagal($e->getMessage(), 409);
        }

        return ApiResponse::sukses($this->format($penghuni), 'Check-in berhasil', 201);
    }

    /** POST /api/penghuni/{id}/check-out */
    public function checkOut(Request $request, int $id): JsonResponse
    {
        $v = $request->validate([
            'tanggal_keluar' => ['nullable', 'date'],
        ]);

        try {
            $penghuni = $this->penghuniService->checkOut($id, $v['tanggal_keluar'] ?? null);
        } catch (ModelNotFoundException) {
            return ApiResponse::gagal('Penghuni tidak ditemukan', 404);
        } catch (LogicException $e) {
            // Penghuni sudah check-out sebelumnya.
            return ApiResponse::gagal($e->getMessage(), 409);
        }

        return ApiResponse::sukses($this->format($penghuni), 'Check-out berhasil');
    }

    /** PUT/PATCH /api/penghuni/{id} (hanya data pribadi, kamar dan tanggal tidak boleh diubah) */
    public function update(Request $request, int $id): JsonResponse
    {
        $penghuni = Penghuni::find($id);

        if ($penghuni === null) {
            return ApiResponse::gagal('Penghuni tidak ditemukan', 404);
        }

        $v = $request->validate([
            'nama' => ['sometimes', 'string', 'max:100'],
            'no_hp' => ['sometimes', 'string', 'max:20'],
            'kamar_id' => ['prohibited'],
            'tgl_masuk' => ['prohibited'],
            'tgl_keluar' => ['prohibited'],
        ]);

        $penghuni->fill($v)->save();

        return ApiResponse::sukses($this->format($penghuni->load('kamar')), 'Data penghuni diperbarui');
    }

    /** Bentuk data penghuni untuk respons JSON. */
    private function format(Penghuni $p): array
    {
        $kamar = $p->kamar;

        return [
            'id' => $p->id,
            'nama' => $p->nama,
            'no_hp' => $p->no_hp,
            'tgl_masuk' => $p->tgl_masuk?->toDateString(),
            'tgl_keluar' => $p->tgl_keluar?->toDateString(),
            'aktif' => $p->isAktif(),
            'user_id' => $p->user_id,
            'kamar' => $kamar === null ? null : [
                'id' => $kamar->id,
                'nomor_kamar' => $kamar->nomor_kamar,
                'tipe' => $kamar->tipe->value,
                'label_tipe' => $kamar->getLabelTipe(),
                'harga_sewa' => $kamar->hitungHargaSewa(),
                'status' => $kamar->status->value,
            ],
        ];
    }
}
