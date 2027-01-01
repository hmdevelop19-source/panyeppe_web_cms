<?php

namespace App\Http\Middleware;

use App\Models\Permission;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Menegakkan matriks izin super admin. Lolos bila salah satu modul diizinkan. */
class EnsureModuleAccess
{
    public function handle(Request $request, Closure $next, string ...$modules): Response
    {
        if (Permission::allows($request->user(), ...$modules)) {
            return $next($request);
        }

        return response()->json(['message' => 'Anda tidak memiliki izin untuk mengakses fitur ini.'], 403);
    }
}
