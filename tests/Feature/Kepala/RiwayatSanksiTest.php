<?php

namespace Tests\Feature\Kepala;

use App\Models\Sanksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * PBI #49: Kepala Desa memantau riwayat sanksi warga tanpa dapat mengubahnya.
 */
class RiwayatSanksiTest extends TestCase
{
    use RefreshDatabase;

    public function test_kepala_desa_melihat_daftar_dan_riwayat_sanksi_tanpa_tombol_kelola(): void
    {
        Sanksi::factory()->create(['user_id' => User::factory()->warga()->create(['nama_lengkap' => 'Warga Berlaku'])]);
        Sanksi::factory()->berakhir()->create(['user_id' => User::factory()->warga()->create(['nama_lengkap' => 'Warga Berakhir'])]);

        $this->actingAs(User::factory()->kepalaDesa()->create());

        $this->get(route('kepala.sanksi.index'))
            ->assertOk()
            ->assertSee('WARGA BERLAKU')
            ->assertDontSee('WARGA BERAKHIR')
            ->assertDontSee(['Ubah Masa Berlaku', 'Buka Kembali Fitur', 'Batalkan (Kesalahan Moderasi)', 'Simpan Keputusan']);

        $this->get(route('kepala.sanksi.index', ['status' => 'semua']))
            ->assertOk()
            ->assertSee(['WARGA BERLAKU', 'WARGA BERAKHIR']);
    }

    public function test_kepala_desa_menyaring_riwayat_sanksi_berdasarkan_tanggal_diberikan(): void
    {
        Sanksi::factory()->create([
            'user_id' => User::factory()->warga()->create(['nama_lengkap' => 'Warga Awal Bulan']),
            'mulai_pada' => now()->subDays(20),
        ]);
        Sanksi::factory()->create([
            'user_id' => User::factory()->warga()->create(['nama_lengkap' => 'Warga Kemarin']),
            'mulai_pada' => now()->subDay(),
        ]);

        $this->actingAs(User::factory()->kepalaDesa()->create());

        $this->get(route('kepala.sanksi.index'))->assertSee('type="date"', false);

        $this->get(route('kepala.sanksi.index', [
            'status' => 'semua',
            'tanggal_mulai' => now()->subDays(2)->toDateString(),
            'tanggal_selesai' => now()->toDateString(),
        ]))
            ->assertOk()
            ->assertSee(['WARGA KEMARIN', 'Hapus Filter'])
            ->assertDontSee('WARGA AWAL BULAN');
    }

    public function test_tanggal_akhir_tidak_boleh_sebelum_tanggal_awal(): void
    {
        $this->actingAs(User::factory()->kepalaDesa()->create())
            ->get(route('kepala.sanksi.index', [
                'tanggal_mulai' => now()->toDateString(),
                'tanggal_selesai' => now()->subDay()->toDateString(),
            ]))
            ->assertSessionHasErrors(['tanggal_selesai' => 'Tanggal akhir tidak boleh sebelum tanggal awal.']);
    }

    public function test_hanya_kepala_desa_yang_dapat_membuka_riwayat_sanksi(): void
    {
        $this->actingAs(User::factory()->warga()->create())
            ->get(route('kepala.sanksi.index'))
            ->assertForbidden();

        $this->actingAs(User::factory()->adminDesa()->create())
            ->get(route('kepala.sanksi.index'))
            ->assertForbidden();
    }
}
