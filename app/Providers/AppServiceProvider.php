<?php

namespace App\Providers;

use App\Models\Komentar;
use App\Models\Pengaduan;
use App\Policies\KomentarPolicy;
use App\Policies\PengaduanPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Daftarkan kebijakan otorisasi model (PBI #22)
        Gate::policy(Pengaduan::class, PengaduanPolicy::class);
        Gate::policy(Komentar::class, KomentarPolicy::class);

        // Navigasi halaman bertema SILAFA untuk seluruh tabel dan daftar
        Paginator::defaultView('pagination.silafa');

        // Rate limiter untuk formulir registrasi (5 per menit per IP)
        RateLimiter::for('registrasi', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip())
                ->response(fn (Request $request, array $headers) => $this->tolakKarenaTerlaluSering($request, 'nik', $headers));
        });

        // Rate limiter untuk permintaan reset password (3 per menit per IP)
        RateLimiter::for('reset-password', function (Request $request) {
            return Limit::perMinute(3)->by($request->ip())
                ->response(fn (Request $request, array $headers) => $this->tolakKarenaTerlaluSering($request, 'email', $headers));
        });
    }

    /**
     * Kembalikan pengguna ke formulir dengan pesan Bahasa Indonesia saat batas percobaan terlampaui.
     *
     * @param  array<string, string|int>  $headers
     */
    private function tolakKarenaTerlaluSering(Request $request, string $field, array $headers): RedirectResponse
    {
        $detik = (int) ($headers['Retry-After'] ?? 60);

        return back()
            ->withInput($request->except(['_token', 'password', 'password_confirmation']))
            ->withErrors([$field => "Terlalu banyak percobaan. Silakan coba lagi dalam {$detik} detik."]);
    }
}
