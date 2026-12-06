<?php

namespace App\Http\Requests;

use App\Enums\FiturSanksi;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FilterSanksiRequest extends FormRequest
{
    /**
     * Akses dibatasi middleware peran pada grup rute admin dan kepala desa.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Aturan validasi filter daftar sanksi warga (PBI #49).
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'fitur' => ['nullable', Rule::enum(FiturSanksi::class)],
            'status' => ['nullable', Rule::in(['berlaku', 'semua'])],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
        ];
    }

    /**
     * Pesan validasi filter tanggal sanksi.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tanggal_mulai.date' => 'Tanggal awal tidak valid.',
            'tanggal_selesai.date' => 'Tanggal akhir tidak valid.',
            'tanggal_selesai.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
        ];
    }
}
