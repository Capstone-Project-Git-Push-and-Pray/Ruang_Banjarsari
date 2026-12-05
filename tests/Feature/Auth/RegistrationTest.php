<?php

namespace Tests\Feature\Auth;

use App\Enums\StatusAkun;
use App\Models\DataKependudukan;
use App\Models\User;
use App\Notifications\KodeVerifikasiEmailNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
        $response->assertSee('Registrasi Akun Warga Baru');
    }

    public function test_warga_registers_with_matching_civil_registry_becomes_active(): void
    {
        DataKependudukan::factory()->create([
            'nik' => '3207011205950001',
            'nama_lengkap' => 'Budi Santoso',
            'tanggal_lahir' => '1995-05-12',
            'alamat' => 'Jl. Merpati No. 10',
            'rt' => '001',
            'rw' => '002',
            'dusun' => 'Dusun Krajan',
        ]);

        $response = $this->post('/register', [
            'nama_lengkap' => 'Budi Santoso',
            'nik' => '3207011205950001',
            'tanggal_lahir' => '1995-05-12',
            'alamat' => 'Jl. Merpati No. 10',
            'rt' => '001',
            'rw' => '002',
            'dusun' => 'Dusun Krajan',
            'telepon' => '081234567890',
            'email' => 'budi@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'persetujuan' => '1',
        ]);

        // Belum masuk: akun menunggu verifikasi kode email
        $this->assertGuest();

        $user = User::where('nik', '3207011205950001')->first();
        $this->assertNotNull($user);
        $this->assertSame(StatusAkun::Aktif, $user->status_akun);
        $this->assertNotNull($user->persetujuan_pada);
        $this->assertNotNull($user->kebijakan_disetujui_pada);

        $response->assertRedirect(route('verifikasi-email.tampil'));
    }

    public function test_warga_registers_with_non_matching_name_becomes_menunggu_tinjauan(): void
    {
        DataKependudukan::factory()->create([
            'nik' => '3207011205950002',
            'nama_lengkap' => 'Siti Aminah',
        ]);

        $response = $this->post('/register', [
            'nama_lengkap' => 'Siti Fatimah',
            'nik' => '3207011205950002',
            'tanggal_lahir' => '1995-05-12',
            'alamat' => 'Jl. Merpati No. 12',
            'rt' => '001',
            'rw' => '002',
            'dusun' => 'Dusun Krajan',
            'telepon' => '081234567891',
            'email' => 'warga1@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'persetujuan' => '1',
        ]);

        // Belum masuk: akun menunggu verifikasi kode email
        $this->assertGuest();

        $user = User::where('nik', '3207011205950002')->first();
        $this->assertNotNull($user);
        $this->assertSame(StatusAkun::MenungguTinjauan, $user->status_akun);

        $response->assertRedirect(route('verifikasi-email.tampil'));
    }

    public function test_warga_registers_with_unregistered_nik_becomes_menunggu_tinjauan(): void
    {
        $response = $this->post('/register', [
            'nama_lengkap' => 'Agus Priyono',
            'nik' => '3207011205959999',
            'tanggal_lahir' => '1990-01-01',
            'alamat' => 'Jl. Mawar No. 1',
            'rt' => '003',
            'rw' => '001',
            'dusun' => 'Dusun Krajan',
            'email' => 'agus@example.com',
            'telepon' => '081200000002',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'persetujuan' => '1',
        ]);

        // Belum masuk: akun menunggu verifikasi kode email
        $this->assertGuest();

        $user = User::where('nik', '3207011205959999')->first();
        $this->assertNotNull($user);
        $this->assertSame(StatusAkun::MenungguTinjauan, $user->status_akun);

        $response->assertRedirect(route('verifikasi-email.tampil'));
    }

    public function test_pendaftar_nik_tidak_dikenal_tidak_mendapat_akses_fitur_warga_setelah_daftar_maupun_login_ulang(): void
    {
        Notification::fake();

        $this->post('/register', [
            'nama_lengkap' => 'Warga Baru Belum Terdata',
            'nik' => '3207011205958888',
            'tanggal_lahir' => '1992-02-02',
            'alamat' => 'Jl. Kenanga No. 9',
            'rt' => '004',
            'rw' => '002',
            'dusun' => 'Dusun Krajan',
            'email' => 'baru@example.com',
            'telepon' => '081200000009',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'persetujuan' => '1',
        ])->assertRedirect(route('verifikasi-email.tampil'));

        $user = User::where('nik', '3207011205958888')->firstOrFail();
        $kode = null;
        Notification::assertSentTo($user, KodeVerifikasiEmailNotification::class, function ($notifikasi) use (&$kode) {
            $kode = $notifikasi->kode;

            return true;
        });

        $this->post(route('verifikasi-email.verifikasi'), ['kode' => $kode])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);

        foreach (['warga.dashboard', 'warga.pengaduan.index', 'warga.pengaduan.create', 'warga.aspirasi.index', 'warga.sanksi.index'] as $rute) {
            $this->get(route($rute))->assertRedirect(route('pendaftaran.status'));
        }

        // Keluar, buka dashboard warga (tersimpan sebagai tujuan setelah login), lalu masuk lagi
        $this->post(route('logout'));
        $this->get(route('warga.dashboard'))->assertRedirect(route('login'));
        $this->post('/login', ['login' => '3207011205958888', 'password' => 'password123'])
            ->assertRedirect(route('warga.dashboard'));
        $this->get(route('warga.dashboard'))->assertRedirect(route('pendaftaran.status'));
        $this->get(route('pendaftaran.status'))->assertOk()->assertSee('Keluar');
    }

    public function test_name_normalization_ignores_casing_and_excessive_whitespace(): void
    {
        DataKependudukan::factory()->create([
            'nik' => '3207011205950003',
            'nama_lengkap' => 'Ahmad   Hidayatul   Mustofa',
            'tanggal_lahir' => '1993-04-10',
            'alamat' => 'Jl. Melati No. 5',
            'rt' => '002',
            'rw' => '001',
            'dusun' => 'Dusun Krajan',
        ]);

        $this->post('/register', [
            'nama_lengkap' => '   ahmad  hidayatul mustofa  ',
            'nik' => '3207011205950003',
            'tanggal_lahir' => '1993-04-10',
            'alamat' => 'Jl. Melati No. 5',
            'rt' => '002',
            'rw' => '001',
            'dusun' => 'Dusun Krajan',
            'telepon' => '081234567893',
            'email' => 'warga3@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'persetujuan' => '1',
        ]);

        $user = User::where('nik', '3207011205950003')->first();
        $this->assertNotNull($user);
        $this->assertSame(StatusAkun::Aktif, $user->status_akun);
        $this->assertSame('AHMAD HIDAYATUL MUSTOFA', $user->nama_lengkap);
    }

    public function test_warga_registers_with_matching_name_but_different_address_becomes_menunggu_tinjauan(): void
    {
        DataKependudukan::factory()->create([
            'nik' => '3207011205950033',
            'nama_lengkap' => 'Hendro Santoso',
            'tanggal_lahir' => '1990-01-01',
            'alamat' => 'Jl. Asli Sesuai Kependudukan No. 1',
            'rt' => '001',
            'rw' => '001',
            'dusun' => 'Dusun Krajan',
        ]);

        $response = $this->post('/register', [
            'nama_lengkap' => 'Hendro Santoso',
            'nik' => '3207011205950033',
            'tanggal_lahir' => '1990-01-01',
            'alamat' => 'Jl. Berbeda Dengan Master Data No. 99', // Alamat berbeda
            'rt' => '001',
            'rw' => '001',
            'dusun' => 'Dusun Krajan',
            'telepon' => '081234567833',
            'email' => 'warga4@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'persetujuan' => '1',
        ]);

        // Belum masuk: akun menunggu verifikasi kode email
        $this->assertGuest();

        $user = User::where('nik', '3207011205950033')->first();
        $this->assertNotNull($user);
        // Terdapat data berbeda dengan mastersheet -> Menunggu Tinjauan
        $this->assertSame(StatusAkun::MenungguTinjauan, $user->status_akun);
        $response->assertRedirect(route('verifikasi-email.tampil'));
    }

    public function test_registration_requires_16_digit_nik(): void
    {
        $response = $this->post('/register', [
            'nama_lengkap' => 'Warga Baru',
            'nik' => '12345',
            'tanggal_lahir' => '1995-05-12',
            'alamat' => 'Jl. Merpati No. 10',
            'rt' => '001',
            'rw' => '002',
            'dusun' => 'Dusun Krajan',
            'telepon' => '081234567890',
            'email' => 'warga5@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'persetujuan' => '1',
        ]);

        $response->assertSessionHasErrors('nik');
        $this->assertGuest();
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function identitasTidakValid(): array
    {
        return [
            'NIK berisi huruf' => ['nik', '9999000000000AAB', 'NIK harus berupa 16 digit angka.'],
            'NIK berisi simbol' => ['nik', '9999-0000-0000-1', 'NIK harus berupa 16 digit angka.'],
            'nama berisi angka' => ['nama_lengkap', 'DANANG 2 WICAKSONO', 'Nama lengkap hanya boleh berisi huruf dan spasi.'],
            'nama berisi simbol' => ['nama_lengkap', 'DANANG@WICAKSONO', 'Nama lengkap hanya boleh berisi huruf dan spasi.'],
            'nama terlalu pendek' => ['nama_lengkap', 'AB', 'Nama lengkap minimal 3 huruf.'],
        ];
    }

    #[DataProvider('identitasTidakValid')]
    public function test_nik_hanya_angka_dan_nama_hanya_huruf(string $field, string $nilai, string $pesan): void
    {
        $data = [
            'nama_lengkap' => 'DANANG WICAKSONO',
            'nik' => '9999000000000099',
            'tanggal_lahir' => '1987-01-19',
            'alamat' => 'Jl. Merpati No. 10',
            'rt' => '001',
            'rw' => '002',
            'dusun' => 'Dusun Krajan',
            'telepon' => '081234567890',
            'email' => 'danang@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'persetujuan' => '1',
        ];
        $data[$field] = $nilai;

        $this->post('/register', $data)->assertSessionHasErrors([$field => $pesan]);

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'danang@example.com']);
    }

    public function test_form_registrasi_memuat_penyaring_input_dan_peringatan_identitas(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertSee('x-on:input="saringNik($event)"', false)
            ->assertSee('x-on:input="saringNama($event)"', false)
            ->assertSee('inputmode="numeric"', false)
            ->assertSee('id="galat-nik"', false)
            ->assertSee('id="galat-nama"', false);
    }

    public function test_registration_enforces_one_nik_one_account(): void
    {
        User::factory()->create([
            'nik' => '3207011205950004',
        ]);

        $response = $this->post('/register', [
            'nama_lengkap' => 'Warga Baru',
            'nik' => '3207011205950004',
            'tanggal_lahir' => '1995-05-12',
            'alamat' => 'Jl. Merpati No. 10',
            'rt' => '001',
            'rw' => '002',
            'dusun' => 'Dusun Krajan',
            'telepon' => '081234567890',
            'email' => 'warga6@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'persetujuan' => '1',
        ]);

        $response->assertSessionHasErrors('nik');
    }

    public function test_registration_requires_both_email_and_phone(): void
    {
        // 1. Hanya telepon tanpa email -> Gagal
        $this->post('/register', [
            'nama_lengkap' => 'Warga Baru',
            'tanggal_lahir' => '1995-05-12',
            'alamat' => 'Jl. Merpati No. 10',
            'rt' => '001',
            'rw' => '002',
            'dusun' => 'Dusun Krajan',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'persetujuan' => '1',
            'nik' => '3207011205950005',
            'telepon' => '081234567899',
        ])->assertSessionHasErrors('email');

        // 2. Hanya email tanpa telepon -> Gagal
        $this->post('/register', [
            'nama_lengkap' => 'Warga Baru',
            'tanggal_lahir' => '1995-05-12',
            'alamat' => 'Jl. Merpati No. 10',
            'rt' => '001',
            'rw' => '002',
            'dusun' => 'Dusun Krajan',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'persetujuan' => '1',
            'nik' => '3207011205950006',
            'email' => 'wargabaru@example.com',
        ])->assertSessionHasErrors('telepon');

        $this->assertDatabaseMissing('users', ['nik' => '3207011205950005']);
        $this->assertDatabaseMissing('users', ['nik' => '3207011205950006']);

        // 3. Email dan telepon diisi -> Berhasil
        $this->post('/register', [
            'nama_lengkap' => 'Warga Baru',
            'tanggal_lahir' => '1995-05-12',
            'alamat' => 'Jl. Merpati No. 10',
            'rt' => '001',
            'rw' => '002',
            'dusun' => 'Dusun Krajan',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'persetujuan' => '1',
            'nik' => '3207011205950007',
            'telepon' => '081234567899',
            'email' => 'wargabaru@example.com',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', ['nik' => '3207011205950007', 'email' => 'wargabaru@example.com']);
    }

    public function test_registration_requires_password_minimum_8_characters_and_confirmed(): void
    {
        $response = $this->post('/register', [
            'nama_lengkap' => 'Warga Baru',
            'nik' => '3207011205950007',
            'tanggal_lahir' => '1995-05-12',
            'alamat' => 'Jl. Merpati No. 10',
            'rt' => '001',
            'rw' => '002',
            'dusun' => 'Dusun Krajan',
            'telepon' => '081234567890',
            'email' => 'warga9@example.com',
            'password' => '1234567',
            'password_confirmation' => '1234567',
            'persetujuan' => '1',
        ]);

        $response->assertSessionHasErrors('password');
    }

    public function test_registration_requires_terms_acceptance(): void
    {
        $response = $this->post('/register', [
            'nama_lengkap' => 'Warga Baru',
            'nik' => '3207011205950008',
            'tanggal_lahir' => '1995-05-12',
            'alamat' => 'Jl. Merpati No. 10',
            'rt' => '001',
            'rw' => '002',
            'dusun' => 'Dusun Krajan',
            'telepon' => '081234567890',
            'email' => 'warga10@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertSessionHasErrors('persetujuan');
    }

    public function test_menunggu_tinjauan_user_can_view_status_page(): void
    {
        $user = User::factory()->warga()->menungguTinjauan()->create();

        $response = $this->actingAs($user)->get('/pendaftaran/status');

        $response->assertStatus(200);
        $response->assertSee('Menunggu Tinjauan');
        $response->assertSee('Pengajuan Laporan dan Aduan Terkunci');
        $response->assertSee('Status Pendaftaran');
        $response->assertDontSee('Dashboard');
    }

    public function test_ditolak_user_can_view_status_page_and_see_rejection_reason(): void
    {
        $user = User::factory()->warga()->ditolak()->create([
            'alasan_penolakan' => 'Foto KTP buram dan nama tidak cocok.',
        ]);

        $response = $this->actingAs($user)->get('/pendaftaran/status');

        $response->assertStatus(200);
        $response->assertSee('Pendaftaran Akun Ditolak');
        $response->assertSee('Foto KTP buram dan nama tidak cocok.');
        $response->assertSee('Perbaiki Data dan Ajukan Ulang');
    }

    public function test_pengajuan_laporan_is_locked_for_non_active_accounts(): void
    {
        $menungguUser = User::factory()->warga()->menungguTinjauan()->create();
        $responseMenunggu = $this->actingAs($menungguUser)->get('/warga/pengaduan/buat');
        $responseMenunggu->assertRedirect(route('pendaftaran.status'));
        $responseMenunggu->assertSessionHas('warning');

        $ditolakUser = User::factory()->warga()->ditolak()->create();
        $responseDitolak = $this->actingAs($ditolakUser)->get('/warga/pengaduan/buat');
        $responseDitolak->assertRedirect(route('pendaftaran.status'));

        $aktifUser = User::factory()->warga()->create();
        $responseAktif = $this->actingAs($aktifUser)->get('/warga/pengaduan/buat');
        $responseAktif->assertStatus(200);
    }

    public function test_ditolak_user_can_edit_and_resubmit_registration_and_becomes_active_when_matched(): void
    {
        DataKependudukan::factory()->create([
            'nik' => '3207011205950009',
            'nama_lengkap' => 'Bambang Sudarsono',
            'tanggal_lahir' => '1995-05-12',
            'alamat' => 'Jl. Merpati No. 10',
            'rt' => '001',
            'rw' => '002',
            'dusun' => 'Dusun Krajan',
        ]);

        $user = User::factory()->warga()->ditolak()->create([
            'nik' => '3207011205950009',
            'nama_lengkap' => 'Bambang Salah Ketik',
            'alasan_penolakan' => 'Nama tidak sesuai NIK.',
        ]);

        $response = $this->actingAs($user)->put('/pendaftaran/ajukan-ulang', [
            'nama_lengkap' => 'Bambang Sudarsono',
            'tanggal_lahir' => '1995-05-12',
            'alamat' => 'Jl. Merpati No. 10',
            'rt' => '001',
            'rw' => '002',
            'dusun' => 'Dusun Krajan',
            'telepon' => '081234567890',
            'email' => 'warga11@example.com',
        ]);

        $user->refresh();
        $this->assertSame(StatusAkun::Aktif, $user->status_akun);
        $this->assertNull($user->alasan_penolakan);
        $response->assertRedirect(route('dashboard'));
    }

    public function test_ditolak_user_resubmitting_with_still_unmatched_name_becomes_menunggu_tinjauan(): void
    {
        $user = User::factory()->warga()->ditolak()->create([
            'nik' => '3207011205950010',
            'nama_lengkap' => 'Nama Salah',
            'alasan_penolakan' => 'Data tidak sesuai.',
        ]);

        $response = $this->actingAs($user)->put('/pendaftaran/ajukan-ulang', [
            'nama_lengkap' => 'Nama Masih Salah',
            'tanggal_lahir' => '1995-05-12',
            'alamat' => 'Jl. Merpati No. 10',
            'rt' => '001',
            'rw' => '002',
            'dusun' => 'Dusun Krajan',
            'telepon' => '081234567890',
            'email' => 'warga12@example.com',
        ]);

        $user->refresh();
        $this->assertSame(StatusAkun::MenungguTinjauan, $user->status_akun);
        $this->assertNull($user->alasan_penolakan);
        $response->assertRedirect(route('pendaftaran.status'));
    }

    public function test_pesan_validasi_bawaan_tampil_dalam_bahasa_indonesia(): void
    {
        $response = $this->from('/register')->post('/register', ['rt' => '0011']);

        $response->assertSessionHasErrors(['rt' => 'RT tidak boleh lebih dari 3 karakter.']);
    }

    public function test_registrasi_dibatasi_lima_percobaan_per_menit(): void
    {
        $this->freezeTime();

        foreach (range(1, 5) as $percobaan) {
            $this->from('/register')->post('/register', [])->assertSessionDoesntHaveErrors(['nik' => 'Terlalu banyak percobaan. Silakan coba lagi dalam 60 detik.']);
        }

        $response = $this->from('/register')->post('/register', ['nama_lengkap' => 'Budi Santoso']);

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors(['nik' => 'Terlalu banyak percobaan. Silakan coba lagi dalam 60 detik.']);
        $response->assertSessionHasInput('nama_lengkap', 'Budi Santoso');
    }
}
