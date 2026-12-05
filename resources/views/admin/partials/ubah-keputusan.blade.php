{{--
    Kartu status final penolakan beserta tombol "Ubah Keputusan".
    Mencegah salah klik Tolak / Tidak Ditindaklanjuti: Admin Desa dapat mengembalikan laporan ke tahap sebelum ditolak
    dengan mencantumkan alasan yang tercatat di riwayat status.
    Membutuhkan: $pengaduan dan $namaLaporan ('Laporan' | 'Aspirasi').
--}}
@php
    $statusKembali = $pengaduan->statusSebelumPenolakan();
@endphp
<div x-data="{ bukaUbahKeputusan: {{ $errors->has('alasan_ubah_keputusan') ? 'true' : 'false' }} }"
     class="bg-white p-6 rounded-3xl border border-[#E2E8E4] shadow-xs">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-start gap-3">
            <div class="w-10 h-10 rounded-2xl bg-red-50 text-red-600 flex items-center justify-center shrink-0 border border-red-100">
                <i data-lucide="octagon-x" class="w-5 h-5"></i>
            </div>
            <div class="space-y-0.5">
                <span class="font-bold text-sm text-gray-900 block">Status {{ $namaLaporan }}: {{ $pengaduan->status->label() }}</span>
                <span class="text-xs text-gray-500 block">
                    {{ $namaLaporan }} ini telah diputuskan {{ strtolower($pengaduan->status->label()) }}. Jika keputusan ini keliru, ubah keputusan untuk mengembalikannya ke tahap {{ $statusKembali->label() }}.
                </span>
            </div>
        </div>
        <button type="button" @click="bukaUbahKeputusan = true"
                class="shrink-0 inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-[#1F6B4F] text-[#1F6B4F] hover:bg-emerald-50 text-xs font-semibold transition-colors">
            <i data-lucide="pencil-line" class="w-4 h-4"></i>
            <span>Ubah Keputusan</span>
        </button>
    </div>

    {{-- Popup konfirmasi ubah keputusan --}}
    <div x-show="bukaUbahKeputusan"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         @keydown.escape.window="bukaUbahKeputusan = false"
         class="fixed inset-0 z-50 overflow-y-auto bg-gray-900/50 backdrop-blur-xs flex items-center justify-center p-4"
         role="dialog" aria-modal="true" aria-labelledby="judul-ubah-keputusan"
         style="display: none;">
        <div @click.away="bukaUbahKeputusan = false"
             class="bg-white rounded-3xl max-w-lg w-full p-6 sm:p-8 border border-[#E2E8E4] shadow-2xl space-y-5">
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0 border border-amber-200">
                        <i data-lucide="rotate-ccw" class="w-6 h-6"></i>
                    </div>
                    <div>
                        <h3 id="judul-ubah-keputusan" class="font-extrabold text-lg text-gray-900">Ubah Keputusan {{ $pengaduan->status->label() }}</h3>
                        <p class="text-xs text-gray-500">{{ $namaLaporan }}: {{ $pengaduan->judul }}</p>
                    </div>
                </div>
                <button type="button" @click="bukaUbahKeputusan = false" class="text-gray-400 hover:text-gray-600 p-1.5 rounded-xl hover:bg-gray-100 transition">
                    <span class="sr-only">Tutup</span>
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <div class="p-3.5 rounded-2xl bg-amber-50 border border-amber-200 text-xs text-amber-900 leading-relaxed">
                Status akan dikembalikan dari <strong>{{ $pengaduan->status->label() }}</strong> ke <strong>{{ $statusKembali->label() }}</strong>.
                Setelah itu Anda dapat memilih tahap tindak lanjut yang benar. Perubahan ini tercatat di riwayat status dan diberitahukan kepada warga.
            </div>

            <form method="POST" action="{{ route('admin.pengaduan.keputusan.ubah', $pengaduan) }}" class="space-y-4">
                @csrf
                @method('patch')
                <div class="space-y-1.5">
                    <label for="alasan_ubah_keputusan" class="text-xs sm:text-sm font-semibold text-gray-800 block">
                        Alasan Mengubah Keputusan <span class="text-rose-500">*</span>
                    </label>
                    <textarea id="alasan_ubah_keputusan"
                              name="alasan_ubah_keputusan"
                              rows="3"
                              required
                              minlength="5"
                              maxlength="1000"
                              placeholder="Contoh: Salah memilih tombol Tolak, laporan ini seharusnya diproses."
                              class="w-full px-4 py-3 bg-white border border-[#E2E8E4] rounded-xl text-sm text-gray-800 placeholder-gray-400 focus:outline-none focus:border-[#1F6B4F] focus:ring-2 focus:ring-[#1F6B4F]/20">{{ old('alasan_ubah_keputusan') }}</textarea>
                    <x-input-error :messages="$errors->get('alasan_ubah_keputusan')" />
                </div>

                <div class="pt-3 flex items-center justify-end gap-3 border-t border-[#E2E8E4]">
                    <button type="button" @click="bukaUbahKeputusan = false"
                            class="px-4 py-2.5 rounded-xl border border-gray-300 text-gray-700 hover:bg-gray-50 text-xs sm:text-sm font-semibold transition">
                        Batal
                    </button>
                    <button type="submit"
                            class="px-4 py-2.5 rounded-xl bg-[#1F6B4F] hover:bg-[#174B39] text-white text-xs sm:text-sm font-semibold transition inline-flex items-center gap-2">
                        <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                        <span>Kembalikan ke {{ $statusKembali->label() }}</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
