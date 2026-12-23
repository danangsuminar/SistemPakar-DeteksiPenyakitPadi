@extends('layouts.app')

@section('title', 'Hasil Diagnosis Belum Dapat Dipastikan - PadiCheck AI')

@section('content')
<div class="max-w-3xl mx-auto py-4 sm:py-8">

    <div class="bg-[#0e0f0c] rounded-[32px] p-8 sm:p-12 text-white relative overflow-hidden shadow-2xl border border-white/10">
        <!-- Soft Amber Glow -->
        <div class="absolute -top-28 -right-28 w-80 h-80 bg-[#ffd11a]/20 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute -bottom-28 -left-28 w-72 h-72 bg-[#ffd11a]/10 rounded-full blur-3xl pointer-events-none"></div>

        <div class="relative z-10 space-y-6">
            <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-[#ffd11a] text-[#0e0f0c] font-display font-extrabold text-xs uppercase tracking-wider">
                <span>Hasil Belum Dapat Dipastikan</span>
            </div>

            <div class="space-y-3">
                <h1 class="font-display font-extrabold text-3xl sm:text-4xl text-white leading-tight">
                    Kombinasi Gejala Belum Merujuk pada Satu Penyakit
                </h1>
                <p class="text-gray-300 text-sm sm:text-base leading-relaxed">
                    Sistem belum dapat menyimpulkan penyakit secara pasti dari kombinasi gejala yang dipilih. Hal ini dapat terjadi karena gejala yang muncul belum lengkap atau belum sesuai dengan pola penyakit pada basis pengetahuan saat ini.
                </p>
                <p class="text-gray-400 text-xs sm:text-sm leading-relaxed">
                    Silakan periksa kembali kondisi tanaman padi Anda untuk melengkapi atau menyesuaikan gejala, atau konsultasikan langsung dengan penyuluh pertanian setempat. Catatan ini tidak disimpan ke riwayat diagnosis.
                </p>
            </div>

            <div class="pt-4 flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                <a href="{{ route('diagnosis.form', ['restore' => 1]) }}" class="inline-flex justify-center items-center gap-2.5 bg-[#ffd11a] hover:bg-[#f0c20d] text-[#0e0f0c] font-display font-extrabold px-7 py-3.5 rounded-full text-sm sm:text-base transition-all shadow-lg shadow-[#ffd11a]/20 hover:scale-[1.01]">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                    <span>Kembali Ubah Gejala</span>
                </a>
                <a href="{{ route('home') }}" class="inline-flex justify-center items-center gap-2 bg-white/10 hover:bg-white/15 text-white font-display font-semibold px-6 py-3.5 rounded-full text-sm sm:text-base transition-all border border-white/10">
                    <span>Kembali ke Beranda</span>
                </a>
            </div>
        </div>
    </div>

</div>
@endsection
