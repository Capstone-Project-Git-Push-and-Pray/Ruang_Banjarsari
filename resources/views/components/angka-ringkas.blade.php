{{--
    Angka ringkas bergaya Indonesia untuk jumlah dukungan dan komentar:
    999 → "999", 1.250 → "1,3 rb", 25.300.000 → "25,3 jt", 1.200.000.000 → "1,2 M", 3,4 triliun → "3,4 T".
    Sama dengan window.formatAngkaRingkas (Intl compact id-ID) yang dipakai pembaruan otomatis di browser.
    Angka lengkap tetap tersedia lewat atribut title.
--}}
@props(['nilai'])

@php
    $nilai = (int) $nilai;
    $teks = number_format($nilai, 0, ',', '.');

    if (abs($nilai) >= 1000) {
        foreach ([1_000_000_000_000 => 'T', 1_000_000_000 => 'M', 1_000_000 => 'jt', 1_000 => 'rb'] as $pembagi => $satuan) {
            $hasil = round($nilai / $pembagi, 1);

            if (abs($hasil) >= 1) {
                $teks = rtrim(rtrim(number_format($hasil, 1, ',', '.'), '0'), ',').' '.$satuan;
                break;
            }
        }
    }
@endphp
<span {{ $attributes->merge(['class' => 'tabular-nums whitespace-nowrap']) }} title="{{ number_format($nilai, 0, ',', '.') }}">{{ $teks }}</span>
