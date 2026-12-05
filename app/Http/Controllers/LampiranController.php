<?php

namespace App\Http\Controllers;

use App\Models\Lampiran;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LampiranController extends Controller
{
    /**
     * Tampilkan berkas foto lampiran kepada pengguna yang berhak (PBI #25, PBI #38).
     * Laporan yang sudah dihapus atau berkas yang hilang: 404.
     * Lampiran laporan milik orang lain yang tidak boleh dilihat: 403.
     */
    public function show(Lampiran $lampiran): StreamedResponse
    {
        abort_if($lampiran->pengaduan === null, 404);
        abort_unless(Gate::allows('view', $lampiran), 403, 'Anda tidak memiliki izin untuk membuka lampiran ini karena lampiran tersebut milik laporan warga lain.');

        $disk = Storage::disk(Lampiran::DISK);
        abort_unless($disk->exists($lampiran->path), 404);

        return $disk->response($lampiran->path, headers: ['Cache-Control' => 'private, no-store']);
    }
}
