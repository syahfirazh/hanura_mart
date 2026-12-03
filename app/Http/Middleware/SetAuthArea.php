<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Isolasi area & sesi per peran.
 *
 * Setiap area URL memakai guard sendiri:
 *   /admin/*  -> guard "admin"       /owner/*  -> guard "owner"
 *   /stokis/* -> guard "stokis"      lainnya (situs publik & /pac/*) -> guard "pac"
 *
 * Akibatnya: (1) beberapa peran dapat login bersamaan di satu browser tanpa saling
 * menimpa, (2) halaman publik tidak pernah "mengenali" akun admin/owner/stokis, dan
 * (3) sesi satu peran tidak bisa dipakai membuka area peran lain.
 */
class SetAuthArea
{
    public const STAFF = ['admin', 'owner', 'stokis'];

    public static function areaFor(Request $request): string
    {
        $first = $request->segment(1);
        return in_array($first, self::STAFF, true) ? $first : 'pac';
    }

    public function handle(Request $request, Closure $next): Response
    {
        Auth::shouldUse(self::areaFor($request));
        return $next($request);
    }
}
