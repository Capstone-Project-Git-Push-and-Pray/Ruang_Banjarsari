<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\FilterSanksiRequest;
use App\Http\Requests\UbahSanksiRequest;
use App\Models\Sanksi;
use App\Services\SanksiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class SanksiController extends Controller
{
    public function __construct(private SanksiService $sanksiService) {}

    /**
     * Tampilkan seluruh sanksi warga, dipisah per fitur dan dapat difilter (PBI #49).
     */
    public function index(FilterSanksiRequest $request): View
    {
        return view('admin.sanksi.index', $this->sanksiService->dataDaftar($request->validated()));
    }

    /**
     * Ubah masa berlaku, buka kembali, atau batalkan sanksi warga (PBI #49).
     */
    public function update(UbahSanksiRequest $request, Sanksi $sanksi): RedirectResponse
    {
        $validated = $request->validated();
        $admin = $request->user();

        if ($sanksi->jenis_pencabutan === Sanksi::PENCABUTAN_DIBATALKAN
            || ($validated['tindakan'] !== Sanksi::PENCABUTAN_DIBATALKAN && $sanksi->dicabut_pada !== null)) {
            return back()->with('error', 'Sanksi ini sudah dicabut sehingga tidak dapat diubah lagi.');
        }

        $pesan = match ($validated['tindakan']) {
            'ubah' => $this->ubahMasaBerlaku($request, $sanksi),
            Sanksi::PENCABUTAN_DIAKHIRI => 'Sanksi diakhiri dan fitur warga dibuka kembali.',
            Sanksi::PENCABUTAN_DIBATALKAN => 'Sanksi dibatalkan dan tidak dihitung sebagai pelanggaran.',
        };

        if ($validated['tindakan'] !== 'ubah') {
            $this->sanksiService->cabut($sanksi, $validated['tindakan'], $admin, $validated['catatan_admin']);
        }

        return back()->with('success', $pesan);
    }

    /**
     * Simpan masa berlaku baru dan kembalikan pesan untuk admin.
     */
    private function ubahMasaBerlaku(UbahSanksiRequest $request, Sanksi $sanksi): string
    {
        $berakhirPada = $request->boolean('permanen') ? null : Carbon::parse($request->validated('berakhir_pada'));

        $this->sanksiService->ubahMasaBerlaku($sanksi, $berakhirPada, $request->user(), $request->validated('catatan_admin'));

        return 'Masa berlaku sanksi diperbarui.';
    }
}
