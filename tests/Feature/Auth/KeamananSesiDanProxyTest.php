<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Pengamanan sesi dan pembatasan percobaan berbasis IP.
 */
class KeamananSesiDanProxyTest extends TestCase
{
    use RefreshDatabase;

    public function test_sesi_lain_keluar_setelah_kata_sandi_diganti(): void
    {
        $warga = User::factory()->warga()->create();

        $this->actingAs($warga)->get(route('profile.edit'))->assertOk();

        // Kata sandi diganti dari perangkat lain atau lewat reset password
        $warga->forceFill(['password' => Hash::make('KataSandiBaru123')])->save();

        $this->get(route('profile.edit'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_header_x_forwarded_for_palsu_tidak_dapat_menghindari_batas_reset_password(): void
    {
        $email = User::factory()->warga()->create()->email;

        for ($percobaan = 1; $percobaan <= 4; $percobaan++) {
            $respons = $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])
                ->withHeader('X-Forwarded-For', "198.51.100.{$percobaan}")
                ->from(route('password.request'))
                ->post(route('password.email'), ['email' => $email]);
        }

        $respons->assertSessionHasErrors('email');
        $this->assertStringStartsWith('Terlalu banyak percobaan.', session('errors')->first('email'));
    }
}
