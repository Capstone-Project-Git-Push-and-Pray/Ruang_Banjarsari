<?php

namespace Tests\Feature\Auth;

use App\Models\DataKependudukan;
use App\Models\User;
use App\Notifications\KodeVerifikasiEmailNotification;
use App\Services\VerifikasiEmailService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Verifikasi email pendaftar warga dengan kode 6 digit sebelum akun dapat digunakan.
 */
class VerifikasiEmailKodeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
    }

    public function test_pendaftar_cocok_belum_masuk_sampai_memasukkan_kode_yang_benar(): void
    {
        DataKependudukan::factory()->create([
            'nik' => '3207011205950001',
            'nama_lengkap' => 'Budi Pratama',
            'tanggal_lahir' => '1995-05-12',
            'alamat' => 'Jl. Melati No. 1',
            'rt' => '001',
            'rw' => '001',
            'dusun' => 'Dusun Krajan',
        ]);

        $this->post('/register', [
            'nama_lengkap' => 'Budi Pratama',
            'nik' => '3207011205950001',
            'tanggal_lahir' => '1995-05-12',
            'alamat' => 'Jl. Melati No. 1',
            'rt' => '001',
            'rw' => '001',
            'dusun' => 'Dusun Krajan',
            'email' => 'budi@example.com',
            'telepon' => '081200000001',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'persetujuan' => '1',
        ])->assertRedirect(route('verifikasi-email.tampil'));

        $this->assertGuest();
        $user = User::where('nik', '3207011205950001')->firstOrFail();
        $this->assertNull($user->email_verified_at);
        $this->assertNotSame($this->kodeTerkirim($user), $user->kode_verifikasi_email, 'Kode tidak boleh disimpan sebagai teks biasa.');

        $this->get(route('verifikasi-email.tampil'))->assertOk()->assertSee('bu***@example.com');

        $this->post(route('verifikasi-email.verifikasi'), ['kode' => $this->kodeTerkirim($user)])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('success');

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->assertNull($user->fresh()->kode_verifikasi_email);
    }

    public function test_kode_salah_mengurangi_sisa_percobaan_lalu_terkunci_setelah_lima_kali(): void
    {
        $user = $this->wargaBelumVerifikasi();
        $kodeBenar = $this->kodeTerkirim($user);
        $kodeSalah = $kodeBenar === '000000' ? '111111' : '000000';

        $this->post(route('verifikasi-email.verifikasi'), ['kode' => $kodeSalah])
            ->assertSessionHasErrors(['kode' => 'Kode verifikasi salah. Sisa 4 percobaan.']);

        foreach (range(1, 4) as $_) {
            $this->post(route('verifikasi-email.verifikasi'), ['kode' => $kodeSalah]);
        }

        $this->post(route('verifikasi-email.verifikasi'), ['kode' => $kodeBenar])
            ->assertSessionHasErrors(['kode' => 'Terlalu banyak percobaan yang salah. Silakan kirim ulang kode baru.']);
        $this->assertGuest();
    }

    public function test_kode_kedaluwarsa_setelah_lima_belas_menit(): void
    {
        $user = $this->wargaBelumVerifikasi();
        $kode = $this->kodeTerkirim($user);

        $this->travel(VerifikasiEmailService::BERLAKU_MENIT + 1)->minutes();

        $this->post(route('verifikasi-email.verifikasi'), ['kode' => $kode])
            ->assertSessionHasErrors(['kode' => 'Kode verifikasi sudah kedaluwarsa. Silakan kirim ulang kode baru.']);
        $this->assertGuest();
    }

    public function test_kirim_ulang_kode_memakai_jeda_dan_membatalkan_kode_lama(): void
    {
        $user = $this->wargaBelumVerifikasi();
        $kodeLama = $this->kodeTerkirim($user);

        $this->post(route('verifikasi-email.kirim-ulang'))->assertSessionHasErrors('kode');
        Notification::assertSentToTimes($user, KodeVerifikasiEmailNotification::class, 1);

        $this->travel(VerifikasiEmailService::JEDA_KIRIM_ULANG_DETIK + 1)->seconds();
        $this->post(route('verifikasi-email.kirim-ulang'))->assertSessionHas('kode_terkirim');
        Notification::assertSentToTimes($user, KodeVerifikasiEmailNotification::class, 2);

        $kodeBaru = $this->kodeTerkirim($user);
        if ($kodeBaru !== $kodeLama) {
            $this->post(route('verifikasi-email.verifikasi'), ['kode' => $kodeLama])->assertSessionHasErrors('kode');
        }
        $this->post(route('verifikasi-email.verifikasi'), ['kode' => $kodeBaru])->assertRedirect(route('dashboard'));
    }

    public function test_warga_yang_belum_verifikasi_diarahkan_ke_halaman_kode_saat_login(): void
    {
        $user = User::factory()->warga()->unverified()->create(['nik' => '3207011205950005']);

        $this->post('/login', ['login' => '3207011205950005', 'password' => 'password'])
            ->assertRedirect(route('verifikasi-email.tampil'));

        $this->assertGuest();
        Notification::assertSentTo($user, KodeVerifikasiEmailNotification::class);
    }

    public function test_warga_yang_mengganti_email_harus_memverifikasi_email_baru(): void
    {
        $user = User::factory()->warga()->create();

        $this->actingAs($user)->patch(route('profile.update'), [
            'nama_lengkap' => $user->nama_lengkap,
            'email' => 'email.baru@example.com',
            'telepon' => $user->telepon,
        ]);

        $this->get(route('warga.dashboard'))->assertRedirect(route('verifikasi-email.tampil'));
        $this->assertGuest();
        Notification::assertSentTo($user, KodeVerifikasiEmailNotification::class);
    }

    public function test_aparatur_tidak_memerlukan_kode_dan_halaman_kode_menolak_tanpa_sesi(): void
    {
        $admin = User::factory()->adminDesa()->unverified()->create();

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        Notification::assertNothingSent();

        auth()->logout();
        $this->get(route('verifikasi-email.tampil'))->assertRedirect(route('login'));
    }

    private function wargaBelumVerifikasi(): User
    {
        $user = User::factory()->warga()->unverified()->create();

        $this->withSession([VerifikasiEmailService::KUNCI_SESI => $user->id]);
        app(VerifikasiEmailService::class)->kirimKode($user, abaikanJeda: true);

        return $user;
    }

    private function kodeTerkirim(User $user): string
    {
        $kode = null;
        Notification::assertSentTo($user, KodeVerifikasiEmailNotification::class, function ($notifikasi) use (&$kode) {
            $kode = $notifikasi->kode;

            return true;
        });

        return (string) $kode;
    }
}
