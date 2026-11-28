<x-app-layout>
    <div class="max-w-4xl mx-auto space-y-6">
        <a href="{{ route('warga.aspirasi.index') }}" class="tombol-kembali inline-flex items-center gap-1.5 text-xs sm:text-sm font-medium text-gray-500 hover:text-gray-900 transition-colors">
            <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            <span>Kembali ke Aspirasi Warga</span>
        </a>

        {{-- ==================== ISI ASPIRASI (PBI #40) ==================== --}}
        <article class="bg-white p-6 sm:p-8 rounded-2xl shadow-xs border border-[#E2E8E4] space-y-6">
            @include('warga.aspirasi.partials.detail')

            <div class="flex flex-wrap items-center justify-between gap-3">
                @include('warga.aspirasi.partials.tombol-dukung', ['aspirasi' => $pengaduan])

                {{-- Hapus aspirasi milik sendiri selama masih Diajukan (PBI #56) --}}
                @can('delete', $pengaduan)
                    <form method="POST" action="{{ route('warga.aspirasi.destroy', $pengaduan) }}"
                          data-konfirmasi="Aspirasi ini tidak akan tampil lagi untuk warga lain. Dukungan dan komentar pada aspirasi ini ikut tidak ditampilkan."
                          data-konfirmasi-judul="Hapus aspirasi ini?"
                          data-konfirmasi-tombol="Hapus"
                          data-konfirmasi-jenis="bahaya">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl border border-red-200 bg-red-50 hover:bg-red-100 hover:border-red-300 text-red-700 text-sm font-semibold transition-colors cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            Hapus Aspirasi
                        </button>
                    </form>
                @endcan
            </div>
        </article>

        {{-- ==================== KOMENTAR PUBLIK (PBI #42) ==================== --}}
        @include('pengaduan.partials.komentar-section')
    </div>
</x-app-layout>
