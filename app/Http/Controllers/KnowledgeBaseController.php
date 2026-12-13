<?php

namespace App\Http\Controllers;

use App\Models\Gejala;
use App\Models\Obat;
use App\Models\Penyakit;
use Illuminate\Http\Request;

class KnowledgeBaseController extends Controller
{
    /**
     * Menampilkan halaman terpadu kelola basis pengetahuan (Gejala, Penyakit, Obat).
     */
    public function index()
    {
        $gejalas = Gejala::orderBy('kode')->get();
        $penyakits = Penyakit::with(['gejalas', 'obats'])->orderBy('kode')->get();
        $obats = Obat::orderBy('kode')->get();

        return view('admin.knowledge-base', compact('gejalas', 'penyakits', 'obats'));
    }

    /**
     * Menambahkan data gejala klinis baru.
     */
    public function storeGejala(Request $request)
    {
        $request->merge([
            'kode' => strtoupper(trim((string) $request->input('kode'))),
        ]);

        $validated = $request->validate([
            'kode' => 'required|string|max:20|unique:gejala,kode',
            'deskripsi' => 'required|string|max:1000',
        ]);

        Gejala::create($validated);

        return redirect()->route('admin.knowledge-base.index')
            ->with('success', 'Data gejala ' . $validated['kode'] . ' berhasil ditambahkan.');
    }

    /**
     * Menambahkan data penyakit baru beserta relasi gejala dan obat terkait.
     */
    public function storePenyakit(Request $request)
    {
        $request->merge([
            'kode' => strtoupper(trim((string) $request->input('kode'))),
        ]);

        $validated = $request->validate([
            'kode' => 'required|string|max:20|unique:penyakit,kode',
            'nama' => 'required|string|max:255',
            'deskripsi' => 'required|string|max:2000',
            'gejala_ids' => 'required|array|min:1',
            'gejala_ids.*' => 'exists:gejala,id',
            'obat_ids' => 'nullable|array',
            'obat_ids.*' => 'exists:obat,id',
        ]);

        $penyakit = Penyakit::create([
            'kode' => $validated['kode'],
            'nama' => $validated['nama'],
            'deskripsi' => $validated['deskripsi'],
        ]);

        $penyakit->gejalas()->sync($validated['gejala_ids']);
        $penyakit->obats()->sync($validated['obat_ids'] ?? []);

        return redirect()->route('admin.knowledge-base.index')
            ->with('success', 'Data penyakit ' . $penyakit->kode . ' (' . $penyakit->nama . ') berhasil ditambahkan.');
    }

    /**
     * Menambahkan data obat / rekomendasi penanganan baru.
     */
    public function storeObat(Request $request)
    {
        $request->merge([
            'kode' => strtoupper(trim((string) $request->input('kode'))),
        ]);

        $validated = $request->validate([
            'kode' => 'required|string|max:20|unique:obat,kode',
            'nama' => 'required|string|max:255',
            'deskripsi' => 'required|string|max:2000',
        ]);

        Obat::create($validated);

        return redirect()->route('admin.knowledge-base.index')
            ->with('success', 'Data obat ' . $validated['kode'] . ' (' . $validated['nama'] . ') berhasil ditambahkan.');
    }
}
