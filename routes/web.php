<?php

use App\Enums\Role;
use App\Http\Controllers\Admin\AspirasiController as AdminAspirasiController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\DataKependudukanController;
use App\Http\Controllers\Admin\KategoriController as AdminKategoriController;
use App\Http\Controllers\Admin\LogAktivitasController;
use App\Http\Controllers\Admin\ModerasiController;
use App\Http\Controllers\Admin\NotifikasiController;
use App\Http\Controllers\Admin\PengaduanController as AdminPengaduanController;
use App\Http\Controllers\Admin\PeninjauanPendaftaranController;
use App\Http\Controllers\Admin\RekapitulasiController as AdminRekapitulasiController;
use App\Http\Controllers\Admin\ResetAkunWargaController;
use App\Http\Controllers\Admin\SanksiController as AdminSanksiController;
use App\Http\Controllers\Kepala\DashboardController as KepalaDashboardController;
use App\Http\Controllers\Kepala\PengaduanController as KepalaPengaduanController;
use App\Http\Controllers\Kepala\PengingatController as KepalaPengingatController;
use App\Http\Controllers\Kepala\SanksiController as KepalaSanksiController;
use App\Http\Controllers\KomentarController;
use App\Http\Controllers\LampiranController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Warga\AspirasiController as WargaAspirasiController;
use App\Http\Controllers\Warga\DashboardController as WargaDashboardController;
use App\Http\Controllers\Warga\DukunganController;
use App\Http\Controllers\Warga\PengaduanController as WargaPengaduanController;
use App\Http\Controllers\Warga\SanksiController as WargaSanksiController;
use App\Http\Controllers\Warga\StatusPendaftaranController;
use App\Models\Pengaduan;
use App\Services\StatistikLayananService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

// Halaman Landing
Route::get('/', function (StatistikLayananService $statistikLayanan) {
    return view('welcome', ['statistik' => $statistikLayanan->ringkasan()]);
})->name('landing');

// Router Dasbor Utama (Mengarahkan otomatis sesuai peran pengguna saat ini)
Route::get('/dashboard', function () {
    $user = request()->user();

    if ($user->isWarga() && ! $user->isAktif()) {
        return redirect()->route('pendaftaran.status');
    }

    return match ($user->role) {
        Role::AdminDesa => redirect()->route('admin.dashboard'),
        Role::KepalaDesa => redirect()->route('kepala.dashboard'),
        default => redirect()->route('warga.dashboard'),
    };
})->middleware(['auth'])->name('dashboard');

// Akses Langsung Laporan Lewat URL dengan Otorisasi Policy (PBI #22)
Route::get('/pengaduan/{pengaduan}', function (Pengaduan $pengaduan) {
    // Aspirasi warga lain dibuka lewat halaman publik; pengaduan tetap privat (PBI #38)
    if (Gate::denies('view', $pengaduan) && Gate::allows('lihatPublik', $pengaduan)) {
        return redirect()->route('warga.aspirasi.show', $pengaduan);
    }

    Gate::authorize('view', $pengaduan);

    $user = request()->user();
    if ($user->isAdminDesa()) {
        return redirect()->route('admin.pengaduan.show', $pengaduan);
    }
    if ($user->isKepalaDesa()) {
        return redirect()->route('kepala.pengaduan.show', $pengaduan);
    }

    return redirect()->route('warga.pengaduan.show', $pengaduan);
})->middleware('auth')->name('pengaduan.show');

// Foto Lampiran dengan Otorisasi Policy (PBI #25, #38)
Route::get('/lampiran/{lampiran}', [LampiranController::class, 'show'])->middleware('auth')->name('lampiran.show');

// Komentar pada Laporan (PBI #33, #34)
Route::middleware('auth')->group(function () {
    Route::post('/pengaduan/{pengaduan}/komentar', [KomentarController::class, 'store'])->name('komentar.store');
    Route::put('/komentar/{komentar}', [KomentarController::class, 'update'])->name('komentar.update');
    Route::delete('/komentar/{komentar}', [KomentarController::class, 'destroy'])->name('komentar.destroy');
});

