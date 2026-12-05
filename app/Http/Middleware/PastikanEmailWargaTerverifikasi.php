<?php

namespace App\Http\Middleware;

use App\Services\VerifikasiEmailService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Warga yang emailnya belum terverifikasi (misalnya baru mendaftar atau baru mengganti email)
 * dikeluarkan dari sesi dan diarahkan ke halaman verifikasi kode.
 */
class PastikanEmailWargaTerverifikasi
{
    public function __construct(private VerifikasiEmailService $verifikasi) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || ! $this->verifikasi->wajibVerifikasi($user) || $request->routeIs('logout')) {
            return $next($request);
        }

        $this->verifikasi->arahkanKeVerifikasi($request, $user);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Email belum diverifikasi.'], 409);
        }

        return redirect()->route('verifikasi-email.tampil');
    }
}
