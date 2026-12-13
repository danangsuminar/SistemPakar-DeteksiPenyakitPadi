@extends('layouts.app')

@section('title', 'Riwayat Diagnosis - PadiCheck AI')

@section('content')
<div class="max-w-6xl mx-auto space-y-10">

    <!-- Header Section -->
    <div class="bg-[#0e0f0c] text-white p-8 sm:p-10 rounded-[32px] relative overflow-hidden shadow-xl border border-white/10 flex flex-col md:flex-row md:items-center justify-between gap-6">
        <div class="absolute -top-24 -right-24 w-72 h-72 bg-[#9fe870]/20 rounded-full blur-3xl pointer-events-none"></div>
        
        <div class="relative z-10 space-y-2 max-w-2xl">
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#9fe870]/20 text-[#9fe870] text-xs font-bold uppercase tracking-wider">
                <span>📁 Rekam Jejak Konsultasi</span>
            </div>
            <h1 class="font-display font-extrabold text-3xl sm:text-4xl">Riwayat Diagnosis & Laporan</h1>
            <p class="text-gray-300 text-sm leading-relaxed">
                Daftar histori analisis penyakit tanaman padi yang telah dilakukan oleh petani terdaftar maupun petani tamu (guest).
            </p>
        </div>

        <a href="{{ route('diagnosis.form') }}" class="relative z-10 bg-[#9fe870] hover:bg-[#8ddb5d] text-[#0e0f0c] font-display font-bold px-6 py-3.5 rounded-full text-sm transition-all shadow-lg shadow-[#9fe870]/20 shrink-0 flex items-center justify-center gap-2">
            <span>+ Diagnosis Baru</span>
        </a>
    </div>

    <!-- Tabel Riwayat -->
    <div class="bg-white rounded-[28px] p-6 sm:p-8 shadow-sm border border-gray-200/60 space-y-6">
        <div class="flex items-center justify-between pb-4 border-b border-gray-100 flex-wrap gap-2">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-[#0e0f0c] text-[#9fe870] flex items-center justify-center font-bold text-lg">
                    📋
                </div>
                <div>
                    <h2 class="font-display font-bold text-xl text-[#0e0f0c]">Daftar Riwayat Diagnosis</h2>
                    <p class="text-xs text-gray-500">Menampilkan {{ $riwayats->count() }} dari total {{ $riwayats->total() }} catatan diagnosis terakhir.</p>
                </div>
            </div>

            @if ($riwayats->count() > 0 && auth()->user()?->canDeleteHistory())
                <form action="{{ route('diagnosis.destroyAll') }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus SEMUA riwayat diagnosis? Data yang dihapus tidak dapat dikembalikan.');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="inline-flex items-center gap-2 bg-red-50 hover:bg-red-100 text-red-600 font-bold px-4 py-2 rounded-full text-xs transition-all border border-red-200">
                        <span>🗑️ Hapus Semua</span>
                    </button>
                </form>
            @endif
        </div>

        @if ($riwayats->count() > 0)
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-gray-200 text-xs font-display font-bold uppercase tracking-wider text-gray-500 bg-gray-50/70">
                            <th class="py-4 px-5 rounded-l-xl">No</th>
                            <th class="py-4 px-5">Tanggal</th>
                            <th class="py-4 px-5">Nama Petani / Kelompok</th>
                            <th class="py-4 px-5">Hasil Diagnosis Terdeteksi</th>
                            <th class="py-4 px-5 text-right rounded-r-xl">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-sm">
                        @foreach ($riwayats as $index => $riwayat)
                            <tr class="hover:bg-gray-50/80 transition-colors">
                                <td class="py-4 px-5 font-mono text-xs text-gray-500">
                                    {{ $riwayats->firstItem() + $index }}
                                </td>
                                <td class="py-4 px-5 text-gray-600 font-medium whitespace-nowrap">
                                    {{ \Carbon\Carbon::parse($riwayat->tanggal)->translatedFormat('d M Y') }}
                                </td>
                                <td class="py-4 px-5 font-display font-bold text-[#0e0f0c]">
                                    <div class="flex items-center gap-2">
                                        <span class="w-6 h-6 rounded-full bg-[#f5f6f4] border border-gray-200 flex items-center justify-center text-xs shrink-0">👤</span>
                                        <span>{{ $riwayat->nama_petani ?? 'Petani Tamu (Guest)' }}</span>
                                    </div>
                                </td>
                                <td class="py-4 px-5">
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold font-display {{ str_contains($riwayat->hasil, 'Sehat') ? 'bg-emerald-100 text-emerald-800' : 'bg-[#0e0f0c] text-[#9fe870]' }}">
                                        <span>🌾</span>
                                        <span>{{ $riwayat->hasil }}</span>
                                    </span>
                                </td>
                                <td class="py-4 px-5 text-right whitespace-nowrap">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('diagnosis.show', $riwayat->id_diagnosis) }}" class="inline-flex items-center gap-1 text-xs font-bold text-[#0e0f0c] hover:text-[#9fe870] bg-gray-100 hover:bg-[#0e0f0c] px-4 py-2 rounded-full transition-all">
                                            <span>Lihat</span>
                                            <span>&rarr;</span>
                                        </a>
                                        @if (auth()->user()?->canDeleteHistory())
                                            <form action="{{ route('diagnosis.destroy', $riwayat->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus riwayat diagnosis ini?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" title="Hapus Riwayat" class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-red-50 hover:bg-red-500 text-red-500 hover:text-white transition-all">
                                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                    </svg>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="pt-4 border-t border-gray-100">
                {{ $riwayats->links() }}
            </div>
        @else
            <div class="p-12 text-center rounded-3xl bg-[#f5f6f4] border border-dashed border-gray-300 space-y-3">
                <div class="w-16 h-16 rounded-3xl bg-white border border-gray-200 flex items-center justify-center text-3xl mx-auto shadow-2xs">
                    🌾
                </div>
                <h3 class="font-display font-bold text-lg text-[#0e0f0c]">Belum Ada Riwayat Diagnosis</h3>
                <p class="text-gray-500 text-xs sm:text-sm max-w-sm mx-auto">
                    Anda belum pernah melakukan analisis penyakit padi. Mulai konsultasi pertama Anda sekarang.
                </p>
                <div class="pt-2">
                    <a href="{{ route('diagnosis.form') }}" class="inline-flex items-center gap-2 bg-[#0e0f0c] hover:bg-black text-[#9fe870] font-display font-bold px-6 py-3 rounded-full text-xs sm:text-sm transition-all shadow-md">
                        <span>Mulai Diagnosis Pertama</span>
                    </a>
                </div>
            </div>
        @endif
    </div>

</div>
@endsection
