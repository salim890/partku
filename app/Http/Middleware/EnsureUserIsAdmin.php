<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsAdmin
{
    /**
     * Ensure the authenticated user has the 'admin' role.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->user()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Sesi Anda telah berakhir. Silakan login kembali.',
                ], 401);
            }

            return redirect()->route('login')->with('error', 'Sesi Anda telah berakhir. Silakan login kembali sebagai Administrator.');
        }

        if ($request->user()->role !== 'admin') {
            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Akses ditolak. Khusus Administrator.',
                ], 403);
            }

            return redirect()->route('home')->with('error', 'Akses ditolak. Halaman ini khusus akun Administrator (Anda sedang login sebagai Customer).');
        }

        return $next($request);
    }
}
