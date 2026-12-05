{{-- Cadangan bertema untuk kode 4xx yang tidak memiliki halaman sendiri (misalnya 400, 401, 405, 413). --}}
@php
    $kodeGalat = method_exists($exception, 'getStatusCode') ? $exception->getStatusCode() : 400;
    [$judulGalat, $pesanGalat] = match ($kodeGalat) {
        400 => ['Permintaan Tidak Valid', 'Permintaan yang dikirim tidak dapat diproses. Muat ulang halaman, lalu coba lagi.'],
        401 => ['Perlu Masuk Akun', 'Silakan masuk ke akun Anda terlebih dahulu untuk membuka halaman ini.'],
        405 => ['Metode Tidak Diizinkan', 'Halaman ini tidak dapat dibuka dengan cara tersebut. Kembali ke halaman sebelumnya, lalu gunakan tombol yang tersedia.'],
        408 => ['Waktu Permintaan Habis', 'Server menunggu terlalu lama. Periksa koneksi internet Anda, lalu coba lagi.'],
        410 => ['Halaman Sudah Tidak Tersedia', 'Halaman yang Anda cari sudah dihapus dan tidak tersedia lagi.'],
        413 => ['Ukuran Berkas Terlalu Besar', 'Berkas yang Anda kirim melebihi batas ukuran yang diizinkan. Perkecil ukuran berkas, lalu coba lagi.'],
        default => ['Permintaan Tidak Dapat Diproses', 'Maaf, permintaan Anda tidak dapat diproses. Kembali ke halaman sebelumnya, lalu coba lagi.'],
    };
@endphp
@include('errors.tema', [
    'kode' => (string) $kodeGalat,
    'judul' => $judulGalat,
    'pesan' => $pesanGalat,
    'warna' => 'kuning',
    'ikon' => 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z',
])
