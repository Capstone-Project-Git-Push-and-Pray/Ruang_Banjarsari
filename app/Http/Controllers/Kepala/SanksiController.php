<?php

namespace App\Http\Controllers\Kepala;

use App\Http\Controllers\Controller;
use App\Http\Requests\FilterSanksiRequest;
use App\Services\SanksiService;
use Illuminate\View\View;

class SanksiController extends Controller
{
    public function __construct(private SanksiService $sanksiService) {}

    /**
     * Tampilkan daftar dan riwayat sanksi warga untuk Kepala Desa tanpa aksi perubahan (PBI #49).
     */
    public function index(FilterSanksiRequest $request): View
    {
        return view('kepala.sanksi.index', $this->sanksiService->dataDaftar($request->validated()));
    }
}
