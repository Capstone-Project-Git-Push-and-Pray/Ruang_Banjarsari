<?php

namespace Tests\Feature\Admin;

use App\Enums\StatusLaporan;
use App\Models\Dukungan;
use App\Models\Komentar;
use App\Models\Pengaduan;
use App\Models\RiwayatStatus;
use App\Models\User;
use Database\Factories\PengaduanFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Admin Desa dapat mengubah keputusan Ditolak / Tidak Ditindaklanjuti yang keliru diklik,
 * serta melihat jumlah dukungan dan komentar di halaman tinjau aspirasi.
 */
class UbahKeputusanPenolakanTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->admin = User::factory()->adminDesa()->create();
    }

    public function test_pengaduan_ditolak_dikembalikan_ke_status_sebelum_ditolak_dan_tercatat_di_riwayat(): void
    {
        $pengaduan = $this->laporanDenganRiwayat(Pengaduan::factory(), [StatusLaporan::Ditinjau, StatusLaporan::Diproses, StatusLaporan::Ditolak]);

        $this->actingAs($this->admin)->get(route('admin.pengaduan.show', $pengaduan))
            ->assertOk()
            ->assertSee('Ubah Keputusan')
            ->assertSee('Kembalikan ke Diproses');

        $this->actingAs($this->admin)
            ->patch(route('admin.pengaduan.keputusan.ubah', $pengaduan), ['alasan_ubah_keputusan' => 'Salah klik tombol Tolak.'])
            ->assertRedirect(route('admin.pengaduan.show', $pengaduan))
            ->assertSessionHas('success');

        $this->assertSame(StatusLaporan::Diproses, $pengaduan->fresh()->status);
        $riwayatTerakhir = $pengaduan->riwayatStatus()->reorder()->latest('id')->first();
        $this->assertSame(StatusLaporan::Diproses, $riwayatTerakhir->status);
        $this->assertStringContainsString('Salah klik tombol Tolak.', $riwayatTerakhir->catatan);
        $this->assertSame($this->admin->id, $riwayatTerakhir->diubah_oleh);
    }

    public function test_aspirasi_tidak_ditindaklanjuti_dapat_diubah_keputusannya(): void
    {
        $aspirasi = $this->laporanDenganRiwayat(Pengaduan::factory()->aspirasi(), [StatusLaporan::Ditinjau, StatusLaporan::Ditampung, StatusLaporan::TidakDapatDitindaklanjuti]);

        $this->actingAs($this->admin)->get(route('admin.aspirasi.show', $aspirasi))->assertSee('Ubah Keputusan');

        $this->actingAs($this->admin)
            ->patch(route('admin.pengaduan.keputusan.ubah', $aspirasi), ['alasan_ubah_keputusan' => 'Aspirasi masih dibahas.'])
            ->assertRedirect(route('admin.aspirasi.show', $aspirasi));

        $this->assertSame(StatusLaporan::Ditampung, $aspirasi->fresh()->status);
    }

    public function test_alasan_wajib_dan_hanya_berlaku_untuk_status_penolakan(): void
    {
        $ditolak = $this->laporanDenganRiwayat(Pengaduan::factory(), [StatusLaporan::Ditinjau, StatusLaporan::Ditolak]);
        $this->actingAs($this->admin)
            ->patch(route('admin.pengaduan.keputusan.ubah', $ditolak), ['alasan_ubah_keputusan' => ''])
            ->assertSessionHasErrors('alasan_ubah_keputusan');
        $this->assertSame(StatusLaporan::Ditolak, $ditolak->fresh()->status);

        $selesai = $this->laporanDenganRiwayat(Pengaduan::factory(), [StatusLaporan::Ditinjau, StatusLaporan::Diproses, StatusLaporan::Selesai]);
        $this->actingAs($this->admin)->get(route('admin.pengaduan.show', $selesai))->assertDontSee('Ubah Keputusan');
        $this->actingAs($this->admin)
            ->patch(route('admin.pengaduan.keputusan.ubah', $selesai), ['alasan_ubah_keputusan' => 'Coba ubah status selesai.'])
            ->assertSessionHasErrors('alasan_ubah_keputusan');
        $this->assertSame(StatusLaporan::Selesai, $selesai->fresh()->status);
    }

    public function test_kepala_desa_dan_warga_tidak_dapat_mengubah_keputusan(): void
    {
        $ditolak = $this->laporanDenganRiwayat(Pengaduan::factory(), [StatusLaporan::Ditinjau, StatusLaporan::Ditolak]);

        foreach ([User::factory()->kepalaDesa()->create(), $ditolak->user] as $pengguna) {
            $this->actingAs($pengguna)
                ->patch(route('admin.pengaduan.keputusan.ubah', $ditolak), ['alasan_ubah_keputusan' => 'Tidak berhak mengubah.'])
                ->assertForbidden();
        }

        $this->assertSame(StatusLaporan::Ditolak, $ditolak->fresh()->status);
    }

    public function test_halaman_tinjau_aspirasi_menampilkan_jumlah_dukungan_dan_komentar(): void
    {
        $aspirasi = Pengaduan::factory()->aspirasi()->create(['status' => StatusLaporan::Ditinjau]);
        Dukungan::factory()->count(4)->create(['pengaduan_id' => $aspirasi->id]);
        Komentar::factory()->count(3)->create(['pengaduan_id' => $aspirasi->id]);

        $this->actingAs($this->admin)->get(route('admin.aspirasi.show', $aspirasi))
            ->assertOk()
            ->assertSeeInOrder(['Tinjau & Tindak Lanjut Aspirasi Warga', '4', 'warga mendukung', '3', 'komentar dari warga dan aparatur']);
    }

    /**
     * @param  PengaduanFactory  $pabrik
     * @param  list<StatusLaporan>  $alurStatus
     */
    private function laporanDenganRiwayat($pabrik, array $alurStatus): Pengaduan
    {
        $laporan = $pabrik->create(['status' => end($alurStatus)]);

        foreach ($alurStatus as $status) {
            RiwayatStatus::create([
                'pengaduan_id' => $laporan->id,
                'status' => $status->value,
                'catatan' => null,
                'diubah_oleh' => $this->admin->id,
            ]);
        }

        return $laporan;
    }
}