// Grup Rute Warga
Route::middleware(['auth', 'role:warga'])->prefix('warga')->name('warga.')->group(function () {
    // Seluruh fitur warga mewajibkan akun aktif; akun yang masih ditinjau atau ditolak diarahkan ke Status Pendaftaran
    Route::middleware(['akun.aktif'])->group(function () {
        Route::get('/dashboard', [WargaDashboardController::class, 'index'])->name('dashboard');
        Route::get('/pengaduan', [WargaPengaduanController::class, 'index'])->name('pengaduan.index');
        Route::get('/pengaduan/buat', [WargaPengaduanController::class, 'create'])->name('pengaduan.create');
        Route::post('/pengaduan', [WargaPengaduanController::class, 'store'])->name('pengaduan.store');
        // Jumlah dukungan & komentar aspirasi milik sendiri untuk pembaruan otomatis tabel Laporan Saya (PBI #43)
        Route::get('/pengaduan/respons', [WargaPengaduanController::class, 'respons'])->name('pengaduan.respons');
        Route::get('/pengaduan/{pengaduan}', [WargaPengaduanController::class, 'show'])->name('pengaduan.show');

        // Ruang Aspirasi Publik (PBI #39, #40, #41)
        Route::get('/aspirasi', [WargaAspirasiController::class, 'index'])->name('aspirasi.index');
        Route::get('/aspirasi/{pengaduan}', [WargaAspirasiController::class, 'show'])->name('aspirasi.show');
        Route::delete('/aspirasi/{pengaduan}', [WargaAspirasiController::class, 'destroy'])->name('aspirasi.destroy');
        Route::post('/aspirasi/{pengaduan}/dukungan', [DukunganController::class, 'store'])->name('aspirasi.dukungan.store');
        Route::delete('/aspirasi/{pengaduan}/dukungan', [DukunganController::class, 'destroy'])->name('aspirasi.dukungan.destroy');

        // Info Sanksi Warga (PBI #48)
        Route::get('/sanksi', [WargaSanksiController::class, 'index'])->name('sanksi.index');
    });
});

// Status Pendaftaran & Pengajuan Ulang Akun Warga
Route::middleware(['auth', 'role:warga'])->group(function () {
    Route::get('/pendaftaran/status', [StatusPendaftaranController::class, 'show'])
        ->name('pendaftaran.status');
    Route::put('/pendaftaran/ajukan-ulang', [StatusPendaftaranController::class, 'ajukanUlang'])
        ->name('pendaftaran.ajukan-ulang');
});

