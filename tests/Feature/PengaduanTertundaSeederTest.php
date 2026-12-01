<?php

namespace Tests\Feature;

use App\Models\Pengaduan;
use App\Models\PengingatTindakLanjut;
use App\Models\User;
use Database\Seeders\PengaduanTertundaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PengaduanTertundaSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_membuat_pengaduan_dewi_yang_perlu_tindak_lanjut_tanpa_duplikat(): void
    {
        $dewi = User::factory()->warga()->create(['nik' => '9999000000000004', 'nama_lengkap' => 'Dewi Lestari']);

        $this->seed(PengaduanTertundaSeeder::class);
        PengingatTindakLanjut::factory()->create(['pengaduan_id' => Pengaduan::first()->id]);
        $this->seed(PengaduanTertundaSeeder::class);

        $pengaduan = Pengaduan::query()->where('user_id', $dewi->id)->get();

        $this->assertCount(2, $pengaduan);
        $this->assertTrue($pengaduan->every->perluTindakLanjut());
        $this->assertDatabaseCount('pengingat_tindak_lanjut', 0);
    }

    public function test_seeder_tidak_membuat_data_jika_akun_dewi_belum_ada(): void
    {
        $this->seed(PengaduanTertundaSeeder::class);

        $this->assertDatabaseCount('pengaduan', 0);
    }
}
