<?php

namespace App\Http\Controllers\Warga;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\RegistrasiWargaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StatusPendaftaranController extends Controller
{
    /**
     * Tampilkan halaman status pendaftaran warga (Menunggu Tinjauan atau Ditolak).
     */
    public function show(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->isAktif()) {
            return redirect()->route('dashboard')
                ->with('info', 'Akun Anda sudah berstatus aktif.');
        }

        return view('warga.status-pendaftaran', compact('user'));
    }

    /**
     * Tangani pengajuan ulang perbaikan data bagi akun yang ditolak.
     */
    public function ajukanUlang(Request $request, RegistrasiWargaService $service): RedirectResponse
    {
        $user = $request->user();

        if (! $user->isDitolak()) {
            return redirect()->route('pendaftaran.status')
                ->with('warning', 'Pengajuan ulang data hanya dapat dilakukan jika pendaftaran akun Anda berstatus ditolak.');
        }

        $validated = $request->validate([
            'nama_lengkap' => ['required', 'string', 'min:3', 'max:255', 'regex:/^[\pL\s]+$/u'],
            'tanggal_lahir' => ['required', 'date'],
            'alamat' => ['required', 'string'],
            'rt' => ['required', 'string', 'max:3'],
            'rw' => ['required', 'string', 'max:3'],
            'dusun' => ['required', 'string', 'max:100'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class, 'email')->ignore($user->id),
            ],
            'telepon' => ['required', 'string', 'max:20'],
            'whatsapp' => ['nullable', 'string', 'max:20'],
        ], [
            'nama_lengkap.required' => 'Nama lengkap sesuai KTP wajib diisi.',
            'nama_lengkap.regex' => 'Nama lengkap hanya boleh berisi huruf dan spasi.',
            'nama_lengkap.min' => 'Nama lengkap minimal 3 huruf.',
            'tanggal_lahir.required' => 'Tanggal lahir wajib diisi.',
            'tanggal_lahir.date' => 'Format tanggal lahir tidak valid.',
            'alamat.required' => 'Alamat tempat tinggal wajib diisi.',
            'rt.required' => 'RT wajib diisi.',
            'rw.required' => 'RW wajib diisi.',
            'dusun.required' => 'Dusun tempat tinggal wajib diisi.',
            'email.required' => 'Alamat email wajib diisi untuk keperluan reset kata sandi.',
            'email.email' => 'Format alamat email tidak valid.',
            'telepon.required' => 'Nomor telepon / HP wajib diisi.',
            'email.unique' => 'Alamat email ini telah digunakan oleh akun lain.',
        ]);

        $service->ajukanUlang($user, $validated);

        if ($user->isAktif()) {
            return redirect()->route('dashboard')
                ->with('success', 'Data Anda berhasil diperbaiki dan cocok dengan data kependudukan. Akun Anda kini aktif!');
        }

        return redirect()->route('pendaftaran.status')
            ->with('info', 'Data perbaikan berhasil dikirim. Akun Anda saat ini sedang menunggu peninjauan ulang oleh Admin Desa.');
    }
}
