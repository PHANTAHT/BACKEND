<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckActiveUser
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() && $request->user()->status_keanggotaan === 'nonaktif') {
            try {
                $request->user()->currentAccessToken()->delete();
            } catch (\Exception $e) {
                // Fail silently if token doesn't exist or is not deleteable
            }
            return response()->json(['message' => 'Akun Anda telah dinonaktifkan oleh admin. Silakan hubungi admin.'], 403);
        }

        return $next($request);
    }
}
