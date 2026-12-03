<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Otorisasi berbasis role (RBAC) di backend. Pemakaian: ->middleware('role:admin')
 * Memakai GUARD SENDIRI per peran, jadi sesi peran lain tidak pernah dianggap login di sini.
 */
class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $area  = $roles[0] ?? 'admin';
        $guard = Auth::guard($area);

        if (!$guard->check()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Sesi berakhir. Silakan login kembali.'], 401);
            }
            // Simpan tujuan per peran agar setelah login kembali ke halaman semula (tidak tercampur antar peran)
            if ($request->isMethod('GET')) {
                $request->session()->put('intended.' . $area, $request->fullUrl());
            }
            return redirect()->route($area . '.login')->with('error', 'Silakan login terlebih dahulu.');
        }

        $user = $guard->user();

        if (!$user->is_active) {
            $guard->logout();
            $request->session()->regenerateToken();
            return redirect()->route($area . '.login')->with('error', 'Akun Anda tidak aktif atau belum diverifikasi.');
        }

        if (!in_array($user->role?->name, $roles, true)) {
            abort(403, 'Anda tidak memiliki hak akses ke halaman ini.');
        }

        return $next($request);
    }
}
