{{-- Cadangan bertema untuk kode 5xx yang tidak memiliki halaman sendiri (misalnya 502, 504). --}}
@php
    $kodeGalat = method_exists($exception, 'getStatusCode') ? $exception->getStatusCode() : 500;
@endphp
@include('errors.tema', [
    'kode' => (string) $kodeGalat,
    'judul' => 'Terjadi Kesalahan pada Sistem',
    'pesan' => 'Maaf, sistem sedang mengalami gangguan. Silakan coba beberapa saat lagi. Jika terus terjadi, hubungi Balai Desa.',
    'warna' => 'merah',
    'ikon' => 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z',
])
