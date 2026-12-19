<?php

namespace App\Http\Controllers;

use App\Models\Penghuni;
use App\Models\Tagihan;
use App\Services\TagihanService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use LogicException;
use App\Enums\StatusBayar;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class TagihanController extends Controller
{
    public function __construct(private TagihanService $tagihanService)
    {
    }

    /** POST /api/tagihan/terbitkan */
    public function terbitkan(Request $request): JsonResponse
    {
        $v = $request->validate([
            'penghuni_id' => ['required', 'integer', 'exists:penghunis,id'],
            'periode'     => ['required', 'string'],
        ]);

        $penghuni = Penghuni::findOrFail($v['penghuni_id']);

        try {
            $tagihan = $this->tagihanService->terbitkan($penghuni, $v['periode']);
        } catch (InvalidArgumentException $e) {
            return ApiResponse::gagal($e->getMessage(), 422);
        } catch (LogicException $e) {
            return ApiResponse::gagal($e->getMessage(), 409);
        }

        return ApiResponse::sukses($this->format($tagihan), 'Tagihan berhasil diterbitkan', 201);
    }

        /** GET /api/tagihan?status=terlambat&periode=2026-11 */
    public function index(Request $request): JsonResponse
    {
        $v = $request->validate([
            'status'  => ['nullable', Rule::enum(StatusBayar::class)],
            'periode' => ['nullable', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
        ]);

        $query = Tagihan::query()->orderByDesc('periode');
        if (! empty($v['periode'])) {
            $query->where('periode', $v['periode']);
        }

        $tagihans = $query->get();

        // Hitung ulang denda dan status dulu, baru difilter
        $tagihans->each(fn (Tagihan $t) => $this->tagihanService->perbaruiStatus($t));

        if (! empty($v['status'])) {
            $tagihans = $tagihans->filter(fn (Tagihan $t) => $t->status->value === $v['status'])->values();
        }

        return ApiResponse::sukses($tagihans->map(fn (Tagihan $t) => $this->format($t)), 'Daftar Tagihan');
    }

    /** GET /api/tagihan/{id} */
    public function show(int $id): JsonResponse
    {
        $tagihan = Tagihan::with('pembayarans')->find($id);

        if ($tagihan === null) {
            return ApiResponse::gagal('Tagihan tidak ditemukan', 404);
        }

        Gate::authorize('view', $tagihan);   // TagihanPolicy

        $this->tagihanService->perbaruiStatus($tagihan);

        $data = $this->format($tagihan);
        $data['pembayarans'] = $tagihan->pembayarans->map(fn ($p) => [
            'id'            => $p->id,
            'tanggal'       => $p->tanggal->toDateString(),
            'jumlah_bayar'  => $p->jumlah_bayar,
            'metode'        => $p->metode,
            'terverifikasi' => $p->terverifikasi,
        ]);

        return ApiResponse::sukses($data, 'Detail Tagihan');
    }

        /** GET /api/penghuni/{id}/tagihan */
    public function perPenghuni(Request $request, int $id): JsonResponse
    {
        $penghuni = Penghuni::find($id);

        if ($penghuni === null) {
            return ApiResponse::gagal('Penghuni tidak ditemukan', 404);
        }

        // Aturan sama dengan TagihanPolicy: admin boleh semua, penghuni hanya miliknya
        $user = $request->user();
        if (! $user->isAdmin() && $penghuni->user_id !== $user->id) {
            return ApiResponse::gagal('Anda tidak berhak mengakses data ini.', 403);
        }

        $tagihans = $penghuni->tagihans()->orderByDesc('periode')->get();
        $tagihans->each(fn (Tagihan $t) => $this->tagihanService->perbaruiStatus($t));

        return ApiResponse::sukses(
            $tagihans->map(fn (Tagihan $t) => $this->format($t)),
            "Tagihan {$penghuni->nama}"
        );
    }

    /** Bentuk data tagihan untuk respons JSON. */
    private function format(Tagihan $t): array
    {
        return [
            'id'            => $t->id,
            'penghuni_id'   => $t->penghuni_id,
            'periode'       => $t->periode,
            'jumlah'        => $t->jumlah,
            'denda'         => $t->denda,
            'total_tagihan' => $t->totalTagihan(),
            'total_dibayar' => $t->totalDibayar(),
            'sisa_tagihan'  => $t->sisaTagihan(),
            'jatuh_tempo'   => $t->jatuh_tempo->toDateString(),
            'status'        => $t->status->value,
            'label_status'  => $t->status->label(),
        ];
    }
}