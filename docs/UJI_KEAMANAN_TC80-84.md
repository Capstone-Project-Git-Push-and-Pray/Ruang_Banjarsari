# Dokumentasi Pengujian Keamanan (NFR) — TC-80 s.d. TC-84

- **Tanggal uji:** 7 Desember 2026, pukul 01.20–01.30 WIB
- **Lingkungan:** server lokal `http://localhost:8000` (Laravel, PHP 8.5, MySQL `pengaduan_banjarsari`)
- **Alat:** `curl` (meniru browser/Postman), `php artisan tinker` (cek database dan log query), Google Chrome headless (screenshot)
- **Screenshot:** folder [`docs/uji-keamanan/`](uji-keamanan/). Setiap gambar diberi keterangan TC dan waktu pengambilan di bagian atas.
- **Penguji:** dijalankan dengan bantuan Claude Code atas permintaan tim

## Ringkasan

| TC | Skenario | Hasil yang diharapkan | Hasil aktual | Status |
|---|---|---|---|---|
| TC-80 | Input berisi SQL injection | Tidak ada kebocoran data atau error database; input diperlakukan sebagai teks | Login ditolak, pencarian tidak mengembalikan data, tidak ada error SQL, payload dikirim sebagai parameter terikat. **Temuan:** tanda kutip di isian login sempat bisa dieksekusi sebagai JavaScript; sudah diperbaiki dan diuji ulang | **Lulus** (temuan diperbaiki) |
| TC-81 | Form dikirim tanpa token CSRF | Request ditolak (419 Page Expired) | Request dari luar aplikasi ditolak. Form dari situs lain: dialihkan ke halaman login dengan pesan "Sesi Anda telah berakhir". Request langsung (gaya Postman/API): HTTP 419 `CSRF token mismatch.` | **Lulus** (catatan) |
| TC-82 | Penyimpanan password dan persetujuan | Password ter-hash (bcrypt/argon); `kebijakan_disetujui_pada` terisi | Password bcrypt `$2y$12$` (60 karakter); `kebijakan_disetujui_pada` sama dengan waktu registrasi | **Lulus** |
| TC-83 | Registrasi > 5 kali dalam 1 menit | Percobaan ke-6 ditolak dengan pesan "Terlalu banyak percobaan..."; isian tetap terisi kecuali kata sandi | Percobaan ke-6 ditolak: "Terlalu banyak percobaan. Silakan coba lagi dalam 59 detik."; nama, NIK, email tetap terisi; kata sandi kosong | **Lulus** |
| TC-84 | Reset password > 3 kali dalam 1 menit | Permintaan ke-4 ditolak dengan pesan "Terlalu banyak percobaan..." | Permintaan ke-4 ditolak: "Terlalu banyak percobaan. Silakan coba lagi dalam 59 detik." | **Lulus** |

---

## TC-80 — Input berisi SQL injection

**Payload:** `' OR 1=1 --`

### a. Kolom login
Langkah: buka `/login`, isi kolom NIK/username dan kata sandi dengan payload, lalu kirim.

```
POST /login -> HTTP 302, redirect: http://localhost:8000/login
Pesan di halaman login: "NIK/username atau kata sandi salah." + "Sisa 2 percobaan."
Ada jejak SQL/stack trace? 0
Dashboard terbuka (login tembus)? 302 (tetap belum login)
```

### b. Kolom pencarian (halaman Aspirasi Warga)
Langkah: login sebagai warga, buka `/warga/aspirasi?q=' OR 1=1 --`.

```
GET /warga/aspirasi?q=<payload> -> HTTP 200
Jejak SQL/stack trace: 0
Kartu aspirasi tampil: 0 dari total 7 aspirasi publik
Payload tampil kembali sebagai teks di kolom cari: ya
Query: select count(*) as `aggregate` from `pengaduan` where `jenis` = ? and `pengaduan`.`disembunyikan_pada` is null
       and (`judul` like ? or `deskripsi` like ? or `lokasi` like ?) and `pengaduan`.`deleted_at` is null
Binding: ["aspirasi","%' OR 1=1 --%","%' OR 1=1 --%","%' OR 1=1 --%"]
```

**Analisis:** payload tidak pernah digabung ke teks SQL. Eloquent mengirimnya sebagai *binding* (`?`), sehingga database membacanya sebagai teks biasa yang dicari, bukan perintah. Jika injeksi berhasil, `OR 1=1` akan memunculkan semua 7 aspirasi; hasilnya 0.

### Screenshot

![Kolom login diisi payload](uji-keamanan/tc80-1-login-diisi-payload.png)
![Login ditolak](uji-keamanan/tc80-2-login-ditolak.png)
![Pencarian aspirasi dengan payload](uji-keamanan/tc80-3-pencarian-payload.png)

