<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\VerifikasiEmailService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class VerifikasiEmailController extends Controller
{
    public function __construct(private VerifikasiEmailService $verifikasi) {}

    /**
     * Halaman memasukkan kode verifikasi yang dikirim ke email pendaftar.
     */
    public function tampil(Request $request): View|RedirectResponse
    {
        $user = $this->verifikasi->penggunaDariSesi($request);

        if ($user === null) {
            return redirect()->route('login');
        }

        $tujuan = $this->verifikasi->tujuanDariSesi($request);

        // Pendaftar yang emailnya sudah terverifikasi tidak perlu kode lagi; kode masuk aparatur selalu wajib
        if ($tujuan === VerifikasiEmailService::TUJUAN_PENDAFTARAN && ! $this->verifikasi->wajibVerifikasi($user)) {
            return $this->masukkan($request, $user);
        }

        return view('auth.verifikasi-email', [
            'untukMasuk' => $tujuan === VerifikasiEmailService::TUJUAN_MASUK,
            'emailSamaran' => $this->verifikasi->samarkanEmail($user->email),
            'sisaJedaDetik' => $this->verifikasi->sisaJedaDetik($user),
            'menitBerlaku' => VerifikasiEmailService::BERLAKU_MENIT,
        ]);
    }

    /**
     * Periksa kode; bila benar, email terverifikasi dan warga langsung masuk.
     */
    public function verifikasi(Request $request): RedirectResponse
    {
        $user = $this->verifikasi->penggunaDariSesi($request);

        if ($user === null) {
            return redirect()->route('login');
        }

        $request->validate([
            'kode' => ['required', 'digits:'.VerifikasiEmailService::PANJANG_KODE],
        ], [
            'kode.required' => 'Kode verifikasi wajib diisi.',
            'kode.digits' => 'Kode verifikasi terdiri dari '.VerifikasiEmailService::PANJANG_KODE.' angka.',
        ]);

        $hasil = $this->verifikasi->verifikasi($user, (string) $request->input('kode'));

        return match ($hasil) {
            VerifikasiEmailService::BERHASIL => $this->masukkan($request, $user->fresh()),
            VerifikasiEmailService::SALAH => back()->withErrors([
                'kode' => 'Kode verifikasi salah. Sisa '.$this->verifikasi->sisaPercobaan($user->fresh()).' percobaan.',
            ]),
            VerifikasiEmailService::KEDALUWARSA => back()->withErrors([
                'kode' => 'Kode verifikasi sudah kedaluwarsa. Silakan kirim ulang kode baru.',
            ]),
            default => back()->withErrors([
                'kode' => 'Terlalu banyak percobaan yang salah. Silakan kirim ulang kode baru.',
            ]),
        };
    }

    /**
     * Kirim ulang kode baru ke email pendaftar (dengan jeda antar permintaan).
     */
    public function kirimUlang(Request $request): RedirectResponse
    {
        $user = $this->verifikasi->penggunaDariSesi($request);

        if ($user === null) {
            return redirect()->route('login');
        }

        if (! $this->verifikasi->kirimKode($user, tujuan: $this->verifikasi->tujuanDariSesi($request))) {
            return back()->withErrors([
                'kode' => 'Tunggu '.$this->verifikasi->sisaJedaDetik($user).' detik sebelum meminta kode baru.',
            ]);
        }

        return back()->with('kode_terkirim', true);
    }

    /**
     * Masukkan warga yang emailnya sudah terverifikasi ke sistem.
     */
    private function masukkan(Request $request, User $user): RedirectResponse
    {
        $request->session()->forget([VerifikasiEmailService::KUNCI_SESI, VerifikasiEmailService::KUNCI_TUJUAN]);
        Auth::login($user);
        $request->session()->regenerate();

        if (! $user->isWarga()) {
            return redirect()->intended(route('dashboard', absolute: false));
        }

        if ($user->isAktif()) {
            return redirect()->route('dashboard')
                ->with('success', 'Email berhasil diverifikasi. Data Anda sesuai dengan data kependudukan desa, akun Anda sudah aktif.');
        }

        return redirect()->route('dashboard')
            ->with('info', 'Email berhasil diverifikasi. Data Anda berbeda atau belum terdaftar di data kependudukan desa, akun Anda menunggu tinjauan Admin Desa.');
    }
}
