@extends('layouts.app')

@section('title', 'Form Diagnosis Penyakit Padi - PadiCheck AI')

@section('content')
@php
    $previousFarmers = \App\Models\User::where('role', 'petani')->orderBy('nama')->pluck('nama')->unique();
    $selectedTipe = old('tipe_pengguna', $draft['tipe_pengguna'] ?? 'guest');
    $selectedNama = old('nama_petani', $draft['nama_petani'] ?? '');
    $selectedGejala = old('gejala', $draft['gejala'] ?? []);
@endphp

<div class="max-w-4xl mx-auto space-y-10">

    <!-- Header Section -->
    <div class="bg-[#0e0f0c] text-white p-8 sm:p-10 rounded-[32px] relative overflow-hidden shadow-xl border border-white/10">
        <div class="absolute -top-24 -right-24 w-72 h-72 bg-[#9fe870]/20 rounded-full blur-3xl pointer-events-none"></div>
        
        <div class="relative z-10 space-y-3">
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#9fe870]/20 text-[#9fe870] text-xs font-bold uppercase tracking-wider">
                <span>🌾 Form Konsultasi Pakar</span>
            </div>
            <h1 class="font-display font-extrabold text-3xl sm:text-4xl">Diagnosis Kesehatan Tanaman Padi</h1>
            <p class="text-gray-300 text-sm sm:text-base leading-relaxed max-w-2xl">
                Lengkapi identitas Anda (atau pilih opsi Tamu) dan pilih tingkat keparahan gejala yang terlihat pada daun, pelepah, batang, atau malai padi di petakan sawah Anda.
            </p>
        </div>
    </div>

    <!-- Form Utama -->
    <form action="{{ route('diagnosis.store') }}" method="POST" class="space-y-8" id="diagnosisForm">
        @csrf

        <!-- Card 1: Identitas & Tipe Pengguna -->
        <div class="bg-white rounded-[28px] p-6 sm:p-8 shadow-sm border border-gray-200/60 space-y-6">
            <div class="flex items-center gap-3 pb-4 border-b border-gray-100">
                <div class="w-10 h-10 rounded-2xl bg-[#0e0f0c] text-[#9fe870] flex items-center justify-center font-bold text-lg">
                    👤
                </div>
                <div>
                    <h2 class="font-display font-bold text-xl text-[#0e0f0c]">Identitas Pengguna / Petani</h2>
                    <p class="text-xs text-gray-500">Anda tidak wajib registrasi penuh. Cukup pilih status kunjungan di bawah ini.</p>
                </div>
            </div>

            <!-- Radio Pilihan Tipe Pengguna -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <label class="cursor-pointer">
                    <input type="radio" name="tipe_pengguna" value="guest" class="peer hidden" {{ $selectedTipe !== 'petani' ? 'checked' : '' }} onchange="toggleFarmerInput(this.value)">
                    <div class="p-4 rounded-2xl border-2 border-gray-200 peer-checked:border-[#0e0f0c] peer-checked:bg-[#f5f7f3] transition-all flex items-center gap-3">
                        <div class="w-6 h-6 rounded-full border-2 border-gray-300 peer-checked:border-[#0e0f0c] peer-checked:bg-[#9fe870] flex items-center justify-center">
                            <span class="w-2 h-2 rounded-full bg-[#0e0f0c] opacity-0 peer-checked:opacity-100"></span>
                        </div>
                        <div>
                            <span class="font-display font-bold text-sm text-[#0e0f0c] block">Petani Tamu (Guest)</span>
                            <span class="text-xs text-gray-500">Tanpa memasukkan nama, langsung diagnosa</span>
                        </div>
                    </div>
                </label>

                <label class="cursor-pointer">
                    <input type="radio" name="tipe_pengguna" value="petani" class="peer hidden" {{ $selectedTipe === 'petani' ? 'checked' : '' }} onchange="toggleFarmerInput(this.value)">
                    <div class="p-4 rounded-2xl border-2 border-gray-200 peer-checked:border-[#0e0f0c] peer-checked:bg-[#f5f7f3] transition-all flex items-center gap-3">
                        <div class="w-6 h-6 rounded-full border-2 border-gray-300 peer-checked:border-[#0e0f0c] peer-checked:bg-[#9fe870] flex items-center justify-center">
                            <span class="w-2 h-2 rounded-full bg-[#0e0f0c] opacity-0 peer-checked:opacity-100"></span>
                        </div>
                        <div>
                            <span class="font-display font-bold text-sm text-[#0e0f0c] block">Masukkan / Pilih Nama</span>
                            <span class="text-xs text-gray-500">Simpan rekam jejak diagnosis atas nama Anda</span>
                        </div>
                    </div>
                </label>
            </div>

            <!-- Input Nama Petani (Tersembunyi jika Guest) -->
            <div id="farmerInputDiv" class="{{ $selectedTipe === 'petani' ? '' : 'hidden' }} pt-2 animate-fade-in">
                <label for="nama_petani" class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">
                    Nama Petani / Kelompok Tani
                </label>
                <div class="relative">
                    <input type="text" name="nama_petani" id="nama_petani" list="daftarPetani"
                           value="{{ $selectedNama }}"
                           placeholder="Contoh: Pak Budi (Kelompok Tani Tani Makmur)"
                           class="w-full bg-gray-50 border border-gray-300 rounded-2xl px-4 py-3.5 text-sm font-medium focus:ring-2 focus:ring-[#9fe870] focus:border-[#0e0f0c] outline-none transition-all text-[#0e0f0c]">
                    
                    <datalist id="daftarPetani">
                        @foreach ($previousFarmers as $nama)
                            <option value="{{ $nama }}"></option>
                        @endforeach
                    </datalist>
                </div>
                <p class="text-[11px] text-gray-400 mt-1.5">
                    *Ketik nama baru atau pilih dari daftar nama petani yang sudah pernah mendiagnosa sebelumnya.
                </p>
            </div>
        </div>

        <!-- Card 2: 13 Gejala Klinis -->
        <div class="bg-white rounded-[28px] p-6 sm:p-8 shadow-sm border border-gray-200/60 space-y-6">
            <div class="flex items-center justify-between pb-4 border-b border-gray-100 flex-wrap gap-2">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-[#0e0f0c] text-[#9fe870] flex items-center justify-center font-bold text-lg">
                        🔬
                    </div>
                    <div>
                        <h2 class="font-display font-bold text-xl text-[#0e0f0c]">Daftar 13 Gejala Klinis</h2>
                        <p class="text-xs text-gray-500">Tentukan intensitas kemunculan pada setiap gejala klinis berikut.</p>
                    </div>
                </div>

                <!-- Tombol Reset Ke Tidak Ada Gejala -->
                <button type="button" onclick="resetSymptoms()" class="text-xs font-semibold text-gray-500 hover:text-[#0e0f0c] bg-gray-100 hover:bg-gray-200 px-3 py-1.5 rounded-full transition-colors">
                    Reset Semua Gejala
                </button>
            </div>

            <div class="space-y-4 pt-2">
                @foreach ($gejalas as $gejala)
                    @php
                        $currentVal = $selectedGejala[$gejala->kode] ?? 'Tidak ada gejala';
                    @endphp
                    <div class="p-5 rounded-2xl bg-[#f5f6f4]/60 border border-gray-200/80 hover:border-gray-300 transition-all">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-3">
                            <div class="flex items-start gap-3">
                                <span class="px-2.5 py-1 rounded-xl bg-[#0e0f0c] text-[#9fe870] text-xs font-display font-bold shrink-0 mt-0.5">
                                    {{ $gejala->kode }}
                                </span>
                                <p class="text-sm sm:text-base font-medium text-[#0e0f0c] leading-snug">
                                    {{ $gejala->deskripsi }}
                                </p>
                            </div>
                        </div>

                        <!-- Segmented Radio Pills -->
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 sm:gap-3 mt-4">
                            <!-- Tidak Ada -->
                            <label class="cursor-pointer">
                                <input type="radio" name="gejala[{{ $gejala->kode }}]" value="Tidak ada gejala" class="peer hidden" {{ $currentVal === 'Tidak ada gejala' ? 'checked' : '' }}>
                                <div class="text-center py-2 px-3 rounded-xl border border-gray-300 bg-white peer-checked:bg-gray-800 peer-checked:border-gray-800 peer-checked:text-white transition-all text-xs font-semibold shadow-2xs hover:bg-gray-50 peer-checked:hover:bg-gray-800">
                                    Tidak Ada (0%)
                                </div>
                            </label>

                            <!-- Ringan -->
                            <label class="cursor-pointer">
                                <input type="radio" name="gejala[{{ $gejala->kode }}]" value="Ringan" class="peer hidden" {{ $currentVal === 'Ringan' ? 'checked' : '' }}>
                                <div class="text-center py-2 px-3 rounded-xl border border-gray-300 bg-white peer-checked:bg-amber-100 peer-checked:border-amber-500 peer-checked:text-amber-900 transition-all text-xs font-semibold shadow-2xs hover:bg-amber-50/50">
                                    Ringan (25%)
                                </div>
                            </label>

                            <!-- Sedang -->
                            <label class="cursor-pointer">
                                <input type="radio" name="gejala[{{ $gejala->kode }}]" value="Sedang" class="peer hidden" {{ $currentVal === 'Sedang' ? 'checked' : '' }}>
                                <div class="text-center py-2 px-3 rounded-xl border border-gray-300 bg-white peer-checked:bg-orange-100 peer-checked:border-orange-500 peer-checked:text-orange-900 transition-all text-xs font-semibold shadow-2xs hover:bg-orange-50/50">
                                    Sedang (50%)
                                </div>
                            </label>

                            <!-- Berat -->
                            <label class="cursor-pointer">
                                <input type="radio" name="gejala[{{ $gejala->kode }}]" value="Berat" class="peer hidden" {{ $currentVal === 'Berat' ? 'checked' : '' }}>
                                <div class="text-center py-2 px-3 rounded-xl border border-gray-300 bg-white peer-checked:bg-red-100 peer-checked:border-red-600 peer-checked:text-red-900 transition-all text-xs font-semibold shadow-2xs hover:bg-red-50/50">
                                    Berat (85%)
                                </div>
                            </label>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Submit CTA Card -->
        <div class="bg-[#0e0f0c] p-6 sm:p-8 rounded-[28px] text-white flex flex-col sm:flex-row items-center justify-between gap-6 shadow-xl border border-white/10">
            <div class="space-y-1 text-center sm:text-left">
                <h3 class="font-display font-bold text-xl text-white">Sudah Lengkap & Sesuai?</h3>
                <p class="text-gray-400 text-xs sm:text-sm">Sistem AI akan memproses 18 rule base inferensi Fuzzy Mamdani dan menghitung Center of Gravity.</p>
            </div>
            <button type="submit" class="w-full sm:w-auto bg-[#9fe870] hover:bg-[#8ddb5d] text-[#0e0f0c] font-display font-extrabold px-8 py-4 rounded-full text-base transition-all shadow-xl shadow-[#9fe870]/20 hover:scale-[1.02] shrink-0 flex items-center justify-center gap-3">
                <span>Kalkulasi Diagnosis Sekarang</span>
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
            </button>
        </div>

    </form>

</div>

<script>
function toggleFarmerInput(value) {
    const div = document.getElementById('farmerInputDiv');
    const input = document.getElementById('nama_petani');
    if (value === 'petani') {
        div.classList.remove('hidden');
        input.focus();
    } else {
        div.classList.add('hidden');
    }
}

function resetSymptoms() {
    const defaultRadios = document.querySelectorAll('input[type="radio"][value="Tidak ada gejala"]');
    defaultRadios.forEach(radio => {
        radio.checked = true;
    });
}
</script>
@endsection
