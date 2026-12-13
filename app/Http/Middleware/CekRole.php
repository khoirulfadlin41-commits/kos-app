<?php

namespace App\Http\Middleware;

use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CekRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user === null) {
            return ApiResponse::gagal('Belum login.', 401);
        }

        if (! in_array($user->role->value, $roles, true)) {
            return ApiResponse::gagal('Anda tidak memiliki akses ke fitur ini.', 403);
        }

        return $next($request); 
    }
}