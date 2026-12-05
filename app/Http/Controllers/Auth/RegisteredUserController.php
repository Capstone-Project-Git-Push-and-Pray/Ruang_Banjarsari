<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\RegistrasiWargaService;
use App\Services\VerifikasiEmailService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Tampilkan formulir pendaftaran warga baru.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Tangani pengiriman data formulir pendaftaran warga baru.
     */
    public function store(Request $request, RegistrasiWargaService $service, VerifikasiEmailService $verifikasiEmail): RedirectResponse
    {
        $validated = $request->validate([
            'nama_lengkap' => ['required', 'string', 'min:3', 'max:255', 'regex:/^[\pL\s]+$/u'],
            'nik' => ['required', 'string', 'size:16', 'regex:/^[0-9]{16}$/', 'unique:'.User::class.',nik'],
            'tanggal_lahir' => ['required', 'date'],
            'alamat' => ['required', 'string'],
            'rt' => ['required', 'string', 'max:3'],
            'rw' => ['required', 'string', 'max:3'],
            'dusun' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class.',email'],
            'telepon' => ['required', 'string', 'max:20'],
            'whatsapp' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'confirmed', Rules\Password::min(8)],
            'persetujuan' => ['accepted'],
        ], [
            'nama_lengkap.required' => 'Nama lengkap sesuai KTP wajib diisi.',
            'nama_lengkap.regex' => 'Nama lengkap hanya boleh berisi huruf dan spasi.',
            'nama_lengkap.min' => 'Nama lengkap minimal 3 huruf.',
            'nik.required' => 'NIK wajib diisi.',
            'nik.size' => 'NIK harus berjumlah 16 digit.',
            'nik.regex' => 'NIK harus berupa 16 digit angka.',
            'nik.unique' => 'NIK ini sudah terdaftar dalam sistem.',
            'tanggal_lahir.required' => 'Tanggal lahir wajib diisi.',
            'tanggal_lahir.date' => 'Format tanggal lahir tidak valid.',
            'alamat.required' => 'Alamat lengkap KTP wajib diisi.',
            'rt.required' => 'RT wajib diisi.',
            'rw.required' => 'RW wajib diisi.',
            'dusun.required' => 'Dusun wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'telepon.required' => 'Nomor telepon / HP wajib diisi.',
            'email.unique' => 'Alamat email ini sudah terdaftar.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal harus 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'persetujuan.accepted' => 'Anda wajib menyetujui kebijakan privasi dan ketentuan yang berlaku.',
        ]);

        $user = $service->daftarkan($validated);

        event(new Registered($user));

        // Akun belum dapat digunakan sebelum email diverifikasi dengan kode yang dikirim ke email pendaftar
        $verifikasiEmail->arahkanKeVerifikasi($request, $user);

        return redirect()->route('verifikasi-email.tampil');
    }
}
