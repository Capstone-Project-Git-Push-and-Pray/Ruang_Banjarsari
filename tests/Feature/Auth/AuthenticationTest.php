<?php

namespace Tests\Feature\Auth;

use App\Enums\StatusAkun;
use App\Models\User;
use App\Notifications\KodeVerifikasiEmailNotification;
use App\Services\VerifikasiEmailService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Js;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertSee('Masuk ke Akun Anda');
    }

    public function test_isian_login_berisi_kutip_tidak_dapat_keluar_dari_string_javascript(): void
    {
        $payload = "'+(document.title='XSS')+'";

        $this->post('/login', ['login' => $payload, 'password' => 'salah']);

        $this->get('/login')
            ->assertSee('loginVal: '.Js::from($payload), false)
            ->assertDontSee("loginVal: '&#039;+", false);
    }

    public function test_warga_can_authenticate_using_nik_and_redirected_to_dashboard(): void
    {
        $warga = User::factory()->warga()->create([
            'nik' => '3207011205900001',
            'password' => bcrypt('password123'),
            'status_akun' => StatusAkun::Aktif,
        ]);

        $response = $this->post('/login', [
            'login' => '3207011205900001',
            'password' => 'password123',
        ]);

        $this->assertAuthenticatedAs($warga);
        $response->assertRedirect(route('dashboard'));

        // Akses dashboard mengarahkan ke dashboard warga
        $dashboardResponse = $this->actingAs($warga)->get('/dashboard');
        $dashboardResponse->assertRedirect(route('warga.dashboard'));
    }

    public function test_warga_menunggu_tinjauan_redirected_to_status_pendaftaran(): void
    {
        $wargaPending = User::factory()->warga()->menungguTinjauan()->create([
            'nik' => '3207011205900002',
            'password' => bcrypt('password123'),
        ]);

        $response = $this->post('/login', [
            'login' => '3207011205900002',
            'password' => 'password123',
        ]);

        $this->assertAuthenticatedAs($wargaPending);
        $response->assertRedirect(route('dashboard'));

        // Dashboard me-redirect ke status pendaftaran
        $dashboardResponse = $this->actingAs($wargaPending)->get('/dashboard');
        $dashboardResponse->assertRedirect(route('pendaftaran.status'));
    }

    public function test_admin_desa_can_authenticate_using_email_or_username(): void
    {
        $admin = User::factory()->adminDesa()->create([
            'email' => 'admin@desa-banjarsari.test',
            'password' => bcrypt('password123'),
        ]);

        Notification::fake();

        // Login dengan Email: kata sandi benar, lalu wajib kode masuk dari email
        $responseEmail = $this->post('/login', [
            'login' => 'admin@desa-banjarsari.test',
            'password' => 'password123',
        ]);

        $this->assertGuest();
        $responseEmail->assertRedirect(route('verifikasi-email.tampil'));
        $this->masukkanKodeMasuk($admin)->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($admin);

        $dashboardResponse = $this->actingAs($admin)->get('/dashboard');
        $dashboardResponse->assertRedirect(route('admin.dashboard'));

        $this->post('/logout');

        // Login dengan Username ("admin")
        $responseUsername = $this->post('/login', [
            'login' => 'admin',
            'password' => 'password123',
        ]);

        $responseUsername->assertRedirect(route('verifikasi-email.tampil'));
        $this->masukkanKodeMasuk($admin)->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_kepala_desa_can_authenticate_using_username_and_redirected(): void
    {
        $kades = User::factory()->kepalaDesa()->create([
            'email' => 'kades@desa-banjarsari.test',
            'password' => bcrypt('password123'),
        ]);

        Notification::fake();

        $response = $this->post('/login', [
            'login' => 'kades',
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('verifikasi-email.tampil'));
        $this->masukkanKodeMasuk($kades)->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($kades);

        $dashboardResponse = $this->actingAs($kades)->get('/dashboard');
        $dashboardResponse->assertRedirect(route('kepala.dashboard'));
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create([
            'password' => bcrypt('correct-password'),
        ]);

        $response = $this->post('/login', [
            'login' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('login');
    }

    public function test_failed_login_shows_readable_indonesian_message(): void
    {
        $user = User::factory()->create();

        $response = $this->from('/login')->post('/login', [
            'login' => $user->email,
            'password' => 'wrong-password',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors([
            'login' => 'NIK/username atau kata sandi salah.',
        ]);
        $this->assertGuest();
    }

    public function test_failed_login_flashes_remaining_attempts(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['login' => $user->email, 'password' => 'salah'])
            ->assertSessionHas('login_sisa_percobaan', 2);

        $this->post('/login', ['login' => $user->email, 'password' => 'salah'])
            ->assertSessionHas('login_sisa_percobaan', 1);
    }

    public function test_account_is_suspended_after_three_failures_even_with_correct_password(): void
    {
        $user = User::factory()->create(['password' => bcrypt('password-benar')]);

        $this->gagalLogin($user->email, 3);

        $response = $this->post('/login', ['login' => $user->email, 'password' => 'password-benar']);

        $response->assertSessionHas('login_tertangguh_sampai');
        $response->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_suspension_follows_the_account_not_the_ip_address(): void
    {
        $user = User::factory()->create(['password' => bcrypt('password-benar')]);

        $this->gagalLogin($user->email, 3);

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.99'])
            ->post('/login', ['login' => $user->email, 'password' => 'password-benar']);

        $this->assertGuest();
    }

    public function test_suspension_is_shared_between_email_and_username_of_same_account(): void
    {
        $user = User::factory()->adminDesa()->create([
            'email' => 'operator@desa-banjarsari.test',
            'password' => bcrypt('password-benar'),
        ]);

        $this->gagalLogin('operator', 3);

        $this->post('/login', ['login' => $user->email, 'password' => 'password-benar']);

        $this->assertGuest();
    }

    public function test_suspension_duration_escalates_and_resets_after_successful_login(): void
    {
        $user = User::factory()->create(['password' => bcrypt('password-benar')]);

        // Penangguhan pertama: 5 menit
        $this->gagalLogin($user->email, 3);
        $this->travel(5)->minutes();
        $this->travel(1)->seconds();

        // Penangguhan kedua: 15 menit, sehingga 5 menit kemudian masih terkunci
        $this->gagalLogin($user->email, 3);
        $this->travel(6)->minutes();
        $this->post('/login', ['login' => $user->email, 'password' => 'password-benar']);
        $this->assertGuest();

        // Setelah 15 menit berlalu, login benar berhasil dan riwayat direset
        $this->travel(10)->minutes();
        $this->post('/login', ['login' => $user->email, 'password' => 'password-benar']);
        $this->assertAuthenticatedAs($user);

        $this->post('/logout');
        $this->post('/login', ['login' => $user->email, 'password' => 'salah'])
            ->assertSessionHas('login_sisa_percobaan', 2);
    }

    public function test_login_page_shows_suspension_countdown(): void
    {
        $user = User::factory()->create();

        $this->gagalLogin($user->email, 3);

        $this->followingRedirects()
            ->from('/login')
            ->post('/login', ['login' => $user->email, 'password' => 'salah'])
            ->assertSee('Akun ditangguhkan sementara.');
    }

    private function gagalLogin(string $login, int $kali): void
    {
        for ($i = 0; $i < $kali; $i++) {
            $this->post('/login', ['login' => $login, 'password' => 'password-salah']);
        }
    }

    public function test_login_dari_tab_lama_mengganti_sesi_akun_lain_dengan_akun_yang_dikirim(): void
    {
        $wargaLama = User::factory()->warga()->create(['nik' => '3201000000000001']);
        $wargaBaru = User::factory()->warga()->create(['nik' => '3201000000000002']);

        $this->actingAs($wargaLama)
            ->post('/login', ['login' => '3201000000000002', 'password' => 'password'])
            ->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($wargaBaru);
    }

    public function test_login_gagal_dari_tab_lama_tidak_meninggalkan_sesi_akun_lain(): void
    {
        $wargaLama = User::factory()->warga()->create(['nik' => '3201000000000001']);
        User::factory()->warga()->create(['nik' => '3201000000000002']);

        $this->actingAs($wargaLama)
            ->post('/login', ['login' => '3201000000000002', 'password' => 'salah-sandi'])
            ->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_akun_menunggu_tinjauan_hanya_dapat_membuka_status_pendaftaran_dan_dapat_keluar(): void
    {
        $pendaftar = User::factory()->warga()->menungguTinjauan()->create();

        $this->actingAs($pendaftar)->get(route('warga.dashboard'))
            ->assertRedirect(route('pendaftaran.status'));
        $this->actingAs($pendaftar)->get(route('warga.aspirasi.index'))
            ->assertRedirect(route('pendaftaran.status'));
        $this->actingAs($pendaftar)->get(route('pendaftaran.status'))
            ->assertOk()
            ->assertSee(route('logout'), false)
            ->assertSee('Keluar');

        $this->actingAs($pendaftar)->post(route('logout'));
        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }

    public function test_kades_login_clears_admin_intended_url_and_redirects_to_dashboard(): void
    {
        $kades = User::factory()->kepalaDesa()->create([
            'email' => 'kades@desa-banjarsari.test',
            'password' => bcrypt('password'),
        ]);

        Notification::fake();

        // Simulasikan session memiliki intended URL ke /admin/dashboard
        $this->withSession(['url.intended' => 'http://localhost/admin/dashboard'])
            ->post('/login', [
                'login' => 'kades@desa-banjarsari.test',
                'password' => 'password',
            ])->assertRedirect(route('verifikasi-email.tampil'));

        // Memastikan setelah kode masuk tidak diredirect ke /admin/dashboard melainkan ke /dashboard
        $this->masukkanKodeMasuk($kades)->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($kades);

        $dashboardResponse = $this->actingAs($kades)->get('/dashboard');
        $dashboardResponse->assertRedirect(route('kepala.dashboard'));
    }

    public function test_aparatur_tidak_masuk_dengan_kode_salah_dan_tetap_ke_halaman_tujuan_setelah_kode_benar(): void
    {
        Notification::fake();
        $admin = User::factory()->adminDesa()->create(['email' => 'operator@desa-banjarsari.test']);

        $this->get(route('admin.pengaduan.index'))->assertRedirect(route('login'));
        $this->post('/login', ['login' => 'operator@desa-banjarsari.test', 'password' => 'password'])
            ->assertRedirect(route('verifikasi-email.tampil'));

        $this->get(route('verifikasi-email.tampil'))->assertOk()->assertSee('Masukkan Kode Masuk');
        Notification::assertSentTo($admin, KodeVerifikasiEmailNotification::class,
            fn ($notifikasi) => $notifikasi->tujuan === VerifikasiEmailService::TUJUAN_MASUK);

        $kodeBenar = $this->kodeTerakhir($admin);
        $this->post(route('verifikasi-email.verifikasi'), ['kode' => $kodeBenar === '000000' ? '111111' : '000000'])
            ->assertSessionHasErrors('kode');
        $this->assertGuest();

        $this->post(route('verifikasi-email.verifikasi'), ['kode' => $kodeBenar])
            ->assertRedirect(route('admin.pengaduan.index'));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_warga_aktif_tetap_masuk_tanpa_kode(): void
    {
        Notification::fake();
        $warga = User::factory()->warga()->create(['nik' => '3201000000000009']);

        $this->post('/login', ['login' => '3201000000000009', 'password' => 'password'])
            ->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($warga);
        Notification::assertNothingSent();
    }

    /**
     * Masukkan kode masuk terakhir yang dikirim ke email aparatur.
     */
    private function masukkanKodeMasuk(User $user): TestResponse
    {
        return $this->post(route('verifikasi-email.verifikasi'), ['kode' => $this->kodeTerakhir($user)]);
    }

    private function kodeTerakhir(User $user): string
    {
        $kode = null;
        Notification::assertSentTo($user, KodeVerifikasiEmailNotification::class, function ($notifikasi) use (&$kode) {
            $kode = $notifikasi->kode;

            return true;
        });

        return (string) $kode;
    }
}
