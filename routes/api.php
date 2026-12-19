<?php

use App\Http\Controllers\TagihanController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\KamarController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\PenghuniController;
use App\Http\Controllers\SayaController;
use App\Models\KamarStandar;
use App\Models\KamarVIP;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PembayaranController;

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

// ===== AUTH =====
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // ===== KAMAR: semua yang sudah login boleh melihat =====
    Route::get('kamar', [KamarController::class, 'index']);
    Route::get('kamar/{id}', [KamarController::class, 'show']);

    // ===== PENGHUNI: detail memakai policy (admin semua, penghuni dirinya sendiri) =====
    Route::get('penghuni/{id}', [PenghuniController::class, 'show']);

    // ===== KAMAR: hanya admin =====
    Route::middleware('role:admin')->group(function () {
        Route::post('kamar', [KamarController::class, 'store']);
        Route::match(['put', 'patch'], 'kamar/{id}', [KamarController::class, 'update']);
        Route::patch('kamar/{id}/status', [KamarController::class, 'ubahStatus']);
        Route::delete('kamar/{id}', [KamarController::class, 'destroy']);
    });

    // ===== PENGHUNI: hanya admin =====
    Route::middleware('role:admin')->group(function () {
        // Daftar penghuni khusus admin.
        Route::get('penghuni', [PenghuniController::class, 'index']);

        // Didaftarkan sebelum {id} agar "check-in" tidak dibaca sebagai id.
        Route::post('penghuni/check-in', [PenghuniController::class, 'checkIn']);
        Route::post('penghuni/{id}/check-out', [PenghuniController::class, 'checkOut']);
        Route::match(['put', 'patch'], 'penghuni/{id}', [PenghuniController::class, 'update']);
    });

    // ===== AKUN PENGHUNI: data milik sendiri =====
    Route::middleware('role:penghuni')->prefix('saya')->group(function () {
        Route::get('/', [SayaController::class, 'profil']);
        Route::get('tagihan', [SayaController::class, 'tagihan']);
    });

    // ===== LAPORAN: hanya admin =====
    Route::middleware('role:admin')->prefix('laporan')->group(function () {
        Route::get('pengingat', [LaporanController::class, 'pengingat']);
        Route::get('tunggakan', [LaporanController::class, 'tunggakan']);
        Route::get('pemasukan', [LaporanController::class, 'pemasukan']);
        Route::get('hunian', [LaporanController::class, 'hunian']);
    });

                    // ===== TAGIHAN & PEMBAYARAN (Regina) =====
    Route::get('tagihan/{id}', [TagihanController::class, 'show'])->whereNumber('id');
    Route::get('penghuni/{id}/tagihan', [TagihanController::class, 'perPenghuni'])->whereNumber('id');
    Route::get('pembayaran/{id}/kuitansi', [PembayaranController::class, 'kuitansi'])->whereNumber('id');

    Route::middleware('role:admin')->group(function () {
        Route::get('tagihan', [TagihanController::class, 'index']);
        Route::post('tagihan/terbitkan', [TagihanController::class, 'terbitkan']);
        Route::post('tagihan/{id}/pembayaran', [PembayaranController::class, 'store'])->whereNumber('id');
        Route::patch('pembayaran/{id}/verifikasi', [PembayaranController::class, 'verifikasi'])->whereNumber('id');
    });
});