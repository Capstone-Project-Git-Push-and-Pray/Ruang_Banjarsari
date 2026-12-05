<?php

namespace Tests\Feature\Admin;

use App\Models\DataKependudukan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tanggal lahir pada popup rincian dan form ubah harus sama dengan tabel (tidak mundur satu hari di WIB).
 */
class TanggalLahirKependudukanTest extends TestCase
{
    use RefreshDatabase;

    public function test_tanggal_lahir_dikirim_ke_popup_dan_form_ubah_sebagai_tanggal_polos(): void
    {
        $penduduk = DataKependudukan::factory()->create(['tanggal_lahir' => '1991-03-27']);

        $this->assertSame('1991-03-27', $penduduk->fresh()->toArray()['tanggal_lahir']);

        $this->actingAs(User::factory()->adminDesa()->create())
            ->get(route('admin.kependudukan.index'))
            ->assertOk()
            ->assertSee('27 Maret 1991')
            ->assertSee('"tanggal_lahir":"1991-03-27"', false)
            ->assertDontSee('1991-03-26');
    }

    public function test_tanggal_lahir_akun_warga_juga_diserialisasi_sebagai_tanggal_polos(): void
    {
        $warga = User::factory()->warga()->create(['tanggal_lahir' => '1990-08-25']);

        $this->assertSame('1990-08-25', $warga->fresh()->toArray()['tanggal_lahir']);
    }
}
