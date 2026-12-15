<?php

namespace App\Http\Controllers;

use App\Services\LaporanService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LaporanController extends Controller
{
    public function __construct(private LaporanService $laporan)
    {
    }

    /** GET /api/laporan/pengingat?hari=3 */
    public function pengingat(Request $request): JsonResponse
    {
        $v = $request->validate([
            'hari' => ['nullable', 'integer', 'min:1', 'max:30'],
        ]);

        return ApiResponse::sukses(
            $this->laporan->pengingat((int) ($v['hari'] ?? 3)),
            'Pengingat jatuh tempo'
        );
    }

    /** GET /api/laporan/tunggakan */
    public function tunggakan(): JsonResponse
    {
        return ApiResponse::sukses($this->laporan->tunggakan(), 'Daftar tunggakan');
    }

    /** GET /api/laporan/pemasukan?periode=2026-12 */
    public function pemasukan(Request $request): JsonResponse
    {
        $v = $request->validate([
            'periode' => ['nullable', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
        ]);

        $periode = $v['periode'] ?? now()->format('Y-m');

        return ApiResponse::sukses($this->laporan->pemasukan($periode), 'Rekap pemasukan');
    }

    /** GET /api/laporan/hunian */
    public function hunian(): JsonResponse
    {
        return ApiResponse::sukses($this->laporan->tingkatHunian(), 'Tingkat hunian kamar');
    }
}