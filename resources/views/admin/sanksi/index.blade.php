<x-admin-layout>
    @php
        $title = 'Manajemen Sanksi';
        $breadcrumb = 'Manajemen Sanksi';
        $kelasInput = 'block w-full py-2 px-3 text-xs rounded-xl border border-[#E2E8E4] text-gray-800 bg-gray-50/40 focus:border-[#1F6B4F] focus:ring-1 focus:ring-[#1F6B4F]';
    @endphp

    <div class="space-y-6">
        <div class="bg-white rounded-3xl p-6 sm:p-8 border border-[#E2E8E4] shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="font-extrabold text-2xl text-gray-900 tracking-tight">Manajemen Sanksi Warga</h1>
                <p class="text-xs sm:text-sm text-gray-600 mt-2 max-w-3xl">
                    Sanksi diterapkan otomatis saat aspirasi atau komentar dihapus karena spam, kata kasar, informasi palsu, atau data pribadi.
                    Ubah masa berlaku, buka kembali fitur warga yang sudah membaik, atau batalkan sanksi yang keliru.
                </p>
            </div>
            <span class="shrink-0 px-4 py-2 rounded-2xl bg-red-50 border border-red-200 text-red-700 text-sm font-bold">{{ $jumlahBerlaku }} sanksi berlaku</span>
        </div>

        @include('sanksi.partials.daftar', ['ruteIndex' => 'admin.sanksi.index', 'bisaKelola' => true])
    </div>
</x-admin-layout>
