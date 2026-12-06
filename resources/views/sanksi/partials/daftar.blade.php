{{--
    Daftar sanksi warga dengan tab fitur, pencarian, dan status (PBI #49).
    Membutuhkan $sanksiList, $fiturAktif, $jumlahPerFitur, $adaFilter, $ruteIndex (nama rute halaman),
    dan $bisaKelola (true untuk Admin Desa; false menampilkan daftar hanya baca untuk Kepala Desa).
    $denganFilterTanggal opsional menampilkan filter rentang tanggal sanksi diberikan.
--}}
    @php
        $tabFitur = [['label' => 'Semua', 'fitur' => null, 'jumlah' => array_sum($jumlahPerFitur)]];
        foreach (\App\Enums\FiturSanksi::cases() as $fitur) {
            $tabFitur[] = ['label' => $fitur->label(), 'fitur' => $fitur, 'jumlah' => $jumlahPerFitur[$fitur->value] ?? 0];
        }
        $denganFilterTanggal = $denganFilterTanggal ?? false;
        $parameterFilter = request()->only(['q', 'status', 'tanggal_mulai', 'tanggal_selesai']);
        $kelasInputTanggal = 'block w-full py-2 px-3 text-xs rounded-xl border border-[#E2E8E4] text-gray-800 bg-gray-50/40 focus:outline-none focus:border-[#1F6B4F] focus:ring-1 focus:ring-[#1F6B4F]';
        $jumlahFilterLanjutan = collect(request()->only(['tanggal_mulai', 'tanggal_selesai']))->filter()->count()
            + (request('status', 'berlaku') !== 'berlaku' ? 1 : 0);
    @endphp
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
        {{-- Tab fitur yang dibatasi (mempertahankan pencarian, status, dan tanggal) --}}
        <nav class="flex flex-wrap items-center gap-2 shrink-0" aria-label="Fitur sanksi">
            @foreach ($tabFitur as $tab)
                @php
                    $aktif = $fiturAktif === $tab['fitur'];
                @endphp
                <a href="{{ route($ruteIndex, array_filter($parameterFilter + ['fitur' => $tab['fitur']?->value])) }}"
                   @if ($aktif) aria-current="page" @endif
                   class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-semibold border transition-colors {{ $aktif ? 'bg-[#1F6B4F] text-white border-[#1F6B4F] shadow-sm' : 'bg-white text-gray-600 border-[#E2E8E4] hover:text-[#1F6B4F] hover:border-[#1F6B4F]/40' }}">
                    {{ $tab['label'] }}
                    <span class="min-w-6 px-1.5 py-0.5 rounded-full text-[11px] font-bold text-center {{ $aktif ? 'bg-white/20 text-white' : 'bg-gray-100 text-gray-600' }}">{{ $tab['jumlah'] }}</span>
                </a>
            @endforeach
        </nav>

        {{-- Pencarian warga dan status (panel filter lanjutan bila filter tanggal aktif) --}}
        <form method="GET" action="{{ route($ruteIndex) }}"
              @if ($denganFilterTanggal) x-data="{ panel: @js($errors->hasAny(['tanggal_mulai', 'tanggal_selesai'])) }" @endif
              class="flex flex-wrap lg:justify-end items-center gap-2">
            @if ($fiturAktif)
                <input type="hidden" name="fitur" value="{{ $fiturAktif->value }}">
            @endif
            <div class="relative w-full sm:w-64">
                <label for="q" class="sr-only">Cari warga</label>
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M11 18a7 7 0 100-14 7 7 0 000 14z"/></svg>
                <input id="q" name="q" type="text" maxlength="100" value="{{ request('q') }}" placeholder="Cari nama atau NIK warga..."
                       class="block w-full py-2.5 pl-9 pr-3 text-xs rounded-xl border border-[#E2E8E4] text-gray-800 bg-white focus:outline-none focus:border-[#1F6B4F] focus:ring-1 focus:ring-[#1F6B4F]">
            </div>
            @if ($denganFilterTanggal)
                {{-- Status dan rentang tanggal dalam panel filter, seperti Riwayat Moderasi --}}
                <div class="relative" @click.outside="panel = false" @keydown.escape.window="panel = false">
                    <button type="button" @click="panel = !panel" :aria-expanded="panel"
                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border text-xs font-semibold transition-colors cursor-pointer {{ $jumlahFilterLanjutan > 0 ? 'border-[#1F6B4F] text-[#1F6B4F] bg-[#F4F9F6]' : 'border-[#E2E8E4] text-gray-700 bg-white hover:border-[#1F6B4F]/40' }}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4h18l-7 8.5V19l-4 2v-8.5L3 4z"/></svg>
                        Filter
                        @if ($jumlahFilterLanjutan > 0)
                            <span class="min-w-5 px-1.5 py-0.5 rounded-full bg-[#1F6B4F] text-white text-[10px] font-bold text-center">{{ $jumlahFilterLanjutan }}</span>
                        @endif
                    </button>

                    <div x-show="panel" x-cloak
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 -translate-y-1"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         class="absolute right-0 z-40 mt-2 w-80 bg-white rounded-2xl border border-[#E2E8E4] shadow-xl p-4 space-y-3.5">
                        <x-filter-dropdown name="status" label="Status"
                                           :selected="request('status', 'berlaku')"
                                           :options="['berlaku' => 'Sedang Berlaku', 'semua' => 'Semua Riwayat']" />
                        <div>
                            <p class="block text-xs font-bold text-gray-700 mb-1.5">Tanggal Sanksi Diberikan</p>
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label for="tanggal_mulai" class="block text-[11px] text-gray-500 mb-1">Dari</label>
                                    <input id="tanggal_mulai" name="tanggal_mulai" type="date" value="{{ request('tanggal_mulai') }}" max="{{ now()->toDateString() }}" class="{{ $kelasInputTanggal }}">
                                </div>
                                <div>
                                    <label for="tanggal_selesai" class="block text-[11px] text-gray-500 mb-1">Sampai</label>
                                    <input id="tanggal_selesai" name="tanggal_selesai" type="date" value="{{ request('tanggal_selesai') }}" max="{{ now()->toDateString() }}" class="{{ $kelasInputTanggal }}">
                                </div>
                            </div>
                            @if ($errors->hasAny(['tanggal_mulai', 'tanggal_selesai']))
                                <p role="alert" class="mt-1.5 text-xs text-rose-600">{{ $errors->first('tanggal_selesai') ?: $errors->first('tanggal_mulai') }}</p>
                            @endif
                        </div>
                        <button type="submit" class="w-full px-4 py-2 bg-[#1F6B4F] hover:bg-[#174B39] text-white text-xs rounded-xl font-semibold shadow-xs transition-colors cursor-pointer">Terapkan Filter</button>
                    </div>
                </div>
            @else
                <x-filter-dropdown class="w-40" name="status" label="Status" label-tersembunyi
                                   :selected="request('status', 'berlaku')"
                                   :options="['berlaku' => 'Sedang Berlaku', 'semua' => 'Semua Riwayat']" />
            @endif
            <button type="submit" class="px-4 py-2.5 bg-[#1F6B4F] hover:bg-[#174B39] text-white text-xs rounded-xl font-semibold shadow-xs transition-colors cursor-pointer">Cari</button>
            {{-- Tampil hanya jika filter digunakan; status "Sedang Berlaku" adalah bawaan halaman --}}
            @if ($adaFilter)
                <a href="{{ route($ruteIndex, $fiturAktif ? ['fitur' => $fiturAktif->value] : []) }}" class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 rounded-xl border border-[#E2E8E4] bg-white hover:bg-gray-50 text-gray-600 text-xs font-semibold transition-colors">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    <span>Hapus Filter</span>
                </a>
            @endif
        </form>
    </div>

    @forelse ($sanksiList as $sanksi)
        @php
            $status = $sanksi->status();
            $idForm = 'sanksi-'.$sanksi->id;
            $isFormAktif = old('form_sanksi') === $idForm;
            $riwayat = $sanksi->riwayatModerasi;
        @endphp
        <div id="{{ $idForm }}" class="bg-white rounded-3xl p-5 sm:p-6 border border-[#E2E8E4] shadow-xs space-y-4"
             @if ($bisaKelola) x-data="{ tindakan: @js($isFormAktif ? old('tindakan') : null), permanen: @js($isFormAktif ? (bool) old('permanen') : $sanksi->permanen) }" @endif>
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="font-bold text-gray-900">{{ $sanksi->user->nama_lengkap }}
                        <span class="font-mono text-xs text-gray-400 ms-1">{{ $sanksi->user->nik }}</span>
                    </h2>
                    <p class="text-xs text-gray-500 mt-0.5">
                        Fitur <strong class="text-gray-800">{{ $sanksi->fitur->label() }}</strong> &bull; Tingkat {{ $sanksi->tingkat }}
                        &bull; Mulai {{ $sanksi->mulai_pada->format('d M Y, H:i') }}
                    </p>
                </div>
                <span class="px-3 py-1 rounded-full text-xs font-bold border {{ $status->badgeClasses() }}">{{ $status->label() }}</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
                <div>
                    <span class="text-gray-500 block">Masa berlaku</span>
                    <span class="text-gray-900 font-medium">{{ $sanksi->dicabut_pada ? 'Dicabut '.$sanksi->dicabut_pada->format('d M Y, H:i') : $sanksi->keteranganMasaBerlaku() }}</span>
                </div>
                <div class="md:col-span-2">
                    <span class="text-gray-500 block">Pemicu</span>
                    <span class="text-gray-900 font-medium">{{ $riwayat?->jenis_konten->label() ?? 'Konten' }} dihapus: {{ $riwayat?->alasan?->label() ?? '-' }}</span>
                    @if ($riwayat)
                        <p class="text-gray-600 mt-1 whitespace-pre-line break-words line-clamp-3">{{ $riwayat->isi_konten }}</p>
                    @endif
                </div>
                @if ($sanksi->catatan_admin)
                    <div class="md:col-span-3 bg-gray-50 border border-gray-200 rounded-xl p-3">
                        <span class="text-gray-500">Catatan terakhir{{ $sanksi->diubahOleh ? ' oleh '.$sanksi->diubahOleh->nama_lengkap : '' }}:</span>
                        <span class="text-gray-800">{{ $sanksi->catatan_admin }}</span>
                    </div>
                @endif
            </div>

            @if ($bisaKelola && $status !== \App\Enums\StatusSanksi::Dibatalkan)
                <div class="flex flex-wrap gap-2">
                    @if (! $sanksi->dicabut_pada)
                        <button type="button" @click="tindakan = 'ubah'" class="px-3 py-1.5 rounded-lg border border-gray-300 bg-white text-gray-700 hover:bg-gray-50 text-[11px] font-semibold cursor-pointer">Ubah Masa Berlaku</button>
                        @if ($status === \App\Enums\StatusSanksi::Berlaku)
                            <button type="button" @click="tindakan = 'diakhiri'" class="px-3 py-1.5 rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-800 hover:bg-emerald-100 text-[11px] font-semibold cursor-pointer">Buka Kembali Fitur</button>
                        @endif
                    @endif
                    <button type="button" @click="tindakan = 'dibatalkan'" class="px-3 py-1.5 rounded-lg border border-sky-200 bg-sky-50 text-sky-800 hover:bg-sky-100 text-[11px] font-semibold cursor-pointer">Batalkan (Kesalahan Moderasi)</button>
                </div>

                <form x-show="tindakan" x-cloak method="POST" action="{{ route('admin.sanksi.update', $sanksi) }}" class="p-4 rounded-2xl border border-[#E2E8E4] bg-[#F8FAF9] space-y-3">
                    @csrf
                    @method('patch')
                    <input type="hidden" name="form_sanksi" value="{{ $idForm }}">
                    <input type="hidden" name="tindakan" :value="tindakan">

                    <p class="text-xs text-gray-700" x-show="tindakan === 'diakhiri'">Fitur warga dibuka sekarang. Sanksi tetap dihitung sebagai pelanggaran untuk tingkat berikutnya.</p>
                    <p class="text-xs text-gray-700" x-show="tindakan === 'dibatalkan'">Sanksi dibatalkan karena keliru dan tidak dihitung sebagai pelanggaran.</p>

                    <div x-show="tindakan === 'ubah'" class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-end">
                        <div>
                            <label for="berakhir-{{ $idForm }}" class="block text-xs font-bold text-gray-700 mb-1">Berakhir Pada</label>
                            <input id="berakhir-{{ $idForm }}" type="datetime-local" name="berakhir_pada" :disabled="permanen"
                                   value="{{ $isFormAktif ? old('berakhir_pada') : $sanksi->berakhir_pada?->format('Y-m-d\TH:i') }}" class="{{ $kelasInput }} disabled:opacity-50">
                        </div>
                        <label class="inline-flex items-center gap-2 text-xs text-gray-700">
                            <input type="hidden" name="permanen" value="0">
                            <input type="checkbox" name="permanen" value="1" x-model="permanen" class="rounded border-gray-300 text-[#1F6B4F] focus:ring-[#1F6B4F]">
                            Jadikan permanen
                        </label>
                    </div>

                    <div>
                        <label for="catatan-{{ $idForm }}" class="block text-xs font-bold text-gray-700 mb-1">Catatan Alasan Perubahan (wajib, terlihat oleh warga)</label>
                        <textarea id="catatan-{{ $idForm }}" name="catatan_admin" rows="2" maxlength="1000" required class="{{ $kelasInput }}">{{ $isFormAktif ? old('catatan_admin') : '' }}</textarea>
                    </div>
                    @if ($isFormAktif)
                        <x-input-error :messages="array_merge($errors->get('tindakan'), $errors->get('berakhir_pada'), $errors->get('catatan_admin'))" />
                    @endif
                    <div class="flex justify-end gap-2">
                        <button type="button" @click="tindakan = null" class="px-3 py-1.5 text-xs border border-gray-300 rounded-lg text-gray-600 hover:bg-white cursor-pointer">Batal</button>
                        <button type="submit" class="px-3 py-1.5 text-xs bg-[#1F6B4F] hover:bg-[#174B39] text-white font-semibold rounded-lg cursor-pointer">Simpan Keputusan</button>
                    </div>
                </form>
            @endif
        </div>
    @empty
        <div class="bg-white rounded-3xl p-12 border border-[#E2E8E4] text-center shadow-xs text-sm text-gray-500">
            @if ($adaFilter)
                <div class="flex flex-col items-center gap-2">
                    <svg class="w-10 h-10 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21 21l-4.35-4.35M11 18a7 7 0 100-14 7 7 0 000 14z"/></svg>
                    <p class="text-sm font-bold text-gray-700">Data Tidak Ditemukan</p>
                    <p class="text-xs text-gray-500">Tidak ada sanksi yang sesuai dengan pencarian atau status. Coba ubah atau hapus filter.</p>
                </div>
            @else
                {{ $fiturAktif ? 'Tidak ada sanksi yang sedang berlaku untuk fitur '.$fiturAktif->label().'.' : 'Tidak ada sanksi yang sedang berlaku.' }}
            @endif
        </div>
    @endforelse

    @if ($sanksiList->hasPages())
        <div class="bg-white p-4 sm:p-5 rounded-3xl border border-[#E2E8E4] shadow-xs">{{ $sanksiList->links() }}</div>
    @endif
