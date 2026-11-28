<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Komponen <x-angka-ringkas> untuk jumlah dukungan dan komentar yang besar.
 */
class AngkaRingkasTest extends TestCase
{
    /**
     * @return array<string, array{int, string}>
     */
    public static function daftarAngka(): array
    {
        return [
            'satuan' => [14, '14'],
            'ratusan' => [999, '999'],
            'ribuan' => [1250, '1,3 rb'],
            'puluhan ribu' => [12500, '12,5 rb'],
            'ratusan ribu' => [125000, '125 rb'],
            'naik ke juta' => [999999, '1 jt'],
            'jutaan' => [25300000, '25,3 jt'],
            'miliar' => [1200000000, '1,2 M'],
            'triliun' => [3400000000000, '3,4 T'],
        ];
    }

    #[DataProvider('daftarAngka')]
    public function test_angka_besar_diringkas_dengan_angka_lengkap_di_title(int $nilai, string $hasil): void
    {
        $html = Blade::render('<x-angka-ringkas :nilai="$nilai" />', ['nilai' => $nilai]);

        $this->assertSame($hasil, trim(strip_tags($html)));
        $this->assertStringContainsString('title="'.number_format($nilai, 0, ',', '.').'"', $html);
    }
}
