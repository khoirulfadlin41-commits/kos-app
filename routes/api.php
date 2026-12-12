<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Models\KamarStandar;
use App\Models\KamarVIP;
use App\Http\Controllers\KamarController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::get('/ping', function () {
    return response()->json([
        'success' => true,
        'message' => 'API kos-kosan jalan',
    ]);
});

Route::get('/demo-polimorfisme', function () {
    $daftar = [
        new KamarStandar(['nomor_kamar' => 'A1', 'luas' => 9, 'harga_dasar' => 800000]),
        new KamarVIP(['nomor_kamar' => 'V1', 'luas' => 16, 'harga_dasar' => 1200000, 'biaya_fasilitas' => 300000]),
    ];

    return response()->json([
        'success' => true,
        'message' => 'Demo polimorfisme',
        'data' => collect($daftar)->map(fn ($k) => [
            'nomor' => $k->nomor_kamar,
            'tipe' => $k->getLabelTipe(),
            'harga_sewa' => $k->hitungHargaSewa(),
        ]),
    ]);
});

// ===== KAMAR =====
Route::apiResource('kamar', KamarController::class)->parameters(['kamar' => 'id']);
Route::patch('kamar/{id}/status', [KamarController::class, 'ubahStatus']);