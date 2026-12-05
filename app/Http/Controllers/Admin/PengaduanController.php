<?php

namespace App\Http\Controllers\Admin;

use App\Enums\JenisLaporan;
use App\Enums\StatusLaporan;
use App\Http\Controllers\Controller;
use App\Mail\StatusLaporanDiperbaruiMail;
use App\Models\Kategori;
use App\Models\Pengaduan;
use App\Models\RiwayatStatus;
use App\Services\PengingatTindakLanjutService;
use Database\Seeders\PengaduanSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PengaduanController extends Controller
{
    /**
     * Tampilkan seluruh daftar laporan warga desa dengan filter, pencarian, dan paginasi (PBI #27).
     */
    public function index(Request $request, PengingatTindakLanjutService $pengingatService): View
    {
        // Berikan contoh pengaduan otomatis pada mode development jika belum ada data pengaduan
        if (app()->environment('local') && ! app()->runningUnitTests()) {
            if (Pengaduan::where('jenis', JenisLaporan::Pengaduan)->count() === 0) {
                (new PengaduanSeeder)->run();
            }
        }

        // Halaman Kelola Pengaduan khusus laporan berjenis Pengaduan; aspirasi dikelola di halaman Aspirasi
        $query = Pengaduan::with(['user', 'kategori', 'lampiran'])
            ->where('jenis', JenisLaporan::Pengaduan)
            ->latest();

        // Filter berdasarkan Status Laporan
        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        // Filter berdasarkan Kategori
        if ($request->filled('kategori_id')) {
            $query->where('kategori_id', $request->query('kategori_id'));
        }

        // Filter berdasarkan tanggal pengajuan (format Y-m-d dari kalender); tanggal tidak valid diabaikan
        $tanggalDipilih = $this->tanggalFilter($request->query('tanggal'));
        if ($tanggalDipilih !== null) {
            $query->whereDate('created_at', $tanggalDipilih->toDateString());
        }

        // Pencarian teks (judul, deskripsi, lokasi, nama pelapor, NIK)
        if ($request->filled('q')) {
            $search = trim((string) $request->query('q'));
            $query->where(function ($sub) use ($search) {
                $sub->where('judul', 'like', "%{$search}%")
                    ->orWhere('deskripsi', 'like', "%{$search}%")
                    ->orWhere('lokasi', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('nama_lengkap', 'like', "%{$search}%")
                            ->orWhere('nik', 'like', "%{$search}%");
                    });
            });
        }

        $pengaduans = $query->paginate(15)->withQueryString();

        $kategoriList = Kategori::orderBy('nama')->get();
        $statusList = StatusLaporan::pengaduanCases();

        // Laporan pada halaman ini dikelompokkan per tanggal pengajuan (terbaru di atas)
        $laporanPerTanggal = $pengaduans->getCollection()
            ->groupBy(fn (Pengaduan $laporan) => $laporan->created_at->toDateString());

        // Pengingat aktif dari Kepala Desa untuk laporan pengaduan (PBI #52)
        $kotakPengingat = $pengingatService->aktifUntukJenis(JenisLaporan::Pengaduan);

        return view('admin.pengaduan.index', compact(
            'pengaduans',
            'laporanPerTanggal',
            'tanggalDipilih',
            'kategoriList',
            'statusList',
            'kotakPengingat'
        ));
    }

    /**
     * Ubah nilai filter tanggal (Y-m-d) menjadi tanggal; kembalikan null bila kosong atau tidak valid.
     */
    private function tanggalFilter(mixed $nilai): ?Carbon
    {
        if (! is_string($nilai) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $nilai)) {
            return null;
        }

        $tanggal = Carbon::createFromFormat('!Y-m-d', $nilai);

        return $tanggal !== false && $tanggal->format('Y-m-d') === $nilai ? $tanggal : null;
    }

    /**
     * Tampilkan detail laporan warga beserta data pelapor, lampiran foto, dan riwayat status (PBI #28).
     */
    public function show(Pengaduan $pengaduan): View
    {
        Gate::authorize('view', $pengaduan);

        return view('admin.pengaduan.show', [
            'pengaduan' => $pengaduan->load([
                'user',
                'kategori',
                'lampiran',
                'riwayatStatus.diubahOleh',
                'komentar.user',
            ]),
        ]);
    }

    /**
     * Perbarui status laporan beserta catatan tindak lanjut (PBI #29).
     * Urutan valid: Diajukan -> Ditinjau -> Diproses -> Selesai / Ditolak.
     * Catatan wajib diisi saat status Ditolak.
     */
    public function updateStatus(Request $request, Pengaduan $pengaduan): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::enum(StatusLaporan::class)],
            'catatan' => [
                in_array($request->input('status'), [StatusLaporan::Ditolak->value, StatusLaporan::TidakDapatDitindaklanjuti->value], true) ? 'required' : 'nullable',
                'string',
                'max:1000',
            ],
        ], [
            'status.required' => 'Status baru laporan wajib dipilih.',
            'catatan.required' => 'Catatan penjelasan wajib dicantumkan saat menolak laporan atau tidak dapat menindaklanjuti aspirasi.',
            'catatan.max' => 'Catatan maksimal terdiri dari 1000 karakter.',
        ]);

        $targetStatus = StatusLaporan::from($validated['status']);

        // Jika aspirasi dan targetStatus adalah Ditolak, sinkronkan ke TidakDapatDitindaklanjuti
        if ($pengaduan->isAspirasi() && $targetStatus === StatusLaporan::Ditolak) {
            $targetStatus = StatusLaporan::TidakDapatDitindaklanjuti;
        }

        // Validasi urutan status
        if (! $pengaduan->canTransitionTo($targetStatus)) {
            return back()->withErrors([
                'status' => "Perubahan status dari {$pengaduan->status->label()} ke {$targetStatus->label()} tidak diizinkan.",
            ]);
        }

        DB::transaction(function () use ($pengaduan, $targetStatus, $validated, $request) {
            $pengaduan->update([
                'status' => $targetStatus,
            ]);

            RiwayatStatus::create([
                'pengaduan_id' => $pengaduan->id,
                'status' => $targetStatus->value,
                'catatan' => $validated['catatan'] ?? null,
                'diubah_oleh' => $request->user()->id,
            ]);
        });

        // PBI #32: Kirim notifikasi email kepada warga jika warga memiliki email terdaftar
        $this->kirimEmailPerubahanStatus($pengaduan, $targetStatus, $validated['catatan'] ?? null);

        $redirectRoute = $pengaduan->jenis === JenisLaporan::Aspirasi
            ? 'admin.aspirasi.show'
            : 'admin.pengaduan.show';

        return redirect()->route($redirectRoute, $pengaduan)
            ->with('status', 'status-laporan-diperbarui');
    }

    /**
     * Ubah keputusan penolakan (Ditolak / Tidak Ditindaklanjuti) yang keliru diklik Admin Desa.
     * Laporan dikembalikan ke status terakhir sebelum ditolak, alasan wajib dicatat ke riwayat status,
     * lalu Admin Desa dapat memilih tahap tindak lanjut yang benar.
     */
    public function ubahKeputusan(Request $request, Pengaduan $pengaduan): RedirectResponse
    {
        $validated = $request->validate([
            'alasan_ubah_keputusan' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'alasan_ubah_keputusan.required' => 'Alasan mengubah keputusan wajib diisi.',
            'alasan_ubah_keputusan.min' => 'Alasan mengubah keputusan minimal 5 karakter.',
            'alasan_ubah_keputusan.max' => 'Alasan mengubah keputusan maksimal 1000 karakter.',
        ]);

        if (! $pengaduan->keputusanPenolakanDapatDiubah()) {
            return back()->withErrors([
                'alasan_ubah_keputusan' => 'Keputusan hanya dapat diubah saat laporan berstatus Ditolak atau Tidak Ditindaklanjuti.',
            ]);
        }

        $statusPenolakan = $pengaduan->status;
        $statusKembali = $pengaduan->statusSebelumPenolakan();
        $catatan = "Keputusan {$statusPenolakan->label()} dibatalkan oleh Admin Desa dan laporan dikembalikan ke tahap {$statusKembali->label()}. Alasan: {$validated['alasan_ubah_keputusan']}";

        DB::transaction(function () use ($pengaduan, $statusKembali, $catatan, $request) {
            $pengaduan->update(['status' => $statusKembali]);

            RiwayatStatus::create([
                'pengaduan_id' => $pengaduan->id,
                'status' => $statusKembali->value,
                'catatan' => $catatan,
                'diubah_oleh' => $request->user()->id,
            ]);
        });

        $this->kirimEmailPerubahanStatus($pengaduan, $statusKembali, $catatan);

        $redirectRoute = $pengaduan->isAspirasi() ? 'admin.aspirasi.show' : 'admin.pengaduan.show';

        return redirect()->route($redirectRoute, $pengaduan)
            ->with('success', "Keputusan {$statusPenolakan->label()} dibatalkan. Status dikembalikan ke {$statusKembali->label()}, silakan pilih tahap tindak lanjut yang benar.");
    }

    /**
     * Kirim notifikasi email perubahan status kepada warga pelapor bila memiliki email (PBI #32).
     */
    private function kirimEmailPerubahanStatus(Pengaduan $pengaduan, StatusLaporan $status, ?string $catatan): void
    {
        $pelapor = $pengaduan->user;
        if (! $pelapor || empty($pelapor->email)) {
            return;
        }

        try {
            Mail::to($pelapor->email)->send(new StatusLaporanDiperbaruiMail($pengaduan, $status, $catatan));
        } catch (\Throwable $e) {
            Log::warning("Gagal mengirim notifikasi email perubahan status laporan #{$pengaduan->id}: {$e->getMessage()}");
        }
    }
}