### Temuan: tanda kutip di isian login dieksekusi sebagai JavaScript

Pada screenshot "Login ditolak" terlihat label NIK dan teks tombol "Masuk ke Layanan" hilang. Penyebabnya: isian login terakhir dimasukkan ke JavaScript Alpine sebagai string berkutip tunggal (`loginVal: '{{ old('login') }}'` di `resources/views/auth/login.blade.php:81`). Tanda `'` dari payload menutup string itu sehingga script halaman rusak.

Untuk memastikan, isian login diganti dengan `'+(document.title='XSS-TERJADI')+'`. Setelah login gagal, judul tab browser berubah menjadi `XSS-TERJADI`, artinya isian tersebut dijalankan sebagai JavaScript (*reflected XSS*).

![Temuan kutip di login](uji-keamanan/tc80-4-temuan-kutip-di-login.png)

- **Dampak saat ini:** terbatas pada pengguna yang mengetik isian itu sendiri (*self-XSS*), karena form dari situs lain ditolak oleh perlindungan CSRF (TC-81). Database tetap aman.
- **Pola yang sama** juga ada di `resources/views/auth/register.blade.php:61` (`jenis_kelamin`) dan `resources/views/warga/pengaduan/create.blade.php:51-55` (`judul`, `deskripsi`, `lokasi`, dll.).
- **Perbaikan (sudah diterapkan, 7 Desember 2026):** `'{{ ... }}'` di dalam `x-data` Alpine diganti dengan `@js(...)` agar nilai di-*escape* khusus untuk JavaScript. Total 22 titik di 7 file: halaman login, registrasi, buat pengaduan, serta filter di Kelola Pengaduan, Kelola Aspirasi, Data Kependudukan, dan Kategori (filter admin sebelumnya juga bisa disisipi lewat parameter URL seperti `?status=`).
- **Test regresi:** `AuthenticationTest::test_isian_login_berisi_kutip_tidak_dapat_keluar_dari_string_javascript` dan `PengaduanManagementTest::test_parameter_filter_dari_url_tidak_dapat_keluar_dari_string_javascript` (gagal sebelum perbaikan, lulus sesudahnya).
- **Uji ulang:** isian yang sama tidak lagi dijalankan. Judul tab tetap "Masuk ke Akun Anda", tampilan form normal, dan isian tampil apa adanya sebagai teks.

![Setelah perbaikan](uji-keamanan/tc80-5-setelah-perbaikan.png)

---

## TC-81 — Form dikirim tanpa token CSRF

Langkah: (1) buka halaman dari luar aplikasi yang berisi form POST ke `/login` tanpa field `_token`, lalu kirim; (2) kirim POST langsung tanpa `_token` seperti dari Postman.

```
POST /login tanpa _token (form biasa) -> HTTP 302, redirect ke http://localhost:8000/login
Pesan di halaman login setelah redirect: "Sesi Anda telah berakhir"
POST /login tanpa _token (Accept: application/json, seperti Postman API) -> HTTP 419
{ "message": "CSRF token mismatch." }
POST /register tanpa _token -> HTTP 302, redirect ke http://localhost:8000/login
POST /forgot-password tanpa _token -> HTTP 302, redirect ke http://localhost:8000/login
User NIK 3207999999999999 (dari POST register tanpa token) tercipta? tidak
```

**Catatan:** Laravel memang menolak request dengan status **419**. Aplikasi ini mengganti halaman bawaan "419 Page Expired" dengan pengalihan ke halaman login bertuliskan "Sesi Anda telah berakhir" (`bootstrap/app.php`), agar warga tidak melihat halaman error teknis. Untuk request JSON, status 419 tetap terlihat apa adanya. Disarankan memperbarui kolom *hasil yang diharapkan* menjadi: *"Request ditolak (419): form biasa dialihkan ke halaman login dengan pesan sesi berakhir; tidak ada data yang tersimpan."*

**Catatan Laravel 13:** form yang dikirim dari halaman SILAFA sendiri (origin `localhost:8000`) tetap diterima walau field `_token` dihapus lewat DevTools. Ini perilaku resmi Laravel 13 (`PreventRequestForgery`): browser mengirim header `Sec-Fetch-Site: same-origin` yang tidak bisa dipalsukan oleh situs lain, sehingga request dari halaman sendiri dianggap aman. Serangan CSRF selalu datang dari situs lain, dan request semacam itu tetap ditolak seperti terlihat di bawah.

### Screenshot

![Halaman luar dengan form tanpa token](uji-keamanan/tc81-1-halaman-luar-form-tanpa-token.png)
![Form tanpa token ditolak](uji-keamanan/tc81-2-form-tanpa-token-ditolak.png)
![Request langsung 419](uji-keamanan/tc81-3-request-json-419.png)

