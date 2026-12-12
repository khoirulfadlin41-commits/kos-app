<?php

namespace App\Http\Controllers;

use App\Enums\StatusKamar;
use App\Enums\TipeKamar;
use App\Models\Kamar;
use App\Models\KamarStandar;
use App\Models\KamarVIP;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class KamarController extends Controller
{
    /** GET /api/kamar */
    public function index(): JsonResponse
    {
        $data = Kamar::semua()->map(fn (Kamar $k) => $this->format($k));

        return ApiResponse::sukses($data, 'Daftar Kamar');
    }

    /** GET /api/kamar/{id} */
    public function show(int $id): JsonResponse
    {
        $kamar = Kamar::cari($id);

        if ($kamar === null) {
            return ApiResponse::gagal('Kamar tidak ditemukan', 404);
        }

        return ApiResponse::sukses($this->format($kamar), 'Detail Kamar');
    }

    /** POST /api/kamar */
    public function store(Request $request): JsonResponse
    {
        $v = $request->validate([
            'nomor_kamar'     => ['required', 'string', 'max:20', 'unique:kamars,nomor_kamar'],
            'tipe'            => ['required', Rule::enum(TipeKamar::class)],
            'luas'            => ['required', 'numeric', 'min:1', 'max:999'],
            'harga_dasar'     => ['required', 'numeric', 'min:0'],
            'biaya_fasilitas' => ['nullable', 'numeric', 'min:0'],
        ]);

        // Pilih class sesuai tipe (inheritance + polymorphism)
        $kelas = TipeKamar::from($v['tipe']) === TipeKamar::VIP
            ? KamarVIP::class
            : KamarStandar::class;

        $kamar = $kelas::create([
            'nomor_kamar'     => $v['nomor_kamar'],
            'luas'            => $v['luas'],
            'harga_dasar'     => $v['harga_dasar'],
            'biaya_fasilitas' => $kelas === KamarVIP::class ? ($v['biaya_fasilitas'] ?? 0) : 0,
        ]);

        return ApiResponse::sukses($this->format($kamar), 'Kamar berhasil ditambahkan', 201);
    }

    /** PUT/PATCH /api/kamar/{id} (tipe kamar tidak bisa diubah) */
    public function update(Request $request, int $id): JsonResponse
    {
        $kamar = Kamar::cari($id);

        if ($kamar === null) {
            return ApiResponse::gagal('Kamar tidak ditemukan', 404);
        }

        $v = $request->validate([
            'nomor_kamar'     => ['sometimes', 'string', 'max:20', Rule::unique('kamars', 'nomor_kamar')->ignore($kamar->id)],
            'luas'            => ['sometimes', 'numeric', 'min:1', 'max:999'],
            'harga_dasar'     => ['sometimes', 'numeric', 'min:0'],
            'biaya_fasilitas' => ['sometimes', 'numeric', 'min:0'],
        ]);

        // Biaya fasilitas hanya berlaku untuk KamarVIP
        if ($kamar instanceof KamarStandar) {
            unset($v['biaya_fasilitas']);
        }

        $kamar->fill($v)->save();

        return ApiResponse::sukses($this->format($kamar), 'Kamar berhasil diperbarui');
    }

    /** PATCH /api/kamar/{id}/status (hanya tersedia <-> perbaikan) */
    public function ubahStatus(Request $request, int $id): JsonResponse
    {
        $kamar = Kamar::cari($id);

        if ($kamar === null) {
            return ApiResponse::gagal('Kamar tidak ditemukan', 404);
        }

        $v = $request->validate([
            'status' => ['required', Rule::in(['tersedia', 'perbaikan'])],
        ]);

        // Status "terisi" hanya berubah lewat check-in / check-out
        if ($kamar->status === StatusKamar::TERISI) {
            return ApiResponse::gagal('Kamar sedang dihuni. Ubah status lewat check-out penghuni.', 409);
        }

        $v['status'] === 'perbaikan' ? $kamar->tandaiPerbaikan() : $kamar->tandaiTersedia();

        return ApiResponse::sukses($this->format($kamar), 'Status kamar diperbarui');
    }

    /** DELETE /api/kamar/{id} */
    public function destroy(int $id): JsonResponse
    {
        $kamar = Kamar::cari($id);

        if ($kamar === null) {
            return ApiResponse::gagal('Kamar tidak ditemukan', 404);
        }

        if ($kamar->status === StatusKamar::TERISI) {
            return ApiResponse::gagal('Kamar sedang dihuni dan tidak bisa dihapus.', 409);
        }

        $kamar->delete();

        return ApiResponse::sukses(null, 'Kamar berhasil dihapus');
    }

    /** Bentuk data kamar untuk respons JSON. */
    private function format(Kamar $k): array
    {
        return [
            'id'              => $k->id,
            'nomor_kamar'     => $k->nomor_kamar,
            'tipe'            => $k->tipe->value,
            'label_tipe'      => $k->getLabelTipe(),
            'luas'            => $k->luas,
            'harga_dasar'     => $k->harga_dasar,
            'biaya_fasilitas' => $k->biaya_fasilitas,
            'harga_sewa'      => $k->hitungHargaSewa(), // POLYMORPHISM
            'status'          => $k->status->value,
            'label_status'    => $k->status->label(),
        ];
    }
}