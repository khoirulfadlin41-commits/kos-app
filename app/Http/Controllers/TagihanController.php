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