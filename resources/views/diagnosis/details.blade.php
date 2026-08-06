@extends('layouts.app')

@section('title', 'Rincian Diagnosis AI - PadiCheck')

@section('content')
<div class="max-w-5xl mx-auto space-y-10 print:space-y-6">

    <!-- Top Navigation & Print Actions -->
    <div class="flex items-center justify-between gap-4 flex-wrap print:hidden">
        <a href="{{ route('diagnosis.show', $diagnosis->id) }}" class="inline-flex items-center gap-2 text-sm font-bold text-gray-600 hover:text-[#0e0f0c] transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            <span>Kembali ke Hasil Utama</span>
        </a>

        <div class="flex items-center gap-3">
            <button onclick="window.print()" class="inline-flex items-center gap-2 bg-white border border-gray-300 hover:bg-gray-50 text-[#0e0f0c] font-bold px-4 py-2.5 rounded-full text-xs sm:text-sm transition-all shadow-2xs">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                <span>Cetak / Simpan PDF</span>
            </button>
        </div>
    </div>

    <!-- Crisp Score Box -->
    <div class="bg-[#0e0f0c] text-white p-8 sm:p-10 rounded-[32px] relative overflow-hidden shadow-xl border border-white/10 flex flex-col md:flex-row md:items-center justify-between gap-8">
        <div class="absolute -top-24 -right-24 w-72 h-72 bg-[#9fe870]/20 rounded-full blur-3xl pointer-events-none"></div>
        
        <div class="relative z-10 space-y-3">
            <h1 class="font-display font-extrabold text-3xl sm:text-4xl">Rincian Diagnosis</h1>
            <p class="text-gray-300 text-sm sm:text-base leading-relaxed max-w-2xl">
                Menampilkan skor kepastian (Center of Gravity), perhitungan detail Fuzzy Mamdani, serta rekam input gejala Anda.
            </p>
        </div>

        <div class="relative z-10 bg-white/10 backdrop-blur-md border border-white/15 p-6 sm:p-8 rounded-[28px] flex flex-col items-center justify-center text-center shrink-0 min-w-[200px] sm:min-w-[240px]">
            <span class="text-xs uppercase tracking-widest text-gray-300 font-bold mb-2">Skor Kepastian (Crisp COG)</span>
            <div class="font-display font-extrabold text-5xl sm:text-6xl text-[#9fe870] tracking-tight">
                {{ number_format($diagnosis->nilai_crisp, 1) }}<span class="text-3xl sm:text-4xl">%</span>
            </div>
            <div class="w-full bg-white/20 h-2.5 rounded-full mt-4 overflow-hidden">
                <div class="bg-[#9fe870] h-full rounded-full transition-all duration-1000" style="width: {{ min(100, $diagnosis->nilai_crisp) }}%"></div>
            </div>
            <span class="text-[11px] text-gray-400 mt-2 font-medium">Metode Center of Gravity</span>
        </div>
    </div>

    <!-- Breakdown Fuzzy Mamdani (Keterbukaan AI) -->
    <div class="bg-white rounded-[28px] p-6 sm:p-8 shadow-sm border border-gray-200/60 space-y-6">
        <div class="flex items-center justify-between pb-4 border-b border-gray-100 flex-wrap gap-2">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-[#0e0f0c] text-[#9fe870] flex items-center justify-center font-bold text-lg">
                    📊
                </div>
                <div>
                    <h2 class="font-display font-bold text-xl text-[#0e0f0c]">Breakdown Perhitungan Fuzzy Mamdani</h2>
                    <p class="text-xs text-gray-500">Nilai keanggotaan (α) dan hasil defuzzifikasi Center of Gravity pada semua 6 kelas penyakit.</p>
                </div>
            </div>
            <span class="text-xs font-semibold bg-gray-100 text-gray-700 px-3 py-1 rounded-full">Transparansi Algoritma</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-gray-200 text-xs font-display font-bold uppercase tracking-wider text-gray-500 bg-gray-50/60">
                        <th class="py-3.5 px-4 rounded-l-xl">Kode</th>
                        <th class="py-3.5 px-4">Nama Penyakit</th>
                        <th class="py-3.5 px-4 text-center">α Ringan</th>
                        <th class="py-3.5 px-4 text-center">α Sedang</th>
                        <th class="py-3.5 px-4 text-center">α Berat</th>
                        <th class="py-3.5 px-4 text-right rounded-r-xl">Crisp COG (%)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-sm">
                    @if (isset($resultDetail['detail_penyakit']))
                        @foreach ($resultDetail['detail_penyakit'] as $pKode => $detail)
                            @php
                                $isWinner = ($diagnosis->penyakit && $diagnosis->penyakit->kode === $pKode);
                            @endphp
                            <tr class="transition-colors {{ $isWinner ? 'bg-[#9fe870]/15 font-bold' : 'hover:bg-gray-50/80' }}">
                                <td class="py-3.5 px-4 font-display font-bold text-[#0e0f0c]">
                                    {{ $pKode }}
                                    @if ($isWinner)
                                        <span class="inline-block ml-1 text-xs text-[#0e0f0c]" title="Diagnosis Terpilih">★</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-[#0e0f0c] font-medium">
                                    {{ $detail['nama'] }}
                                </td>
                                <td class="py-3.5 px-4 text-center text-gray-600 font-mono text-xs">
                                    {{ number_format($detail['ringan'], 2) }}
                                </td>
                                <td class="py-3.5 px-4 text-center text-gray-600 font-mono text-xs">
                                    {{ number_format($detail['sedang'], 2) }}
                                </td>
                                <td class="py-3.5 px-4 text-center text-gray-600 font-mono text-xs">
                                    {{ number_format($detail['berat'], 2) }}
                                </td>
                                <td class="py-3.5 px-4 text-right font-mono font-bold text-base {{ $isWinner ? 'text-[#0e0f0c]' : 'text-gray-700' }}">
                                    {{ number_format($detail['nilai_crisp'], 1) }}%
                                </td>
                            </tr>
                        @endforeach
                    @endif
                </tbody>
            </table>
        </div>
    </div>

    <!-- Gejala yang Diinput Pengguna -->
    <div class="bg-white rounded-[28px] p-6 sm:p-8 shadow-sm border border-gray-200/60 space-y-6 print:break-inside-avoid">
        <div class="flex items-center gap-3 pb-4 border-b border-gray-100">
            <div class="w-10 h-10 rounded-2xl bg-[#0e0f0c] text-[#9fe870] flex items-center justify-center font-bold text-lg">
                📝
            </div>
            <div>
                <h2 class="font-display font-bold text-xl text-[#0e0f0c]">Log Input Gejala</h2>
                <p class="text-xs text-gray-500">Rincian tingkat kemunculan 13 gejala yang Anda isi pada form konsultasi.</p>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3 text-xs">
            @php
                $gejalaModels = \App\Models\Gejala::all()->keyBy('kode');
            @endphp
            @if (is_array($diagnosis->data_gejala))
                @foreach ($diagnosis->data_gejala as $gKode => $val)
                    @php
                        $gDesc = isset($gejalaModels[$gKode]) ? $gejalaModels[$gKode]->deskripsi : $gKode;
                        $badgeClass = match($val) {
                            'Ringan' => 'bg-amber-100 text-amber-900 border-amber-300',
                            'Sedang' => 'bg-orange-100 text-orange-900 border-orange-300',
                            'Berat' => 'bg-red-100 text-red-900 border-red-300 font-bold',
                            default => 'bg-gray-100 text-gray-500 border-gray-200'
                        };
                    @endphp
                    <div class="p-3 rounded-xl border {{ $val !== 'Tidak ada gejala' ? 'bg-white border-gray-300 shadow-2xs' : 'bg-gray-50/50 border-gray-200 opacity-60' }} flex flex-col justify-between">
                        <div>
                            <span class="font-display font-bold text-gray-800">{{ $gKode }}</span>
                            <p class="text-[11px] text-gray-600 line-clamp-2 mt-0.5 leading-snug">{{ $gDesc }}</p>
                        </div>
                        <div class="mt-2.5 flex items-center justify-between">
                            <span class="text-[10px] uppercase font-bold tracking-wider text-gray-400">Intensitas:</span>
                            <span class="px-2 py-0.5 rounded-md border text-[10px] {{ $badgeClass }}">{{ $val }}</span>
                        </div>
                    </div>
                @endforeach
            @endif
        </div>
    </div>

</div>
@endsection
