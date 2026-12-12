<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /** POST /api/login */
    public function login(Request $request): JsonResponse
    {
        $v = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $v['email'])->first();

        if ($user === null || ! Hash::check($v['password'], $user->password)) {
            return ApiResponse::gagal('Email atau password salah.', 401);
        }

        $token = $user->createToken('api-token')->plainTextToken;

        return ApiResponse::sukses([
            'token'      => $token,
            'tipe_token' => 'Bearer',
            'user'       => $this->format($user),
        ], 'Login berhasil');
    }

    /** POST /api/logout (token yang dipakai dihapus) */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return ApiResponse::sukses(null, 'Logout berhasil');
    }

    /** GET /api/me */
    public function me(Request $request): JsonResponse
    {
        return ApiResponse::sukses($this->format($request->user()), 'Data akun');
    }

    private function format(User $u): array
    {
        return [
            'id'         => $u->id,
            'nama'       => $u->name,
            'email'      => $u->email,
            'role'       => $u->role->value,
            'label_role' => $u->role->label(),
            'penghuni_id' => $u->penghuni?->id,
        ];
    }
}