@extends('layouts.app')

@section('title', 'Hasil Diagnosis AI - PadiCheck')

@section('content')
<div class="max-w-5xl mx-auto space-y-10 print:space-y-6">

    <!-- Top Navigation & Print Actions -->
    <div class="flex items-center justify-between gap-4 flex-wrap print:hidden">
        <a href="{{ route('diagnosis.form') }}" class="inline-flex items-center gap-2 text-sm font-bold text-gray-600 hover:text-[#0e0f0c] transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            <span>Kembali ke Form Diagnosis</span>
        </a>

        <div class="flex items-center gap-3">
            <button onclick="window.print()" class="inline-flex items-center gap-2 bg-white border border-gray-300 hover:bg-gray-50 text-[#0e0f0c] font-bold px-4 py-2.5 rounded-full text-xs sm:text-sm transition-all shadow-2xs">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                <span>Cetak / Simpan Laporan PDF</span>
            </button>
            <a href="{{ route('diagnosis.details', $diagnosis->id) }}" class="inline-flex items-center gap-2 bg-[#9fe870] hover:bg-[#8ddb5d] text-[#0e0f0c] font-bold px-5 py-2.5 rounded-full text-xs sm:text-sm transition-all shadow-md">
                <span>Rincian Diagnosis</span>
            </a>
            <a href="{{ route('diagnosis.history') }}" class="inline-flex items-center gap-2 bg-[#0e0f0c] hover:bg-black text-white font-bold px-5 py-2.5 rounded-full text-xs sm:text-sm transition-all shadow-md">
                <span>Lihat Semua Riwayat</span>
            </a>
        </div>
    </div>

    <!-- Hero Result Card -->
    <div class="bg-[#0e0f0c] rounded-[32px] p-8 sm:p-12 text-white relative overflow-hidden shadow-2xl border border-white/10">
        <!-- Glow accents -->
        <div class="absolute -top-32 -right-32 w-96 h-96 bg-[#9fe870]/25 rounded-full blur-3xl pointer-events-none"></div>
        
        <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-8">
            <div class="space-y-4 max-w-2xl">
                <div class="flex items-center gap-3 flex-wrap">
                    <span class="px-3.5 py-1 rounded-full bg-[#9fe870] text-[#0e0f0c] font-display font-extrabold text-xs uppercase tracking-wider">
                        Hasil Analisis Pakar AI
                    </span>
                    <span class="text-xs text-gray-400 font-medium">
                        📅 Tanggal: {{ \Carbon\Carbon::parse($diagnosis->tanggal)->translatedFormat('d F Y') }}
                    </span>
                    @if ($diagnosis->riwayat && $diagnosis->riwayat->nama_petani)
                        <span class="text-xs text-gray-300 font-bold bg-white/10 px-3 py-1 rounded-full">
                            👤 {{ $diagnosis->riwayat->nama_petani }}
                        </span>
                    @endif
                </div>

                <div>
                    <span class="text-xs text-gray-400 uppercase tracking-widest block font-bold">Diagnosis Utama Terdeteksi:</span>
                    <h1 class="font-display font-extrabold text-3xl sm:text-5xl text-white mt-1 leading-tight">
                        {{ $diagnosis->hasil }}
                    </h1>
                </div>

                @if ($diagnosis->penyakit)
                    <p class="text-gray-300 text-sm sm:text-base leading-relaxed">
                        {{ $diagnosis->penyakit->deskripsi }}
                    </p>
                @else
                    <p class="text-gray-300 text-sm sm:text-base leading-relaxed">
                        Berdasarkan gejala yang diinput, tidak ditemukan adanya indikasi serangan penyakit klinis yang signifikan atau kondisi tanaman masih dalam batas sehat normal.
                    </p>
                @endif
            </div>
        </div>
    </div>

    <!-- Rekomendasi Penanganan / Obat -->
    <div class="bg-white rounded-[28px] p-6 sm:p-8 shadow-sm border border-gray-200/60 space-y-6">
        <div class="flex items-center gap-3 pb-4 border-b border-gray-100">
            <div class="w-10 h-10 rounded-2xl bg-[#0e0f0c] text-[#9fe870] flex items-center justify-center font-bold text-lg">
                💊
            </div>
            <div>
                <h2 class="font-display font-bold text-xl text-[#0e0f0c]">Rekomendasi Penanganan & Pengendalian</h2>
                <p class="text-xs text-gray-500">Tindakan medis dan kultur teknis yang disarankan oleh pakar untuk penyakit ini.</p>
            </div>
        </div>

        @php
            $obats = $diagnosis->penyakit ? $diagnosis->penyakit->obats : collect([]);
        @endphp

        @if ($obats->count() > 0)
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach ($obats as $obat)
                    <div class="p-5 rounded-2xl bg-[#f5f7f3] border border-gray-200/80 flex items-start gap-4">
                        <span class="px-2.5 py-1 rounded-xl bg-[#0e0f0c] text-[#9fe870] text-xs font-display font-bold shrink-0 mt-0.5">
                            {{ $obat->kode }}
                        </span>
                        <div>
                            <h4 class="font-display font-bold text-base text-[#0e0f0c]">{{ $obat->nama }}</h4>
                            <p class="text-xs text-gray-600 mt-1.5 leading-relaxed">{{ $obat->deskripsi }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="p-6 rounded-2xl bg-gray-50 text-center text-gray-500 text-sm">
                Tidak ada rekomendasi obat khusus yang diperlukan. Pertahankan pola drainase dan pemupukan berimbang.
            </div>
        @endif
    </div>

</div>
@endsection
