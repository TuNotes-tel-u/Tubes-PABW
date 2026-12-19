<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Hanya akun dengan role admin / super_admin yang boleh masuk ke fitur Admin
class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $wantsJson = $request->is('api/*') || $request->expectsJson();

        if (! $user) {
            return $wantsJson
                ? response()->json(['status' => 'error', 'message' => 'Silakan login terlebih dahulu.'], 401)
                : redirect()->route('login');
        }

        if (! $user->isAdmin()) {
            if ($wantsJson) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Hanya admin yang boleh mengakses fitur ini.',
                ], 403);
            }

            abort(403, 'Halaman ini hanya dapat diakses oleh Admin.');
        }

        return $next($request);
    }
}
