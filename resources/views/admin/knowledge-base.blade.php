@extends('layouts.app')

@section('title', 'Kelola Basis Pengetahuan - PadiCheck AI')

@section('content')
<div class="max-w-6xl mx-auto space-y-10">

    <!-- Header -->
    <div class="bg-[#0e0f0c] text-white p-8 sm:p-10 rounded-[32px] relative overflow-hidden shadow-xl border border-white/10 flex flex-col md:flex-row md:items-center justify-between gap-6">
        <div class="absolute -top-24 -right-24 w-72 h-72 bg-[#9fe870]/20 rounded-full blur-3xl pointer-events-none"></div>

        <div class="relative z-10 space-y-2 max-w-2xl">
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#9fe870]/20 text-[#9fe870] text-xs font-bold uppercase tracking-wider">
                <span>Panel {{ auth()->user()->isDeveloper() ? 'Developer' : 'Admin / Pakar' }}</span>
            </div>
            <h1 class="font-display font-extrabold text-3xl sm:text-4xl">Kelola Basis Pengetahuan</h1>
            <p class="text-gray-300 text-sm leading-relaxed">
                Tambahkan data gejala klinis, kelas penyakit beserta pemetaan gejala dan penanganannya, serta katalog obat untuk memperbarui mesin inferensi Fuzzy Mamdani secara dinamis.
            </p>
        </div>

        <div class="relative z-10 flex items-center gap-3 flex-wrap">
            <a href="#section-gejala" class="bg-white/10 hover:bg-white/15 text-white font-semibold px-4 py-2 rounded-full text-xs transition-colors">Gejala ({{ $gejalas->count() }})</a>
            <a href="#section-penyakit" class="bg-white/10 hover:bg-white/15 text-white font-semibold px-4 py-2 rounded-full text-xs transition-colors">Penyakit ({{ $penyakits->count() }})</a>
            <a href="#section-obat" class="bg-white/10 hover:bg-white/15 text-white font-semibold px-4 py-2 rounded-full text-xs transition-colors">Obat ({{ $obats->count() }})</a>
        </div>
    </div>

    <!-- Section 1: Gejala -->
    <section id="section-gejala" class="bg-white rounded-[28px] p-6 sm:p-8 shadow-sm border border-gray-200/60 space-y-6">
        <div class="flex items-center gap-3 pb-4 border-b border-gray-100">
            <div class="w-10 h-10 rounded-2xl bg-[#0e0f0c] text-[#9fe870] flex items-center justify-center font-bold text-lg">🔬</div>
            <div>
                <h2 class="font-display font-bold text-xl text-[#0e0f0c]">Data Gejala Klinis</h2>
                <p class="text-xs text-gray-500">Tambah indikator gejala baru yang akan langsung muncul di form konsultasi.</p>
            </div>
        </div>

        <form action="{{ route('admin.knowledge-base.gejala.store') }}" method="POST" class="grid grid-cols-1 md:grid-cols-4 gap-4 bg-[#f5f7f3] p-5 rounded-2xl border border-gray-200/80">
            @csrf
            <div>
                <label for="gejala_kode" class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">Kode Gejala</label>
                <input type="text" name="kode" id="gejala_kode" required placeholder="Contoh: G14" class="w-full bg-white border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm font-medium focus:ring-2 focus:ring-[#9fe870] focus:border-[#0e0f0c] outline-none">
            </div>
            <div class="md:col-span-2">
                <label for="gejala_deskripsi" class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">Deskripsi Gejala</label>
                <input type="text" name="deskripsi" id="gejala_deskripsi" required placeholder="Tuliskan ciri gejala klinis pada tanaman padi" class="w-full bg-white border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm font-medium focus:ring-2 focus:ring-[#9fe870] focus:border-[#0e0f0c] outline-none">
            </div>
            <div class="flex items-end">
                <button type="submit" class="w-full bg-[#0e0f0c] hover:bg-black text-[#9fe870] font-display font-bold px-5 py-2.5 rounded-full text-sm transition-all">
                    + Tambah Gejala
                </button>
            </div>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-gray-200 text-xs font-display font-bold uppercase tracking-wider text-gray-500 bg-gray-50/70">
                        <th class="py-3 px-4 rounded-l-xl w-24">Kode</th>
                        <th class="py-3 px-4 rounded-r-xl">Deskripsi Gejala</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-sm">
                    @foreach ($gejalas as $gejala)
                        <tr class="hover:bg-gray-50/80">
                            <td class="py-3 px-4 font-display font-bold text-[#0e0f0c]">{{ $gejala->kode }}</td>
                            <td class="py-3 px-4 text-gray-700">{{ $gejala->deskripsi }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <!-- Section 2: Obat / Penanganan -->
    <section id="section-obat" class="bg-white rounded-[28px] p-6 sm:p-8 shadow-sm border border-gray-200/60 space-y-6">
        <div class="flex items-center gap-3 pb-4 border-b border-gray-100">
            <div class="w-10 h-10 rounded-2xl bg-[#0e0f0c] text-[#9fe870] flex items-center justify-center font-bold text-lg">💊</div>
            <div>
                <h2 class="font-display font-bold text-xl text-[#0e0f0c]">Data Obat & Rekomendasi Penanganan</h2>
                <p class="text-xs text-gray-500">Tambah opsi obat kimia, agens hayati, atau tindakan kultur teknis.</p>
            </div>
        </div>

        <form action="{{ route('admin.knowledge-base.obat.store') }}" method="POST" class="space-y-4 bg-[#f5f7f3] p-5 rounded-2xl border border-gray-200/80">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label for="obat_kode" class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">Kode Obat</label>
                    <input type="text" name="kode" id="obat_kode" required placeholder="Contoh: O09" class="w-full bg-white border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm font-medium focus:ring-2 focus:ring-[#9fe870] focus:border-[#0e0f0c] outline-none">
                </div>
                <div class="md:col-span-2">
                    <label for="obat_nama" class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">Nama Obat / Penanganan</label>
                    <input type="text" name="nama" id="obat_nama" required placeholder="Contoh: Fungisida Azoksistrobin" class="w-full bg-white border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm font-medium focus:ring-2 focus:ring-[#9fe870] focus:border-[#0e0f0c] outline-none">
                </div>
            </div>
            <div>
                <label for="obat_deskripsi" class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">Deskripsi Penanganan</label>
                <textarea name="deskripsi" id="obat_deskripsi" rows="2" required placeholder="Tuliskan panduan penggunaan atau bahan aktif obat" class="w-full bg-white border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm font-medium focus:ring-2 focus:ring-[#9fe870] focus:border-[#0e0f0c] outline-none"></textarea>
            </div>
            <div class="flex justify-end">
                <button type="submit" class="bg-[#0e0f0c] hover:bg-black text-[#9fe870] font-display font-bold px-6 py-2.5 rounded-full text-sm transition-all">
                    + Tambah Obat
                </button>
            </div>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-gray-200 text-xs font-display font-bold uppercase tracking-wider text-gray-500 bg-gray-50/70">
                        <th class="py-3 px-4 rounded-l-xl w-24">Kode</th>
                        <th class="py-3 px-4 w-64">Nama Obat / Tindakan</th>
                        <th class="py-3 px-4 rounded-r-xl">Deskripsi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-sm">
                    @foreach ($obats as $obat)
                        <tr class="hover:bg-gray-50/80">
                            <td class="py-3 px-4 font-display font-bold text-[#0e0f0c]">{{ $obat->kode }}</td>
                            <td class="py-3 px-4 font-semibold text-[#0e0f0c]">{{ $obat->nama }}</td>
                            <td class="py-3 px-4 text-gray-600">{{ $obat->deskripsi }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <!-- Section 3: Penyakit + Relasi Gejala & Obat -->
    <section id="section-penyakit" class="bg-white rounded-[28px] p-6 sm:p-8 shadow-sm border border-gray-200/60 space-y-6">
        <div class="flex items-center gap-3 pb-4 border-b border-gray-100">
            <div class="w-10 h-10 rounded-2xl bg-[#0e0f0c] text-[#9fe870] flex items-center justify-center font-bold text-lg">🌾</div>
            <div>
                <h2 class="font-display font-bold text-xl text-[#0e0f0c]">Data Penyakit & Pemetaan Aturan</h2>
                <p class="text-xs text-gray-500">Tambahkan penyakit baru sekaligus hubungkan ke gejala prasyarat dan rekomendasi obatnya.</p>
            </div>
        </div>

        <form action="{{ route('admin.knowledge-base.penyakit.store') }}" method="POST" class="space-y-5 bg-[#f5f7f3] p-5 rounded-2xl border border-gray-200/80">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label for="penyakit_kode" class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">Kode Penyakit</label>
                    <input type="text" name="kode" id="penyakit_kode" required placeholder="Contoh: P07" class="w-full bg-white border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm font-medium focus:ring-2 focus:ring-[#9fe870] focus:border-[#0e0f0c] outline-none">
                </div>
                <div class="md:col-span-2">
                    <label for="penyakit_nama" class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">Nama Penyakit</label>
                    <input type="text" name="nama" id="penyakit_nama" required placeholder="Contoh: Busuk Batang (Stem Rot)" class="w-full bg-white border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm font-medium focus:ring-2 focus:ring-[#9fe870] focus:border-[#0e0f0c] outline-none">
                </div>
            </div>

            <div>
                <label for="penyakit_deskripsi" class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">Deskripsi Penyakit</label>
                <textarea name="deskripsi" id="penyakit_deskripsi" rows="2" required placeholder="Tuliskan penyebab patogen dan karakteristik utama penyakit" class="w-full bg-white border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm font-medium focus:ring-2 focus:ring-[#9fe870] focus:border-[#0e0f0c] outline-none"></textarea>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                <div class="bg-white p-4 rounded-xl border border-gray-200 space-y-2.5">
                    <span class="block text-xs font-bold uppercase tracking-wider text-gray-700">Pilih Gejala Prasyarat (Minimal 1)</span>
                    <div class="max-h-52 overflow-y-auto space-y-2 pr-1">
                        @foreach ($gejalas as $gejala)
                            <label class="flex items-start gap-2.5 text-xs text-gray-700 cursor-pointer hover:text-[#0e0f0c]">
                                <input type="checkbox" name="gejala_ids[]" value="{{ $gejala->id }}" class="mt-0.5 rounded border-gray-300 accent-[#0e0f0c]">
                                <span><strong class="font-display">{{ $gejala->kode }}</strong> — {{ $gejala->deskripsi }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="bg-white p-4 rounded-xl border border-gray-200 space-y-2.5">
                    <span class="block text-xs font-bold uppercase tracking-wider text-gray-700">Pilih Rekomendasi Obat (Opsional)</span>
                    <div class="max-h-52 overflow-y-auto space-y-2 pr-1">
                        @foreach ($obats as $obat)
                            <label class="flex items-start gap-2.5 text-xs text-gray-700 cursor-pointer hover:text-[#0e0f0c]">
                                <input type="checkbox" name="obat_ids[]" value="{{ $obat->id }}" class="mt-0.5 rounded border-gray-300 accent-[#0e0f0c]">
                                <span><strong class="font-display">{{ $obat->kode }}</strong> — {{ $obat->nama }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="bg-[#9fe870] hover:bg-[#8ddb5d] text-[#0e0f0c] font-display font-extrabold px-6 py-3 rounded-full text-sm transition-all shadow-md">
                    + Tambah Penyakit
                </button>
            </div>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-gray-200 text-xs font-display font-bold uppercase tracking-wider text-gray-500 bg-gray-50/70">
                        <th class="py-3 px-4 rounded-l-xl w-20">Kode</th>
                        <th class="py-3 px-4">Nama & Deskripsi</th>
                        <th class="py-3 px-4 w-44">Gejala Terkait</th>
                        <th class="py-3 px-4 rounded-r-xl w-44">Obat Terkait</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-sm">
                    @foreach ($penyakits as $penyakit)
                        <tr class="hover:bg-gray-50/80 align-top">
                            <td class="py-3.5 px-4 font-display font-bold text-[#0e0f0c]">{{ $penyakit->kode }}</td>
                            <td class="py-3.5 px-4">
                                <div class="font-display font-bold text-[#0e0f0c]">{{ $penyakit->nama }}</div>
                                <p class="text-xs text-gray-500 mt-1">{{ $penyakit->deskripsi }}</p>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="flex flex-wrap gap-1.5">
                                    @forelse ($penyakit->gejalas as $g)
                                        <span class="px-2 py-0.5 rounded-md bg-[#0e0f0c] text-[#9fe870] font-display font-bold text-[11px]">{{ $g->kode }}</span>
                                    @empty
                                        <span class="text-xs text-gray-400">-</span>
                                    @endforelse
                                </div>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="flex flex-wrap gap-1.5">
                                    @forelse ($penyakit->obats as $o)
                                        <span class="px-2 py-0.5 rounded-md bg-gray-100 border border-gray-200 text-[#0e0f0c] font-display font-bold text-[11px]">{{ $o->kode }}</span>
                                    @empty
                                        <span class="text-xs text-gray-400">-</span>
                                    @endforelse
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

</div>
@endsection
