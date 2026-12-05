{{--
    Kerangka halaman error bertema SILAFA Banjarsari.
    Halaman 403, 404, 419, 429, 500, 503, serta cadangan 4xx dan 5xx mengisi: kode, judul, pesan, warna ('merah'|'kuning'|'hijau'), dan ikon (path SVG).
--}}
@php
    $gaya = match ($warna ?? 'hijau') {
        'merah' => ['ikon' => 'bg-rose-50 text-rose-600 ring-rose-100', 'kode' => 'text-rose-600'],
        'kuning' => ['ikon' => 'bg-amber-50 text-amber-600 ring-amber-100', 'kode' => 'text-amber-600'],
        default => ['ikon' => 'bg-[#EAF5EE] text-[#1F6B4F] ring-[#EAF5EE]', 'kode' => 'text-[#1F6B4F]'],
    };
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $kode }} - {{ $judul }} | {{ config('app.name', 'SILAFA Banjarsari') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/Logo_DesaBanjarsari.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F8FAF9] text-gray-800 antialiased font-sans">
    <div class="min-h-screen flex flex-col items-center justify-center px-4 py-12">
        <a href="{{ url('/') }}" class="flex items-center gap-3 mb-8">
            <img src="{{ asset('images/Logo_DesaBanjarsari.png') }}" alt="Logo Desa Banjarsari" class="w-10 h-10 object-contain">
            <span class="text-left leading-tight">
                <span class="block text-base font-bold text-gray-900">SILAFA Banjarsari</span>
                <span class="block text-xs text-gray-500">Pemerintah Desa Banjarsari</span>
            </span>
        </a>

        <div class="max-w-md w-full bg-white rounded-3xl border border-[#E2E8E4] shadow-sm overflow-hidden">
            <div class="h-1.5 bg-gradient-to-r from-[#1A5B42] via-[#1F6B4F] to-emerald-400"></div>
            <div class="p-8 text-center space-y-6">
                <div class="w-16 h-16 rounded-2xl ring-4 flex items-center justify-center mx-auto {{ $gaya['ikon'] }}">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $ikon }}"/>
                    </svg>
                </div>

                <div>
                    <span class="text-sm font-semibold tracking-wider uppercase {{ $gaya['kode'] }}">Kesalahan {{ $kode }}</span>
                    <h1 class="mt-2 text-2xl font-bold text-gray-900 tracking-tight sm:text-3xl">{{ $judul }}</h1>
                    <p class="mt-3 text-sm text-gray-600 leading-relaxed">{{ $pesan }}</p>
                </div>

                <div class="pt-2 flex flex-col sm:flex-row gap-3 justify-center">
                    <button type="button" onclick="history.length > 1 ? history.back() : (window.location.href = '{{ url('/') }}')"
                            class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 text-sm font-semibold text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-xl transition-colors cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                        Halaman Sebelumnya
                    </button>
                    @auth
                        <a href="{{ route('dashboard') }}" class="inline-flex items-center justify-center px-4 py-2.5 text-sm font-semibold text-white bg-[#1F6B4F] hover:bg-[#174B39] rounded-xl transition-colors">
                            Ke Dashboard Saya
                        </a>
                    @else
                        <a href="{{ url('/') }}" class="inline-flex items-center justify-center px-4 py-2.5 text-sm font-semibold text-white bg-[#1F6B4F] hover:bg-[#174B39] rounded-xl transition-colors">
                            Kembali ke Beranda
                        </a>
                    @endauth
                </div>
            </div>
        </div>

        <p class="mt-8 text-xs text-gray-400 text-center">
            &copy; {{ date('Y') }} Pemerintah Desa Banjarsari. Butuh bantuan? WhatsApp Balai Desa
            <a href="https://wa.me/6289662893128" target="_blank" rel="noopener noreferrer" class="font-semibold text-[#1F6B4F] hover:underline">0896-6289-3128</a>
        </p>
    </div>
</body>
</html>