---

## TC-82 — Penyimpanan password dan persetujuan

Langkah: periksa tabel `users` untuk akun hasil registrasi.

```
Driver hash: bcrypt, bcrypt rounds: 12
id=13 | JAYA WIJAYA      | dibuat 2026-12-05 18:59:10 | password=$2y$12$..(60 karakter) | bcrypt cost 12 | kebijakan_disetujui_pada=2026-12-05 18:59:10
id=12 | DANANG WICAKSONO | dibuat 2026-12-05 18:43:53 | password=$2y$12$..(60 karakter) | bcrypt cost 12 | kebijakan_disetujui_pada=2026-12-05 18:43:53
id=11 | HADI NUGROHO     | dibuat 2026-12-04 02:39:52 | password=$2y$12$..(60 karakter) | bcrypt cost 12 | kebijakan_disetujui_pada=2026-12-04 02:39:52
Akun dengan password tidak ter-hash (bukan $2y$/$argon): 0
```

**Catatan:** 6 akun warga lama (id 3–8) memiliki `kebijakan_disetujui_pada` kosong. Semuanya akun contoh dari seeder atau dibuat sebelum fitur persetujuan ada, bukan hasil registrasi lewat form. Semua akun hasil registrasi terbaru terisi.

### Screenshot

Email disamarkan dan hash dipotong agar dokumen aman dibagikan.

![Output tabel users](uji-keamanan/tc82-1-tabel-users.png)

---

## TC-83 — Registrasi berulang lebih dari 5 kali dalam 1 menit

Langkah: kirim form registrasi 6 kali berturut-turut dari perangkat (IP) yang sama. Data fiktif dibuat dengan konfirmasi kata sandi yang sengaja berbeda, agar tidak ada akun palsu yang tersimpan; setiap percobaan tetap dihitung oleh pembatas.

```
Percobaan 1 [01:26:56] -> HTTP 302  pesan: Konfirmasi kata sandi harus sama dengan kata sandi
Percobaan 2 [01:26:56] -> HTTP 302  pesan: Konfirmasi kata sandi harus sama dengan kata sandi
Percobaan 3 [01:26:56] -> HTTP 302  pesan: Konfirmasi kata sandi harus sama dengan kata sandi
Percobaan 4 [01:26:56] -> HTTP 302  pesan: Konfirmasi kata sandi harus sama dengan kata sandi
Percobaan 5 [01:26:56] -> HTTP 302  pesan: Konfirmasi kata sandi harus sama dengan kata sandi
Percobaan 6 [01:26:56] -> HTTP 302  pesan: Terlalu banyak percobaan. Silakan coba lagi dalam 59 detik.
Isian setelah ditolak: nama 'Uji Fiktif', NIK '3207000000009999', email 'uji.fiktif@contoh.test' tetap terisi
Kata sandi terisi kembali? tidak
```

Batas diatur di `AppServiceProvider` (`RateLimiter::for('registrasi')`, 5 per menit per IP).

### Screenshot

![Registrasi percobaan 1](uji-keamanan/tc83-1-registrasi-percobaan-1.png)
![Registrasi percobaan 5](uji-keamanan/tc83-5-registrasi-percobaan-5.png)
![Registrasi percobaan 6 ditolak](uji-keamanan/tc83-6-registrasi-percobaan-6.png)

---

## TC-84 — Permintaan reset password lebih dari 3 kali dalam 1 menit

Langkah: kirim form Lupa Password 4 kali berturut-turut dengan email warga terdaftar (`warga.aktif@desa-banjarsari.test`, akun contoh).

```
Percobaan 1 [01:27:14] -> HTTP 302  pesan: ...terdaftar, kami telah mengirimkan tautan untuk mengatur ulang kata sandi.
Percobaan 2 [01:27:15] -> HTTP 302  pesan: ...terdaftar, kami telah mengirimkan tautan untuk mengatur ulang kata sandi.
Percobaan 3 [01:27:15] -> HTTP 302  pesan: ...terdaftar, kami telah mengirimkan tautan untuk mengatur ulang kata sandi.
Percobaan 4 [01:27:15] -> HTTP 302  pesan: Terlalu banyak percobaan. Silakan coba lagi dalam 59 detik.
Email tetap terisi di form: warga.aktif@desa-banjarsari.test
```

Batas diatur di `AppServiceProvider` (`RateLimiter::for('reset-password')`, 3 per menit per IP).

### Screenshot

![Lupa password percobaan 1](uji-keamanan/tc84-1-lupa-password-percobaan-1.png)
![Lupa password percobaan 3](uji-keamanan/tc84-3-lupa-password-percobaan-3.png)
![Lupa password percobaan 4 ditolak](uji-keamanan/tc84-4-lupa-password-percobaan-4.png)
