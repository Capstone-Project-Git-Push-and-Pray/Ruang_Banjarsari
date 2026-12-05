<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\VerifikasiEmailService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request, VerifikasiEmailService $verifikasiEmail): RedirectResponse
    {
        // Akhiri sesi akun lain yang masih aktif di browser ini agar tidak tertukar dengan akun yang sedang masuk
        if (Auth::guard('web')->check()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        $request->authenticate();

        $request->session()->regenerate();

        $user = $request->user();

        // Warga yang emailnya belum diverifikasi belum boleh masuk; arahkan ke halaman kode verifikasi
        if ($verifikasiEmail->wajibVerifikasi($user)) {
            $verifikasiEmail->arahkanKeVerifikasi($request, $user);

            return redirect()->route('verifikasi-email.tampil');
        }
        $intended = $request->session()->get('url.intended');

        // Cegah redirect ke url.intended yang bukan hak akses role pengguna (misal: kades dialihkan ke /admin/*)
        if ($intended) {
            if (! $user->isAdminDesa() && str_contains($intended, '/admin')) {
                $request->session()->forget('url.intended');
            } elseif (! $user->isKepalaDesa() && str_contains($intended, '/kepala')) {
                $request->session()->forget('url.intended');
            } elseif (! $user->isWarga() && str_contains($intended, '/warga')) {
                $request->session()->forget('url.intended');
            }
        }

        // Admin Desa dan Kepala Desa wajib memasukkan kode yang dikirim ke email setiap kali login
        if ($verifikasiEmail->wajibKodeMasuk($user)) {
            $verifikasiEmail->arahkanKeVerifikasi($request, $user, VerifikasiEmailService::TUJUAN_MASUK);

            return redirect()->route('verifikasi-email.tampil');
        }

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
