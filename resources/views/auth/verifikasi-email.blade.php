<x-auth-shell :title="$untukMasuk ? 'Kode Masuk' : 'Verifikasi Email'">
    <div class="bg-white rounded-3xl border border-gray-200/80 shadow-xl overflow-hidden">
        {{-- Strip aksen tema --}}
        <div class="h-1.5 bg-gradient-to-r from-[#1A5B42] via-[#1F6B4F] to-emerald-400"></div>

        <div class="p-7 sm:p-9"
             x-data="{
                kode: @js(old('kode', '')),
                sisaDetik: {{ (int) $sisaJedaDetik }},
                init() { setInterval(() => { if (this.sisaDetik > 0) { this.sisaDetik--; } }, 1000); },
             }">
            <div class="text-center">
                <div class="mx-auto w-16 h-16 rounded-2xl bg-gradient-to-br from-[#1F6B4F] to-[#174B39] shadow-lg shadow-[#1F6B4F]/25 ring-4 ring-[#EAF5EE] flex items-center justify-center">
                    <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                </div>
                <h1 class="mt-5 font-display font-extrabold text-2xl text-gray-900 tracking-tight">{{ $untukMasuk ? 'Masukkan Kode Masuk' : 'Verifikasi Email Anda' }}</h1>
                <p class="mt-2 text-sm text-gray-500 leading-relaxed">
                    Kami telah mengirimkan kode {{ \App\Services\VerifikasiEmailService::PANJANG_KODE }} angka ke
                    <strong class="text-gray-800 break-all">{{ $emailSamaran }}</strong>.
                    {{ $untukMasuk ? 'Masukkan kode tersebut untuk menyelesaikan proses masuk akun aparatur desa.' : 'Masukkan kode tersebut untuk mengaktifkan akun Anda.' }}
                </p>
            </div>

            @if (session('kode_terkirim'))
                <div role="status" class="mt-5 flex items-start gap-2.5 p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-xs text-emerald-800">
                    <svg class="w-4 h-4 shrink-0 mt-px" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    <span>Kode baru telah dikirim. Kode sebelumnya tidak berlaku lagi.</span>
                </div>
            @endif

            <form method="POST" action="{{ route('verifikasi-email.verifikasi') }}" class="mt-7 space-y-5">
                @csrf
                <div class="space-y-1.5">
                    <label for="kode" class="text-xs font-bold text-gray-800">Kode Verifikasi</label>
                    <input id="kode" name="kode" type="text" inputmode="numeric" autocomplete="one-time-code"
                           maxlength="{{ \App\Services\VerifikasiEmailService::PANJANG_KODE }}" pattern="[0-9]*" required autofocus
                           x-model="kode" x-on:input="kode = kode.replace(/\D/g, '')"
                           placeholder="••••••"
                           class="block w-full py-3.5 px-4 text-center font-mono text-2xl font-bold tracking-[0.5em] rounded-xl border {{ $errors->has('kode') ? 'border-rose-400 focus:ring-rose-200' : 'border-[#E2E8E4] focus:border-[#1F6B4F] focus:ring-[#1F6B4F]/20' }} text-gray-900 placeholder-gray-300 bg-gray-50/40 focus:outline-none focus:ring-2 transition-all">
                    @error('kode')
                        <p role="alert" class="text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                    <p class="text-[11px] text-gray-400">Kode berlaku {{ $menitBerlaku }} menit. Periksa juga folder Spam atau Promosi.</p>
                </div>

                <button type="submit" :disabled="kode.length !== {{ \App\Services\VerifikasiEmailService::PANJANG_KODE }}"
                        class="w-full py-3 px-4 bg-[#1F6B4F] hover:bg-[#174B39] disabled:opacity-50 disabled:cursor-not-allowed text-white text-sm font-bold rounded-xl shadow-xs transition-all duration-200 cursor-pointer">
                    Verifikasi &amp; Masuk
                </button>
            </form>

            <form method="POST" action="{{ route('verifikasi-email.kirim-ulang') }}" class="mt-5 text-center text-xs text-gray-500">
                @csrf
                Belum menerima kode?
                <button type="submit" :disabled="sisaDetik > 0"
                        class="font-bold text-[#1F6B4F] hover:underline cursor-pointer disabled:text-gray-400 disabled:no-underline disabled:cursor-not-allowed">
                    <span x-show="sisaDetik === 0">Kirim ulang kode</span>
                    <span x-show="sisaDetik > 0" x-cloak>Kirim ulang dalam <span x-text="sisaDetik"></span> detik</span>
                </button>
            </form>

            <p class="mt-6 pt-5 border-t border-gray-100 text-center text-[11px] text-gray-400">
                @if ($untukMasuk)
                    Kode dikirim ke email akun aparatur. Tidak menerima kode? Hubungi pengelola sistem SILAFA.
                @else
                    Salah memasukkan email saat mendaftar? Hubungi Admin Desa melalui
                    <a href="https://wa.me/6289662893128" target="_blank" rel="noopener noreferrer" class="font-semibold text-[#1F6B4F] hover:underline">WhatsApp 0896-6289-3128</a>.
                @endif
                <a href="{{ route('login') }}" class="block mt-2 font-semibold text-gray-500 hover:text-gray-800">Kembali ke halaman masuk</a>
            </p>
        </div>
    </div>
</x-auth-shell>
