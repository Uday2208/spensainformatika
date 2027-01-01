<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guru/admin yang passwordnya baru direset admin (acak sekali pakai)
 * atau baru dibuatkan admin wajib mengganti password sebelum memakai
 * halaman lain. Siswa tidak terpengaruh (keputusan Wahyu: password
 * siswa dibiarkan). Aman sebelum migrasi must_change_password jalan:
 * atribut kosong berarti tidak wajib.
 */
class WajibGantiPassword
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user
            && in_array($user->role, ['guru', 'admin'], true)
            && ! empty($user->must_change_password)
            && ! $request->routeIs('ganti-password', 'ganti-password.update', 'logout')) {
            return redirect()->route('ganti-password')
                ->with('warning', 'Password Anda baru direset admin. Ganti password sekarang sebelum melanjutkan.');
        }

        return $next($request);
    }
}
