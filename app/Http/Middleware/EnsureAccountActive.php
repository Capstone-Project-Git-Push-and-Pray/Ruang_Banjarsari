<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountActive
{
    /**
     * Memastikan akun pengguna berstatus aktif sebelum dapat mengakses fitur warga (dashboard, laporan, aspirasi, sanksi).
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->isAktif()) {
            return redirect()->route('pendaftaran.status')
                ->with('warning', 'Fitur warga dapat digunakan setelah pendaftaran akun Anda disetujui Admin Desa.');
        }

        return $next($request);
    }
}
