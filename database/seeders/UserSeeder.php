<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Enums\StatusAkun;
use App\Models\DataKependudukan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Jalankan database seeds untuk akun pengguna awal.
     */
    public function run(): void
    {
        // Password default development: "password"
        $defaultPassword = Hash::make(env('DEV_USER_PASSWORD', 'password'));

        // 1. Admin Desa
        User::firstOrCreate(
            ['email' => 'admin@desa-banjarsari.test'],
            [
                'nama_lengkap' => 'Administrator Desa Banjarsari',
                'password' => $defaultPassword,
                'role' => Role::AdminDesa,
                'status_akun' => StatusAkun::Aktif,
                'email_verified_at' => now(),
                'wajib_ganti_password' => false,
            ]
        );

        // 2. Kepala Desa
        User::firstOrCreate(
            ['email' => 'kades@desa-banjarsari.test'],
            [
                'nama_lengkap' => 'Kepala Desa Banjarsari',
                'password' => $defaultPassword,
                'role' => Role::KepalaDesa,
                'status_akun' => StatusAkun::Aktif,
                'email_verified_at' => now(),
                'wajib_ganti_password' => false,
            ]
        );

        // Ambil data kependudukan fiktif untuk warga contoh
        $penduduk1 = DataKependudukan::where('nik', '9999000000000001')->first();
        $penduduk2 = DataKependudukan::where('nik', '9999000000000002')->first();
        $penduduk3 = DataKependudukan::where('nik', '9999000000000003')->first();

        // 3. Warga Contoh 1: Berstatus Aktif
        if ($penduduk1) {
            User::firstOrCreate(
                ['nik' => $penduduk1->nik],
                [
                    'nama_lengkap' => $penduduk1->nama_lengkap,
                    'tanggal_lahir' => $penduduk1->tanggal_lahir,
                    'alamat' => $penduduk1->alamat,
                    'rt' => $penduduk1->rt,
                    'rw' => $penduduk1->rw,
                    'dusun' => $penduduk1->dusun,
                    'email' => 'warga.aktif@desa-banjarsari.test',
                    'telepon' => '081234567890',
                    'whatsapp' => '081234567890',
                    'password' => $defaultPassword,
                    'role' => Role::Warga,
                    'status_akun' => StatusAkun::Aktif,
                    'persetujuan_pada' => now(),
                    'email_verified_at' => now(),
                    'wajib_ganti_password' => false,
                ]
            );
        }

        // 4. Warga Contoh 2: Berstatus Menunggu Tinjauan (karena terdapat perbedaan alamat & RT dengan master data)
        if ($penduduk2) {
            User::firstOrCreate(
                ['nik' => $penduduk2->nik],
                [
                    'nama_lengkap' => $penduduk2->nama_lengkap,
                    'tanggal_lahir' => $penduduk2->tanggal_lahir,
                    'alamat' => 'Jl. Mawar Indah No. 5B', // Berbeda dengan data kependudukan (Jl. Mawar Indah No. 5)
                    'rt' => '002', // Berbeda dengan data kependudukan (001)
                    'rw' => $penduduk2->rw,
                    'dusun' => $penduduk2->dusun,
                    'email' => 'warga.pending@desa-banjarsari.test',
                    'telepon' => '081234567891',
                    'whatsapp' => '081234567891',
                    'password' => $defaultPassword,
                    'role' => Role::Warga,
                    'status_akun' => StatusAkun::MenungguTinjauan,
                    'email_verified_at' => now(), // akun contoh dianggap sudah memverifikasi email
                    'wajib_ganti_password' => false,
                ]
            );
        }

        // 5. Warga Contoh 3: Berstatus Ditolak
        if ($penduduk3) {
            User::firstOrCreate(
                ['nik' => $penduduk3->nik],
                [
                    'nama_lengkap' => $penduduk3->nama_lengkap,
                    'tanggal_lahir' => $penduduk3->tanggal_lahir,
                    'alamat' => $penduduk3->alamat,
                    'rt' => $penduduk3->rt,
                    'rw' => $penduduk3->rw,
                    'dusun' => $penduduk3->dusun,
                    'email' => 'warga.ditolak@desa-banjarsari.test',
                    'telepon' => '081234567892',
                    'whatsapp' => '081234567892',
                    'password' => $defaultPassword,
                    'role' => Role::Warga,
                    'status_akun' => StatusAkun::Ditolak,
                    'alasan_penolakan' => 'Foto KTP buram dan nama berbeda dengan dokumen kependudukan.',
                    'ditinjau_pada' => now()->subDay(),
                    'email_verified_at' => now(), // akun contoh dianggap sudah memverifikasi email
                    'wajib_ganti_password' => false,
                ]
            );
        }

        // 6. Warga Contoh 4 & 5: Berstatus Aktif (data cocok dengan data kependudukan desa),
        //    agar fitur antarwarga seperti dukungan dan komentar aspirasi dapat diuji
        $wargaAktifTambahan = [
            '9999000000000004' => ['email' => 'dewi.lestari@desa-banjarsari.test', 'telepon' => '081234567893'],
            '9999000000000005' => ['email' => 'eko.prasetyo@desa-banjarsari.test', 'telepon' => '081234567894'],
        ];

        foreach ($wargaAktifTambahan as $nik => $kontak) {
            $penduduk = DataKependudukan::where('nik', $nik)->first();

            if (! $penduduk) {
                continue;
            }

            User::firstOrCreate(
                ['nik' => $penduduk->nik],
                [
                    'nama_lengkap' => $penduduk->nama_lengkap,
                    'tanggal_lahir' => $penduduk->tanggal_lahir,
                    'alamat' => $penduduk->alamat,
                    'rt' => $penduduk->rt,
                    'rw' => $penduduk->rw,
                    'dusun' => $penduduk->dusun,
                    'email' => $kontak['email'],
                    'telepon' => $kontak['telepon'],
                    'whatsapp' => $kontak['telepon'],
                    'password' => $defaultPassword,
                    'role' => Role::Warga,
                    'status_akun' => StatusAkun::Aktif,
                    'persetujuan_pada' => now(),
                    'email_verified_at' => now(),
                    'wajib_ganti_password' => false,
                ]
            );
        }
    }
}
