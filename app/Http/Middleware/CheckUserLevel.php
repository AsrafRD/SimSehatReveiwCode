<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Route-level role gate. Usage: ->middleware('level:PETUGAS,SUPERVISOR')
 * ADMIN always passes, mirroring the "super role bypass" pattern used
 * across the reference codebase's own level-restriction middleware.
 */
class CheckUserLevel
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$allowedLevels): Response
    {
        $user = Auth::user();

        if (!$user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        if ($user->levelDetail->kode_level === 'ADMIN') {
            return $next($request);
        }

        if (!in_array($user->levelDetail->kode_level, $allowedLevels, true)) {
            return response()->json(['message' => 'Anda tidak memiliki akses untuk aksi ini.'], 403);
        }

        return $next($request);
    }
}
