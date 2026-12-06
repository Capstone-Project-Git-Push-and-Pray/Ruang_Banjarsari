<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="font-bold text-xl text-gray-900 leading-tight">
                    Riwayat Sanksi Warga
                </h2>
                <p class="text-xs text-gray-500 mt-1">Pantau sanksi yang diterapkan atas pelanggaran konten warga. Perubahan sanksi dilakukan oleh Admin Desa.</p>
            </div>
            <span class="shrink-0 self-start sm:self-auto px-4 py-2 rounded-2xl bg-red-50 border border-red-200 text-red-700 text-sm font-bold">{{ $jumlahBerlaku }} sanksi berlaku</span>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @include('sanksi.partials.daftar', ['ruteIndex' => 'kepala.sanksi.index', 'bisaKelola' => false, 'denganFilterTanggal' => true])
        </div>
    </div>
</x-app-layout>
