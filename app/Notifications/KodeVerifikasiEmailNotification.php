<?php

namespace App\Notifications;

use App\Models\User;
use App\Services\VerifikasiEmailService;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/**
 * Email berisi kode 6 digit (verifikasi pendaftaran warga atau kode masuk aparatur), bertema SILAFA Banjarsari.
 */
class KodeVerifikasiEmailNotification extends Notification
{
    public function __construct(
        public string $kode,
        public int $menitBerlaku,
        public string $tujuan = VerifikasiEmailService::TUJUAN_PENDAFTARAN,
    ) {}

    /**
     * Kanal pengiriman notifikasi.
     *
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Bangun pesan email kode verifikasi.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $untukMasuk = $this->tujuan === VerifikasiEmailService::TUJUAN_MASUK;

        return (new MailMessage)
            ->subject(($untukMasuk ? 'Kode Masuk SILAFA Banjarsari: ' : 'Kode Verifikasi Email SILAFA Banjarsari: ').$this->kode)
            ->view('emails.kode-verifikasi', [
                'namaPenerima' => $notifiable instanceof User && $notifiable->nama_lengkap ? Str::title(Str::lower($notifiable->nama_lengkap)) : null,
                'kode' => $this->kode,
                'menitBerlaku' => $this->menitBerlaku,
                'judul' => $untukMasuk ? 'Kode Masuk Akun Anda' : 'Verifikasi Email Anda',
                'pengantar' => $untukMasuk
                    ? 'Ada permintaan masuk ke akun SILAFA Banjarsari Anda. Masukkan kode berikut untuk menyelesaikan proses masuk.'
                    : 'Terima kasih telah mendaftar di SILAFA Banjarsari. Masukkan kode berikut pada halaman verifikasi untuk mengaktifkan akun Anda.',
                'peringatan' => $untukMasuk
                    ? 'Jangan berikan kode ini kepada siapa pun. Tidak merasa sedang masuk? Segera ganti kata sandi Anda dan hubungi pengelola sistem.'
                    : 'Jangan berikan kode ini kepada siapa pun, termasuk yang mengaku sebagai petugas desa. Tidak merasa mendaftar? Abaikan email ini.',
            ]);
    }
}
