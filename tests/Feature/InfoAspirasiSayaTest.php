<?php

namespace Tests\Feature;

use App\Models\Dukungan;
use App\Models\Komentar;
use App\Models\Pengaduan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * PBI #43: jumlah dukungan dan komentar yang masuk ke aspirasi milik warga.
 */
class InfoAspirasiSayaTest extends TestCase
{
    use RefreshDatabase;

    private User $pengusul;

    private Pengaduan $aspirasi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pengusul = User::factory()->warga()->create();
        $this->aspirasi = Pengaduan::factory()->aspirasi()->create(['user_id' => $this->pengusul->id]);

        Dukungan::factory()->count(3)->create(['pengaduan_id' => $this->aspirasi->id]);
        Komentar::factory()->count(2)->create(['pengaduan_id' => $this->aspirasi->id]);
        // Tidak dihitung: komentar pengusul sendiri dan komentar yang disembunyikan Admin Desa
        Komentar::factory()->create(['pengaduan_id' => $this->aspirasi->id, 'user_id' => $this->pengusul->id]);
        Komentar::factory()->disembunyikan()->create(['pengaduan_id' => $this->aspirasi->id]);
    }

    public function test_daftar_laporan_saya_menampilkan_jumlah_dukungan_dan_komentar_masuk(): void
    {
        $this->actingAs($this->pengusul)->get(route('warga.pengaduan.index'))
            ->assertOk()
            // Tombol Komentar = jumlah yang tampil di kolom komentar (2 warga lain + 1 milik pengusul; yang disembunyikan tidak)
            ->assertSeeInOrder(['>3</span>', 'Dukungan', '>3</span>', 'Komentar'], false);
    }

    public function test_tombol_komentar_membuka_kolom_komentar_aspirasi_di_laporan_saya(): void
    {
        $komentarWarga = $this->aspirasi->komentar()->whereNull('disembunyikan_pada')->where('user_id', '!=', $this->pengusul->id)->first();

        $this->actingAs($this->pengusul)->get(route('warga.pengaduan.index'))
            ->assertOk()
            ->assertSee("open-modal', 'komentar-laporan-{$this->aspirasi->id}'", false)
            ->assertSee($komentarWarga->isi)
            ->assertSee(route('komentar.store', $this->aspirasi), false);

        $this->actingAs($this->pengusul)
            ->from(route('warga.pengaduan.index'))
            ->post(route('komentar.store', $this->aspirasi), ['isi' => 'Terima kasih atas dukungannya'])
            ->assertRedirect(route('warga.pengaduan.index'))
            ->assertSessionHas('buka_komentar', $this->aspirasi->id);
    }

    public function test_jumlah_respons_terbaru_dapat_diambil_untuk_pembaruan_otomatis(): void
    {
        $pengaduanSendiri = Pengaduan::factory()->create(['user_id' => $this->pengusul->id]);
        $aspirasiOrangLain = Pengaduan::factory()->aspirasi()->create();

        $this->actingAs($this->pengusul)
            ->getJson(route('warga.pengaduan.respons'), ['X-Pembaruan-Otomatis' => '1'])
            ->assertOk()
            ->assertExactJson(['aspirasi' => [(string) $this->aspirasi->id => ['dukungan' => 3, 'komentar' => 3]]]);

        Dukungan::factory()->create(['pengaduan_id' => $this->aspirasi->id]);
        Komentar::factory()->create(['pengaduan_id' => $this->aspirasi->id]);

        $this->actingAs($this->pengusul)
            ->getJson(route('warga.pengaduan.respons'))
            ->assertJsonPath('aspirasi.'.$this->aspirasi->id, ['dukungan' => 4, 'komentar' => 4])
            ->assertJsonMissingPath('aspirasi.'.$pengaduanSendiri->id)
            ->assertJsonMissingPath('aspirasi.'.$aspirasiOrangLain->id);
    }

    public function test_jumlah_respons_hanya_untuk_warga(): void
    {
        $this->actingAs(User::factory()->adminDesa()->create())
            ->getJson(route('warga.pengaduan.respons'))
            ->assertForbidden();
    }

    public function test_detail_aspirasi_saya_menampilkan_jumlah_dukungan_dan_komentar_masuk(): void
    {
        $this->actingAs($this->pengusul)->get(route('warga.pengaduan.show', $this->aspirasi))
            ->assertOk()
            ->assertSeeInOrder(['3', 'warga mendukung', '2', 'komentar dari warga lain dan aparatur']);
    }

    public function test_pengaduan_tidak_menampilkan_info_dukungan(): void
    {
        $pengaduan = Pengaduan::factory()->create(['user_id' => $this->pengusul->id]);

        $this->actingAs($this->pengusul)->get(route('warga.pengaduan.show', $pengaduan))
            ->assertOk()
            ->assertDontSee('warga mendukung');
    }
}