// Grup Rute Admin Desa
Route::middleware(['auth', 'role:admin_desa'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/aktivitas', [AdminDashboardController::class, 'aktivitas'])->name('dashboard.aktivitas');
    Route::get('/log-aktivitas', [LogAktivitasController::class, 'index'])->name('log-aktivitas.index');

    // Notifikasi lonceng: pengingat tindak lanjut dari Kepala Desa (PBI #53)
    Route::get('/notifikasi/{notifikasi}/buka', [NotifikasiController::class, 'buka'])->name('notifikasi.buka');
    Route::post('/notifikasi/baca-semua', [NotifikasiController::class, 'bacaSemua'])->name('notifikasi.baca-semua');

    // Master Data Kependudukan
    Route::prefix('kependudukan')->name('kependudukan.')->group(function () {
        Route::get('/', [DataKependudukanController::class, 'index'])->name('index');
        Route::post('/', [DataKependudukanController::class, 'store'])->name('store');
        Route::put('/{kependudukan}', [DataKependudukanController::class, 'update'])->name('update');
        Route::delete('/{kependudukan}', [DataKependudukanController::class, 'destroy'])->name('destroy');
    });

    // Peninjauan Pendaftaran Warga (PBI #16, #17, #18)
    Route::prefix('pendaftaran')->name('pendaftaran.')->group(function () {
        Route::get('/', [PeninjauanPendaftaranController::class, 'index'])->name('index');
        Route::get('/{user}', [PeninjauanPendaftaranController::class, 'show'])->name('show');
        Route::post('/{user}/setujui', [PeninjauanPendaftaranController::class, 'setujui'])->name('setujui');
        Route::post('/{user}/tolak', [PeninjauanPendaftaranController::class, 'tolak'])->name('tolak');
    });

    // Pengelolaan Pengaduan Desa (PBI #27, #28, #29)
    Route::prefix('pengaduan')->name('pengaduan.')->group(function () {
        Route::get('/', [AdminPengaduanController::class, 'index'])->name('index');
        Route::get('/{pengaduan}', [AdminPengaduanController::class, 'show'])->name('show');
        Route::patch('/{pengaduan}/status', [AdminPengaduanController::class, 'updateStatus'])->name('status.update');
        Route::patch('/{pengaduan}/ubah-keputusan', [AdminPengaduanController::class, 'ubahKeputusan'])->name('keputusan.ubah');
    });

    // Pengelolaan Aspirasi Warga
    Route::prefix('aspirasi')->name('aspirasi.')->group(function () {
        Route::get('/', [AdminAspirasiController::class, 'index'])->name('index');
        Route::get('/{pengaduan}', [AdminAspirasiController::class, 'show'])->name('show');
    });

    // Moderasi Konten Publik (PBI #44, #45)
    Route::prefix('moderasi')->name('moderasi.')->group(function () {
        Route::get('/', [ModerasiController::class, 'index'])->name('index');
        Route::patch('/aspirasi/{pengaduan}/sembunyikan', [ModerasiController::class, 'sembunyikanAspirasi'])->name('aspirasi.sembunyikan');
        Route::patch('/aspirasi/{pengaduan}/tampilkan', [ModerasiController::class, 'tampilkanAspirasi'])->name('aspirasi.tampilkan');
        Route::delete('/aspirasi/{pengaduan}', [ModerasiController::class, 'hapusAspirasi'])->name('aspirasi.hapus');
        Route::patch('/komentar/{komentar}/sembunyikan', [ModerasiController::class, 'sembunyikanKomentar'])->name('komentar.sembunyikan');
        Route::patch('/komentar/{komentar}/tampilkan', [ModerasiController::class, 'tampilkanKomentar'])->name('komentar.tampilkan');
        Route::delete('/komentar/{komentar}', [ModerasiController::class, 'hapusKomentar'])->name('komentar.hapus');
    });

    // Manajemen Sanksi Warga (PBI #49)
    Route::get('/sanksi', [AdminSanksiController::class, 'index'])->name('sanksi.index');
    Route::patch('/sanksi/{sanksi}', [AdminSanksiController::class, 'update'])->name('sanksi.update');

    // Manajemen Kategori (PBI #30)
    Route::prefix('kategori')->name('kategori.')->group(function () {
        Route::get('/', [AdminKategoriController::class, 'index'])->name('index');
        Route::post('/', [AdminKategoriController::class, 'store'])->name('store');
        Route::put('/{kategori}', [AdminKategoriController::class, 'update'])->name('update');
        Route::patch('/{kategori}/toggle', [AdminKategoriController::class, 'toggle'])->name('toggle');
        Route::delete('/{kategori}', [AdminKategoriController::class, 'destroy'])->name('destroy');
    });

    // Rekapitulasi Laporan (PBI #35)
    Route::get('/rekapitulasi', [AdminRekapitulasiController::class, 'index'])->name('rekapitulasi.index');

    // Bantuan Reset Akun Warga
    Route::prefix('reset-akun')->name('reset-akun.')->group(function () {
        Route::get('/', [ResetAkunWargaController::class, 'index'])->name('index');
        Route::post('/{user}/kirim-tautan', [ResetAkunWargaController::class, 'kirimTautan'])->name('kirim-tautan');
        Route::post('/{user}/kata-sandi-sementara', [ResetAkunWargaController::class, 'kataSandiSementara'])->name('kata-sandi-sementara');
    });
});

// Grup Rute Kepala Desa
Route::middleware(['auth', 'role:kepala_desa'])->prefix('kepala')->name('kepala.')->group(function () {
    Route::get('/dashboard', [KepalaDashboardController::class, 'index'])->name('dashboard');

    // Monitoring & Supervisi Pengaduan Desa
    Route::prefix('pengaduan')->name('pengaduan.')->group(function () {
        Route::get('/', [KepalaPengaduanController::class, 'index'])->name('index');
        Route::get('/{pengaduan}', [KepalaPengaduanController::class, 'show'])->name('show');

        // Pengingat tindak lanjut ke Admin Desa (PBI #50, #51)
        Route::post('/{pengaduan}/pengingat', [KepalaPengingatController::class, 'store'])->name('pengingat');
    });

    // Riwayat Sanksi Warga, hanya baca (PBI #49)
    Route::get('/sanksi', [KepalaSanksiController::class, 'index'])->name('sanksi.index');
});

// Pengaturan Profil Pengguna
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Perpanjang sesi dari popup peringatan (aktivitas dicatat oleh middleware BatasiSesiTidakAktif)
    Route::post('/sesi/perpanjang', fn () => response()->noContent())->name('sesi.perpanjang');
});

require __DIR__.'/auth.php';
