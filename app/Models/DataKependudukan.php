<?php

namespace App\Models;

use Database\Factories\DataKependudukanFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class DataKependudukan extends Model
{
    /** @use HasFactory<DataKependudukanFactory> */
    use HasFactory;

    protected $table = 'data_kependudukan';

    /**
     * Pilihan jenis kelamin yang valid.
     *
     * @var list<string>
     */
    public const PILIHAN_JENIS_KELAMIN = ['Laki-laki', 'Perempuan'];

    /**
     * Atribut yang boleh diisi secara massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'nik',
        'nama_lengkap',
        'jenis_kelamin',
        'tanggal_lahir',
        'alamat',
        'rt',
        'rw',
        'dusun',
    ];

    /**
     * Casting atribut.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            // Diserialisasi sebagai tanggal polos (Y-m-d), bukan waktu UTC, agar tidak mundur satu hari di WIB
            'tanggal_lahir' => 'date:Y-m-d',
        ];
    }

    /**
     * Relasi ke akun pengguna SILAFA jika warga telah mendaftar di sistem.
     */
    public function user(): HasOne
    {
        return $this->hasOne(User::class, 'nik', 'nik');
    }

    /**
     * Hitung usia berdasarkan tanggal lahir.
     */
    public function getUsiaAttribute(): ?int
    {
        return $this->tanggal_lahir ? $this->tanggal_lahir->age : null;
    }
}
