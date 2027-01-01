<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Menolak sesi lama milik akun yang sudah dinonaktifkan super admin. */
class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()->status !== 'active') {
            return response()->json(['message' => 'Akun Anda sedang dinonaktifkan. Silakan hubungi administrator.'], 401);
        }

        return $next($request);
    }
}
