<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\KodeVerifikasiEmailNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

/**
 * Kode acak 6 digit yang dikirim ke email untuk dua keperluan:
 * - pendaftaran: akun warga baru belum dapat digunakan sebelum emailnya diverifikasi;
 * - masuk: Admin Desa dan Kepala Desa wajib memasukkan kode setiap kali login.
 */
class VerifikasiEmailService
{
    public const PANJANG_KODE = 6;

    public const BERLAKU_MENIT = 15;

    public const MAKS_PERCOBAAN_SALAH = 5;

    public const JEDA_KIRIM_ULANG_DETIK = 60;

    /**
     * Kunci sesi penyimpan akun yang sedang menunggu verifikasi (belum masuk ke sistem).
     */
    public const KUNCI_SESI = 'verifikasi_email.user_id';

    /**
     * Kunci sesi penyimpan keperluan kode (pendaftaran atau masuk).
     */
    public const KUNCI_TUJUAN = 'verifikasi_email.tujuan';

    public const TUJUAN_PENDAFTARAN = 'pendaftaran';

    public const TUJUAN_MASUK = 'masuk';

    public const BERHASIL = 'berhasil';

    public const SALAH = 'salah';

    public const KEDALUWARSA = 'kedaluwarsa';

    public const TERKUNCI = 'terkunci';

    /**
     * Apakah akun wajib memverifikasi email sebelum dapat masuk (hanya warga).
     */
    public function wajibVerifikasi(User $user): bool
    {
        return $user->isWarga() && $user->email_verified_at === null;
    }

    /**
     * Apakah akun wajib memasukkan kode setiap kali login (Admin Desa dan Kepala Desa).
     */
    public function wajibKodeMasuk(User $user): bool
    {
        return $user->isAdminDesa() || $user->isKepalaDesa();
    }

    /**
     * Keluarkan akun dari sesi, simpan sebagai akun yang menunggu kode,
     * lalu kirim kode bila belum ada kode yang masih berlaku.
     * Halaman tujuan setelah login (url.intended) tetap disimpan.
     */
    public function arahkanKeVerifikasi(Request $request, User $user, string $tujuan = self::TUJUAN_PENDAFTARAN): void
    {
        $halamanTujuan = $request->session()->get('url.intended');

        if (Auth::guard('web')->check()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        $request->session()->put(self::KUNCI_SESI, $user->getKey());
        $request->session()->put(self::KUNCI_TUJUAN, $tujuan);

        if ($halamanTujuan) {
            $request->session()->put('url.intended', $halamanTujuan);
        }

        if ($this->perluKodeBaru($user)) {
            $this->kirimKode($user, abaikanJeda: true, tujuan: $tujuan);
        }
    }

    /**
     * Keperluan kode pada sesi ini.
     */
    public function tujuanDariSesi(Request $request): string
    {
        return $request->session()->get(self::KUNCI_TUJUAN, self::TUJUAN_PENDAFTARAN);
    }

    /**
     * Akun yang sedang menunggu verifikasi pada sesi ini.
     */
    public function penggunaDariSesi(Request $request): ?User
    {
        $id = $request->session()->get(self::KUNCI_SESI);

        return $id ? User::find($id) : null;
    }

    /**
     * Buat kode baru, simpan hash-nya, lalu kirim ke email pengguna.
     *
     * @return bool false bila permintaan masih dalam jeda kirim ulang
     */
    public function kirimKode(User $user, bool $abaikanJeda = false, string $tujuan = self::TUJUAN_PENDAFTARAN): bool
    {
        if (! $abaikanJeda && $this->sisaJedaDetik($user) > 0) {
            return false;
        }

        $kode = str_pad((string) random_int(0, 10 ** self::PANJANG_KODE - 1), self::PANJANG_KODE, '0', STR_PAD_LEFT);

        $user->forceFill([
            'kode_verifikasi_email' => Hash::make($kode),
            'kode_verifikasi_kedaluwarsa_pada' => now()->addMinutes(self::BERLAKU_MENIT),
            'kode_verifikasi_gagal' => 0,
            'kode_verifikasi_dikirim_pada' => now(),
        ])->save();

        $user->notify(new KodeVerifikasiEmailNotification($kode, self::BERLAKU_MENIT, $tujuan));

        return true;
    }

    /**
     * Sisa detik sebelum kode baru boleh diminta lagi.
     */
    public function sisaJedaDetik(User $user): int
    {
        if ($user->kode_verifikasi_dikirim_pada === null) {
            return 0;
        }

        $bolehLagi = $user->kode_verifikasi_dikirim_pada->copy()->addSeconds(self::JEDA_KIRIM_ULANG_DETIK);

        return max(0, (int) ceil(now()->diffInSeconds($bolehLagi, false)));
    }

    /**
     * Apakah kode yang tersimpan sudah tidak dapat dipakai (belum ada, kedaluwarsa, atau terkunci).
     */
    public function perluKodeBaru(User $user): bool
    {
        return $user->kode_verifikasi_email === null
            || $user->kode_verifikasi_kedaluwarsa_pada === null
            || $user->kode_verifikasi_kedaluwarsa_pada->isPast()
            || $user->kode_verifikasi_gagal >= self::MAKS_PERCOBAAN_SALAH;
    }

    /**
     * Cocokkan kode yang dimasukkan pengguna.
     *
     * @return self::BERHASIL|self::SALAH|self::KEDALUWARSA|self::TERKUNCI
     */
    public function verifikasi(User $user, string $kode): string
    {
        if ($user->kode_verifikasi_gagal >= self::MAKS_PERCOBAAN_SALAH) {
            return self::TERKUNCI;
        }

        if ($user->kode_verifikasi_email === null || $user->kode_verifikasi_kedaluwarsa_pada?->isPast() !== false) {
            return self::KEDALUWARSA;
        }

        if (! Hash::check($kode, $user->kode_verifikasi_email)) {
            $user->increment('kode_verifikasi_gagal');

            return $user->kode_verifikasi_gagal >= self::MAKS_PERCOBAAN_SALAH ? self::TERKUNCI : self::SALAH;
        }

        $user->forceFill([
            'email_verified_at' => $user->email_verified_at ?? now(),
            'kode_verifikasi_email' => null,
            'kode_verifikasi_kedaluwarsa_pada' => null,
            'kode_verifikasi_gagal' => 0,
        ])->save();

        return self::BERHASIL;
    }

    /**
     * Sisa percobaan memasukkan kode sebelum kode terkunci.
     */
    public function sisaPercobaan(User $user): int
    {
        return max(0, self::MAKS_PERCOBAAN_SALAH - $user->kode_verifikasi_gagal);
    }

    /**
     * Samarkan alamat email untuk ditampilkan, misalnya fa***@gmail.com.
     */
    public function samarkanEmail(?string $email): string
    {
        if (! $email || ! str_contains($email, '@')) {
            return '-';
        }

        [$nama, $domain] = explode('@', $email, 2);

        return mb_substr($nama, 0, min(2, mb_strlen($nama))).str_repeat('*', max(3, mb_strlen($nama) - 2)).'@'.$domain;
    }
}
