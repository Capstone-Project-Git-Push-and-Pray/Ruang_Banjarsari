<?php

namespace Tests\Feature;

use App\Enums\StatusLaporan;
use App\Models\Pengaduan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * PBI #56: warga menghapus aspirasi miliknya sendiri selama masih berstatus Diajukan (soft delete).
 */
class HapusAspirasiTest extends TestCase
{
    use RefreshDatabase;

    private User $pemilik;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pemilik = User::factory()->warga()->create();
    }

    public function test_pemilik_menghapus_aspirasi_diajukan_dengan_soft_delete(): void
    {
        $aspirasi = $this->aspirasi(['judul' => 'Usulan yang keliru']);

        $this->actingAs($this->pemilik)
            ->delete(route('warga.aspirasi.destroy', $aspirasi))
            ->assertRedirect(route('warga.aspirasi.index'))
            ->assertSessionHas('success');

        $this->assertSoftDeleted($aspirasi);
        $this->flushSession();
        $this->actingAs(User::factory()->warga()->create())
            ->get(route('warga.aspirasi.index'))
            ->assertDontSee('Usulan yang keliru');
    }

    public function test_aspirasi_yang_sudah_ditanggapi_tidak_dapat_dihapus(): void
    {
        $aspirasi = $this->aspirasi(['status' => StatusLaporan::Ditinjau]);

        $this->actingAs($this->pemilik)
            ->delete(route('warga.aspirasi.destroy', $aspirasi))
            ->assertForbidden();

        $this->assertNotSoftDeleted($aspirasi);
    }

    public function test_warga_lain_dan_aparatur_tidak_dapat_menghapus_aspirasi_orang_lain(): void
    {
        $aspirasi = $this->aspirasi();

        $this->actingAs(User::factory()->warga()->create())
            ->delete(route('warga.aspirasi.destroy', $aspirasi))
            ->assertForbidden();
        $this->actingAs(User::factory()->adminDesa()->create())
            ->delete(route('warga.aspirasi.destroy', $aspirasi))
            ->assertForbidden();

        $this->assertNotSoftDeleted($aspirasi);
    }

    public function test_rute_hapus_aspirasi_tidak_dapat_dipakai_untuk_pengaduan(): void
    {
        $pengaduan = Pengaduan::factory()->create(['user_id' => $this->pemilik->id, 'status' => StatusLaporan::Diajukan]);

        $this->actingAs($this->pemilik)
            ->delete(route('warga.aspirasi.destroy', $pengaduan))
            ->assertNotFound();

        $this->assertNotSoftDeleted($pengaduan);
    }

    public function test_tombol_hapus_hanya_tampil_untuk_pemilik_selama_diajukan(): void
    {
        $diajukan = $this->aspirasi();
        $ditinjau = $this->aspirasi(['status' => StatusLaporan::Ditinjau]);

        $this->actingAs($this->pemilik)->get(route('warga.aspirasi.show', $diajukan))
            ->assertOk()
            ->assertSee('Hapus Aspirasi');
        $this->actingAs($this->pemilik)->get(route('warga.aspirasi.show', $ditinjau))
            ->assertOk()
            ->assertDontSee('Hapus Aspirasi');
        $this->actingAs(User::factory()->warga()->create())->get(route('warga.aspirasi.show', $diajukan))
            ->assertOk()
            ->assertDontSee('Hapus Aspirasi');
    }

    public function test_tombol_hapus_tersedia_di_detail_laporan_saya_dan_kembali_ke_laporan_saya(): void
    {
        $aspirasi = $this->aspirasi();
        $pengaduan = Pengaduan::factory()->create(['user_id' => $this->pemilik->id, 'status' => StatusLaporan::Diajukan]);

        $this->actingAs($this->pemilik)->get(route('warga.pengaduan.show', $aspirasi))
            ->assertOk()
            ->assertSee('Hapus Aspirasi');
        $this->actingAs($this->pemilik)->get(route('warga.pengaduan.show', $pengaduan))
            ->assertOk()
            ->assertDontSee('Hapus Aspirasi');

        $this->actingAs($this->pemilik)
            ->delete(route('warga.aspirasi.destroy', $aspirasi), ['asal' => 'laporan-saya'])
            ->assertRedirect(route('warga.pengaduan.index'));

        $this->assertSoftDeleted($aspirasi);
    }

    /**
     * @param  array<string, mixed>  $atribut
     */
    private function aspirasi(array $atribut = []): Pengaduan
    {
        return Pengaduan::factory()->aspirasi()->create($atribut + [
            'user_id' => $this->pemilik->id,
            'status' => StatusLaporan::Diajukan,
        ]);
    }
}
