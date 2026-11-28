{{--
    Alur status laporan versi vertikal untuk ponsel dan tablet (desktop memakai versi mendatar).
    Membutuhkan:
    - $langkahAlur: list<string> label tiap tahap, berurutan.
    - $tahapSaatIni: int nomor tahap aktif (mulai dari 1).
    - $tahapAkhirNegatif: bool, true bila tahap aktif adalah keputusan akhir yang tidak ditindaklanjuti.
--}}
<ol class="lg:hidden mb-8" aria-label="Alur status laporan">
    @foreach ($langkahAlur as $indeks => $labelTahap)
        @php
            $nomorTahap = $indeks + 1;
            $sudahDilalui = $nomorTahap <= $tahapSaatIni;
            $tahapAktif = $nomorTahap === $tahapSaatIni;
            $negatif = $tahapAktif && $tahapAkhirNegatif;
            $tahapTerakhir = $loop->last;
        @endphp
        <li class="relative flex gap-3 {{ $tahapTerakhir ? '' : 'pb-5' }}" @if ($tahapAktif) aria-current="step" @endif>
            @unless ($tahapTerakhir)
                <span class="absolute left-4 top-8 -ml-px w-0.5 h-[calc(100%-2rem)] {{ $nomorTahap < $tahapSaatIni ? 'bg-[#1F6B4F]' : 'bg-gray-200' }}" aria-hidden="true"></span>
            @endunless
            <span class="relative z-10 w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold shrink-0 {{ $negatif ? 'bg-rose-600 text-white ring-4 ring-rose-100' : ($sudahDilalui ? 'bg-[#1F6B4F] text-white' : 'bg-gray-200 text-gray-500') }} {{ $tahapAktif && ! $negatif ? 'ring-4 ring-emerald-100' : '' }}">
                @if ($negatif)
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                @elseif ($sudahDilalui && ! $tahapAktif)
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                @else
                    {{ $nomorTahap }}
                @endif
            </span>
            <div class="pt-1.5 min-w-0">
                <p class="text-sm font-semibold {{ $negatif ? 'text-rose-600' : ($sudahDilalui ? 'text-[#1F6B4F]' : 'text-gray-400') }}">{{ $labelTahap }}</p>
                @if ($tahapAktif)
                    <p class="text-[11px] text-gray-500 mt-0.5">Tahap saat ini</p>
                @endif
            </div>
        </li>
    @endforeach
</ol>
