<?php

namespace Database\Seeders;

use App\Enums\JenisLaporan;
use App\Enums\StatusLaporan;
use App\Models\Kategori;
use App\Models\Pengaduan;
use App\Models\User;
use Illuminate\Database\Seeder;

class PengaduanTertundaSeeder extends Seeder
{
    /**
     * NIK akun contoh Dewi Lestari (lihat DataKependudukanSeeder).
     */
    private const NIK_DEWI = '9999000000000004';

    /**
     * Contoh pengaduan Dewi Lestari yang masih Diajukan lebih dari 3 hari, untuk menguji
     * tombol Perlu Tindak Lanjut dan pengingat Kepala Desa ke Admin Desa (PBI #50–#55).
     * Aman dijalankan berulang: pengaduan dengan judul yang sama diperbarui, bukan digandakan,
     * dan waktunya dihitung ulang dari saat seeder dijalankan.
     *
     * Jalankan: php artisan db:seed --class=PengaduanTertundaSeeder
     */
    public function run(): void
    {
        $dewi = User::query()->where('nik', self::NIK_DEWI)->first();

        if ($dewi === null) {
            $this->command?->warn('Akun Dewi Lestari (NIK '.self::NIK_DEWI.') tidak ditemukan. Jalankan DatabaseSeeder terlebih dahulu.');

            return;
        }

        $daftarPengaduan = [
            [
                'kategori' => 'Saluran Air dan Drainase',
                'judul' => 'Gorong-Gorong Tersumbat Sampah di Depan Mushola Dusun Krajan',
                'deskripsi' => "Gorong-gorong di depan Mushola Al-Ikhlas tersumbat sampah plastik dan daun kering.\n\nSetiap hujan deras air meluap ke jalan dan masuk ke halaman rumah warga sekitar. Mohon segera dibersihkan sebelum musim hujan semakin tinggi.",
                'lokasi' => 'Depan Mushola Al-Ikhlas, RT 002 / RW 001, Dusun Krajan',
                'hari_lalu' => 4,
            ],
            [
                'kategori' => 'Penerangan Jalan',
                'judul' => 'Lampu Jalan Berkedip di Gang Menuju SD Negeri Krajan',
                'deskripsi' => "Lampu penerangan jalan di gang menuju SD Negeri Krajan berkedip-kedip sejak sepekan lalu dan sering padam total saat malam.\n\nGang ini dilalui anak-anak yang pulang mengaji, sehingga cukup gelap dan rawan.",
                'lokasi' => 'Gang Melati, RT 002 / RW 001, Dusun Krajan',
                'hari_lalu' => 6,
            ],
        ];

        foreach ($daftarPengaduan as $data) {
            $waktuPengajuan = now()->subDays($data['hari_lalu'])->setTime(9, 15);
            $kategori = Kategori::firstOrCreate(['nama' => $data['kategori']], ['aktif' => true]);

            $pengaduan = Pengaduan::withTrashed()->updateOrCreate(
                ['user_id' => $dewi->id, 'judul' => $data['judul']],
                [
                    'kategori_id' => $kategori->id,
                    'jenis' => JenisLaporan::Pengaduan,
                    'deskripsi' => $data['deskripsi'],
                    'lokasi' => $data['lokasi'],
                    'status' => StatusLaporan::Diajukan,
                ],
            );

            // Kembalikan ke kondisi awal: belum ditanggapi, belum dihapus, tanpa pengingat sebelumnya
            $pengaduan->riwayatStatus()->delete();
            $pengaduan->pengingat()->delete();
            $pengaduan->forceFill([
                'deleted_at' => null,
                'disembunyikan_pada' => null,
                'disembunyikan_oleh' => null,
                'created_at' => $waktuPengajuan,
                'updated_at' => $waktuPengajuan,
            ])->saveQuietly();
        }

        $this->command?->info('Dua pengaduan Dewi Lestari berstatus Diajukan lebih dari 3 hari siap diuji.');
    }
}
