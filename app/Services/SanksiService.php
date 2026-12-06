<?php

namespace App\Services;

use App\Enums\AksiModerasi;
use App\Enums\FiturSanksi;
use App\Models\RiwayatModerasi;
use App\Models\Sanksi;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class SanksiService
{
    /**
     * Terapkan sanksi bertingkat otomatis setelah konten warga dihapus karena pelanggaran (PBI #46, PBI #47).
     * Dipanggil di dalam transaksi penghapusan konten.
     *
     * @return Sanksi|null Null jika penghapusan tidak memicu sanksi.
     */
    public function terapkanOtomatis(RiwayatModerasi $riwayat): ?Sanksi
    {
        if ($riwayat->aksi !== AksiModerasi::Hapus || $riwayat->alasan?->memicuSanksi() !== true) {
            return null;
        }

        // Kunci baris warga agar dua penghapusan bersamaan tidak menghasilkan tingkat yang sama
        $warga = User::query()->lockForUpdate()->find($riwayat->pemilik_id);

        if ($warga === null || ! $warga->isWarga()) {
            return null;
        }

        $fitur = FiturSanksi::untukKonten($riwayat->jenis_konten);
        $tingkat = $warga->sanksi()->where('fitur', $fitur)->dihitung()->count() + 1;
        $durasiHari = $fitur->durasiHari($tingkat);
        $mulai = now();

        return $warga->sanksi()->create([
            'fitur' => $fitur,
            'tingkat' => $tingkat,
            'riwayat_moderasi_id' => $riwayat->id,
            'mulai_pada' => $mulai,
            'berakhir_pada' => $durasiHari === null ? null : $mulai->copy()->addDays($durasiHari),
            'permanen' => $durasiHari === null,
        ]);
    }

    /**
     * Siapkan data daftar sanksi warga yang dipisah per fitur dan dapat difilter (PBI #49).
     * Dipakai halaman Manajemen Sanksi Admin Desa dan Riwayat Sanksi Kepala Desa.
     *
     * @param  array{q?: string|null, fitur?: string|null, status?: string|null, tanggal_mulai?: string|null, tanggal_selesai?: string|null}  $filter
     * @return array{sanksiList: LengthAwarePaginator, jumlahBerlaku: int, fiturAktif: FiturSanksi|null, jumlahPerFitur: array<string, int>, adaFilter: bool}
     */
    public function dataDaftar(array $filter): array
    {
        $kataKunci = trim($filter['q'] ?? '');
        $fiturAktif = FiturSanksi::tryFrom((string) ($filter['fitur'] ?? ''));
        $statusAktif = $filter['status'] ?? 'berlaku';
        $tanggalMulai = $filter['tanggal_mulai'] ?? null;
        $tanggalSelesai = $filter['tanggal_selesai'] ?? null;

        $sanksiTersaring = Sanksi::query()
            ->when($statusAktif === 'berlaku', fn ($query) => $query->berlaku())
            ->when($tanggalMulai, fn ($query, string $tanggal) => $query->whereDate('mulai_pada', '>=', $tanggal))
            ->when($tanggalSelesai, fn ($query, string $tanggal) => $query->whereDate('mulai_pada', '<=', $tanggal))
            ->when($kataKunci !== '', fn ($query) => $query->whereHas(
                'user',
                fn ($userQuery) => $userQuery->whereAny(['nama_lengkap', 'nik'], 'like', "%{$kataKunci}%")
            ));

        $sanksiList = (clone $sanksiTersaring)
            ->with(['user', 'riwayatModerasi', 'diubahOleh'])
            ->when($fiturAktif, fn ($query) => $query->where('fitur', $fiturAktif))
            ->latest('mulai_pada')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        /** @var array<string, int> $jumlahPerFitur */
        $jumlahPerFitur = (clone $sanksiTersaring)->toBase()
            ->selectRaw('fitur, COUNT(*) as jumlah')
            ->groupBy('fitur')
            ->pluck('jumlah', 'fitur')
            ->map(fn ($jumlah) => (int) $jumlah)
            ->all();

        return [
            'sanksiList' => $sanksiList,
            'jumlahBerlaku' => Sanksi::berlaku()->count(),
            'fiturAktif' => $fiturAktif,
            'jumlahPerFitur' => $jumlahPerFitur,
            'adaFilter' => $kataKunci !== '' || $statusAktif !== 'berlaku' || $tanggalMulai || $tanggalSelesai,
        ];
    }

    /**
     * Ubah masa berlaku sanksi (PBI #49).
     */
    public function ubahMasaBerlaku(Sanksi $sanksi, ?CarbonInterface $berakhirPada, User $admin, string $catatan): void
    {
        $sanksi->update([
            'berakhir_pada' => $berakhirPada,
            'permanen' => $berakhirPada === null,
            'catatan_admin' => $catatan,
            'diubah_oleh' => $admin->id,
        ]);
    }

    /**
     * Cabut sanksi (PBI #49).
     *
     * - Diakhiri: fitur dibuka kembali karena warga sudah membaik; tetap dihitung sebagai pelanggaran.
     * - Dibatalkan: sanksi keliru karena kesalahan moderasi; tidak dihitung untuk tingkat berikutnya.
     */
    public function cabut(Sanksi $sanksi, string $jenisPencabutan, User $admin, string $catatan): void
    {
        DB::transaction(function () use ($sanksi, $jenisPencabutan, $admin, $catatan): void {
            $terkunci = Sanksi::query()->lockForUpdate()->findOrFail($sanksi->id);

            if ($terkunci->jenis_pencabutan === Sanksi::PENCABUTAN_DIBATALKAN) {
                return;
            }

            $terkunci->update([
                'dicabut_pada' => $terkunci->dicabut_pada ?? now(),
                'jenis_pencabutan' => $jenisPencabutan,
                'catatan_admin' => $catatan,
                'diubah_oleh' => $admin->id,
            ]);
        });
    }
}
