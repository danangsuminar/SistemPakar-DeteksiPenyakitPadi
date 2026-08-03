@extends('layouts.app')

@section('title', 'Beranda - Sistem Pakar Deteksi Penyakit Padi')

@section('content')
<div class="space-y-16">

    <!-- Hero Section -->
    <div class="bg-[#0e0f0c] rounded-[32px] p-8 sm:p-14 text-white relative overflow-hidden shadow-2xl border border-white/10">
        <!-- Background Glow -->
        <div class="absolute -top-32 -right-32 w-96 h-96 bg-[#9fe870]/20 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute -bottom-32 -left-32 w-96 h-96 bg-[#9fe870]/10 rounded-full blur-3xl pointer-events-none"></div>

        <div class="relative z-10 max-w-3xl space-y-6">
            <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/10 border border-white/15 backdrop-blur-md text-[#9fe870] text-xs font-semibold tracking-wide uppercase">
                <span class="w-2 h-2 rounded-full bg-[#9fe870] animate-pulse"></span>
                <span>Sistem Pakar Logika Fuzzy Mamdani</span>
            </div>

            <h1 class="font-display font-extrabold text-4xl sm:text-6xl tracking-tight leading-[1.1] text-white">
                Deteksi Dini Penyakit Padi dengan <span class="text-[#9fe870]">Presisi AI</span>
            </h1>

            <p class="text-gray-300 text-base sm:text-lg leading-relaxed max-w-2xl font-normal">
                Cukup masukkan gejala klinis yang terlihat pada lahan sawah Anda.
            </p>

            <div class="pt-4 flex flex-col sm:flex-row items-stretch sm:items-center gap-4">
                <a href="{{ route('diagnosis.form') }}" class="inline-flex justify-center items-center gap-3 bg-[#9fe870] hover:bg-[#8ddb5d] text-[#0e0f0c] font-display font-bold px-8 py-4 rounded-full text-base transition-all shadow-xl shadow-[#9fe870]/20 hover:scale-[1.02]">
                    <span>Mulai Diagnosis Lahan</span>
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                </a>
                <a href="{{ route('diagnosis.history') }}" class="inline-flex justify-center items-center gap-2 bg-white/10 hover:bg-white/15 text-white font-medium px-6 py-4 rounded-full text-base transition-all backdrop-blur-sm border border-white/10">
                    <span>Lihat Riwayat & Laporan</span>
                </a>
            </div>

            <!-- Stats/Mini Badges -->
            <div class="pt-8 grid grid-cols-3 gap-4 border-t border-white/10 max-w-xl">
                <div>
                    <span class="font-display font-extrabold text-2xl sm:text-3xl text-[#9fe870] block">6</span>
                    <span class="text-xs text-gray-400">Kelas Penyakit Utama</span>
                </div>
                <div>
                    <span class="font-display font-extrabold text-2xl sm:text-3xl text-[#9fe870] block">13</span>
                    <span class="text-xs text-gray-400">Indikator Gejala Klinis</span>
                </div>
                <div>
                    <span class="font-display font-extrabold text-2xl sm:text-3xl text-[#9fe870] block">18</span>
                    <span class="text-xs text-gray-400">Rule Base Mamdani</span>
                </div>
            </div>
        </div>
    </div>

    <!-- How it Works / Keunggulan -->
    <div class="space-y-8">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
            <div>
                <span class="text-[#0e0f0c] font-display font-bold text-xs uppercase tracking-widest bg-[#9fe870] px-3 py-1 rounded-full">Cara Kerja</span>
                <h2 class="font-display font-extrabold text-3xl sm:text-4xl text-[#0e0f0c] mt-2">Logika Fuzzy Mamdani</h2>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <!-- Card 1 -->
            <div class="bg-white rounded-[24px] p-8 shadow-sm hover:shadow-md transition-shadow border border-gray-200/60 flex flex-col justify-between">
                <div>
                    <div class="w-12 h-12 rounded-2xl bg-[#0e0f0c] text-[#9fe870] flex items-center justify-center font-display font-bold text-xl mb-6">
                        01
                    </div>
                    <h3 class="font-display font-bold text-xl text-[#0e0f0c] mb-3">Fuzzifikasi Gejala</h3>
                    <p class="text-gray-600 text-sm leading-relaxed">
                        Pengguna memilih tingkat gejala klinis (Tidak Ada, Ringan, Sedang, Berat). Input dikonversi menjadi derajat keanggotaan fuzzy.
                    </p>
                </div>
                <div class="mt-6 pt-4 border-t border-gray-100 flex items-center gap-2 text-xs font-semibold text-gray-400">
                    <span>Kurva Trapesium & Segitiga</span>
                </div>
            </div>

            <!-- Card 2 -->
            <div class="bg-white rounded-[24px] p-8 shadow-sm hover:shadow-md transition-shadow border border-gray-200/60 flex flex-col justify-between">
                <div>
                    <div class="w-12 h-12 rounded-2xl bg-[#0e0f0c] text-[#9fe870] flex items-center justify-center font-display font-bold text-xl mb-6">
                        02
                    </div>
                    <h3 class="font-display font-bold text-xl text-[#0e0f0c] mb-3">18 Rule Base & Agregasi</h3>
                    <p class="text-gray-600 text-sm leading-relaxed">
                        Sistem mengevaluasi 18 aturan basis pengetahuan pakar pertanian dengan operator MIN dan menggabungkannya menggunakan operator MAX.
                    </p>
                </div>
                <div class="mt-6 pt-4 border-t border-gray-100 flex items-center gap-2 text-xs font-semibold text-gray-400">
                    <span>Basis Pengetahuan Pakar</span>
                </div>
            </div>

            <!-- Card 3 -->
            <div class="bg-white rounded-[24px] p-8 shadow-sm hover:shadow-md transition-shadow border border-gray-200/60 flex flex-col justify-between">
                <div>
                    <div class="w-12 h-12 rounded-2xl bg-[#0e0f0c] text-[#9fe870] flex items-center justify-center font-display font-bold text-xl mb-6">
                        03
                    </div>
                    <h3 class="font-display font-bold text-xl text-[#0e0f0c] mb-3">Defuzzifikasi COG</h3>
                    <p class="text-gray-600 text-sm leading-relaxed">
                        Kalkulasi Center of Gravity (COG) menghasilkan skor persentase kepastian untuk tiap penyakit serta menampilkan rekomendasi obat spesifik.
                    </p>
                </div>
                <div class="mt-6 pt-4 border-t border-gray-100 flex items-center gap-2 text-xs font-semibold text-gray-400">
                    <span>Akurasi & Tindakan Nyata</span>
                </div>
            </div>
        </div>
    </div>

    <!-- 6 Penyakit Target -->
    <div class="space-y-8">
        <div class="text-center max-w-2xl mx-auto space-y-3">
            <span class="text-[#0e0f0c] font-display font-bold text-xs uppercase tracking-widest bg-[#9fe870] px-3 py-1 rounded-full">Katalog Penyakit</span>
            <h2 class="font-display font-extrabold text-3xl sm:text-4xl text-[#0e0f0c]">6 Target Penyakit Terdeteksi</h2>
            <p class="text-gray-600 text-sm">
                Kenali karakteristik utama penyakit padi.
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 sm:grid-cols-3 gap-6">
            <!-- P01 -->
            <div class="bg-white p-6 rounded-[24px] border border-gray-200/60 hover:border-[#9fe870] transition-colors shadow-sm flex items-start gap-4">
                <div class="w-12 h-12 rounded-2xl bg-[#0e0f0c] text-white font-display font-bold flex items-center justify-center shrink-0">P01</div>
                <div>
                    <h4 class="font-display font-bold text-lg text-[#0e0f0c]">Hawar Daun Bakteri (Kresek)</h4>
                    <p class="text-xs text-gray-500 mt-1 leading-relaxed">Infeksi bakteri Xanthomonas oryzae yang menyebabkan daun mengering dari tepi ke ujung daun dengan cairan keputihan.</p>
                </div>
            </div>

            <!-- P02 -->
            <div class="bg-white p-6 rounded-[24px] border border-gray-200/60 hover:border-[#9fe870] transition-colors shadow-sm flex items-start gap-4">
                <div class="w-12 h-12 rounded-2xl bg-[#0e0f0c] text-white font-display font-bold flex items-center justify-center shrink-0">P02</div>
                <div>
                    <h4 class="font-display font-bold text-lg text-[#0e0f0c]">Blas (Rice Blast)</h4>
                    <p class="text-xs text-gray-500 mt-1 leading-relaxed">Jamur Pyricularia oryzae yang menyerang daun dengan bercak belah ketupat abu-abu dan membusukkan leher malai bulir.</p>
                </div>
            </div>

            <!-- P03 -->
            <div class="bg-white p-6 rounded-[24px] border border-gray-200/60 hover:border-[#9fe870] transition-colors shadow-sm flex items-start gap-4">
                <div class="w-12 h-12 rounded-2xl bg-[#0e0f0c] text-white font-display font-bold flex items-center justify-center shrink-0">P03</div>
                <div>
                    <h4 class="font-display font-bold text-lg text-[#0e0f0c]">Bercak Daun Coklat (Brown Spot)</h4>
                    <p class="text-xs text-gray-500 mt-1 leading-relaxed">Infeksi jamur Bipolaris oryzae pada kondisi hara tanah kurang yang memunculkan bercak coklat oval pada daun dan bulir.</p>
                </div>
            </div>

            <!-- P04 -->
            <div class="bg-white p-6 rounded-[24px] border border-gray-200/60 hover:border-[#9fe870] transition-colors shadow-sm flex items-start gap-4">
                <div class="w-12 h-12 rounded-2xl bg-[#0e0f0c] text-white font-display font-bold flex items-center justify-center shrink-0">P04</div>
                <div>
                    <h4 class="font-display font-bold text-lg text-[#0e0f0c]">Tungro</h4>
                    <p class="text-xs text-gray-500 mt-1 leading-relaxed">Penyakit virus kompleks oleh vektor wereng hijau yang membuat tanaman kerdil dan daun berubah kuning sampai jingga.</p>
                </div>
            </div>

            <!-- P05 -->
            <div class="bg-white p-6 rounded-[24px] border border-gray-200/60 hover:border-[#9fe870] transition-colors shadow-sm flex items-start gap-4">
                <div class="w-12 h-12 rounded-2xl bg-[#0e0f0c] text-white font-display font-bold flex items-center justify-center shrink-0">P05</div>
                <div>
                    <h4 class="font-display font-bold text-lg text-[#0e0f0c]">Hawar Pelepah Daun (Sheath Blight)</h4>
                    <p class="text-xs text-gray-500 mt-1 leading-relaxed">Jamur Rhizoctonia solani yang menimbulkan bercak elips putih keabu-abuan pada pelepah bagian dekat permukaan air.</p>
                </div>
            </div>

            <!-- P06 -->
            <div class="bg-white p-6 rounded-[24px] border border-gray-200/60 hover:border-[#9fe870] transition-colors shadow-sm flex items-start gap-4">
                <div class="w-12 h-12 rounded-2xl bg-[#0e0f0c] text-white font-display font-bold flex items-center justify-center shrink-0">P06</div>
                <div>
                    <h4 class="font-display font-bold text-lg text-[#0e0f0c]">Fusarium / Busuk Bakal Malai (Bakanae)</h4>
                    <p class="text-xs text-gray-500 mt-1 leading-relaxed">Jamur Fusarium moniliforme yang mengakibatkan busuk pangkal batang, akar coklat berbau busuk, dan bulir padi hampa.</p>
                </div>
            </div>
        </div>
    </div>

    <!-- CTA Section -->
    <div class="bg-[#9fe870] rounded-[32px] p-8 sm:p-12 text-[#0e0f0c] flex flex-col md:flex-row items-center justify-between gap-6 shadow-xl">
        <div class="space-y-2 text-center md:text-left">
            <h3 class="font-display font-extrabold text-2xl sm:text-4xl">Siap Mengecek Kesehatan Padi Anda?</h3>
            <p class="text-gray-800 text-sm sm:text-base font-medium">Masuk atau lanjutkan sebagai tamu untuk analisa instan tanpa perlu registrasi rumit.</p>
        </div>
        <a href="{{ route('diagnosis.form') }}" class="bg-[#0e0f0c] hover:bg-black text-white font-display font-bold px-8 py-4 rounded-full text-base transition-all shrink-0 shadow-lg hover:scale-105">
            Mulai Form Diagnosis &rarr;
        </a>
    </div>

</div>
@endsection
