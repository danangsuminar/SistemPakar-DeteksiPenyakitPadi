<?php

namespace App\Http\Controllers;

use App\Models\Gejala;
use App\Models\Diagnosis;
use App\Models\RiwayatDiagnosis;
use App\Models\User;
use App\Services\FuzzyService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class DiagnosisController extends Controller
{
    protected FuzzyService $fuzzyService;

    public function __construct(FuzzyService $fuzzyService)
    {
        $this->fuzzyService = $fuzzyService;
    }

    /**
     * Menampilkan Landing Page minimalis bernuansa Wise
     */
    public function index()
    {
        return view('home');
    }

    /**
     * Menampilkan Form Diagnosis Gejala
     */
    public function create(Request $request)
    {
        $gejalas = Gejala::orderBy('kode')->get();
        $draft = [];

        if ($request->boolean('restore')) {
            $draft = $request->session()->get('diagnosis_draft', []);
        } else {
            $request->session()->forget('diagnosis_draft');
        }

        return view('diagnosis.form', compact('gejalas', 'draft'));
    }

    /**
     * Memproses Input Gejala dengan Fuzzy Mamdani dan menyimpan diagnosis
     */
    public function store(Request $request)
    {
        $request->validate([
            'tipe_pengguna' => 'required|in:guest,petani',
            'nama_petani'   => 'nullable|string|max:255',
            'gejala'        => 'required|array',
        ]);

        $inputSymptoms = $request->input('gejala', []);
        
        // 1. Cek apakah ada gejala yang dimasukkan (tidak semuanya "Tidak ada gejala")
        $hasSymptoms = false;
        foreach ($inputSymptoms as $val) {
            if ($this->fuzzyService->mapQualitativeToCrisp($val) > 0) {
                $hasSymptoms = true;
                break;
            }
        }

        $result = $this->fuzzyService->diagnose($inputSymptoms);

        // 2. Jika user memasukkan gejala, namun tidak terdeteksi penyakit apapun
        if ($hasSymptoms && $result['penyakit_id'] === null) {
            $request->session()->put('diagnosis_draft', [
                'tipe_pengguna' => $request->input('tipe_pengguna', 'guest'),
                'nama_petani'   => $request->input('nama_petani', ''),
                'gejala'        => $inputSymptoms,
            ]);

            return redirect()->route('diagnosis.inconclusive');
        }

        $request->session()->forget('diagnosis_draft');

        // 3. Simpan tabel diagnosis
        $diagnosis = Diagnosis::create([
            'tanggal'     => now()->toDateString(),
            'hasil'       => $result['nama_penyakit'],
            'penyakit_id' => $result['penyakit_id'],
            'nilai_crisp' => $result['nilai_crisp'],
            'data_gejala' => $inputSymptoms,
        ]);

        // 2. Tentukan nama dan relasi petani untuk riwayat
        $namaPetani = 'Petani Tamu (Guest)';
        $userId = null;

        if ($request->tipe_pengguna === 'petani' && !empty(trim($request->nama_petani))) {
            $cleanName = trim($request->nama_petani);
            $namaPetani = $cleanName;
            $slugName = Str::slug($cleanName);

            if (!empty($slugName)) {
                $user = User::firstOrCreate([
                    'username' => $slugName,
                ], [
                    'role' => 'petani',
                    'nama' => $cleanName,
                    'name' => $cleanName,
                    'email' => $slugName . '-' . rand(100, 999) . '@petani.lokal',
                    'password' => null,
                ]);
                $userId = $user->id;
            }
        }

        // 3. Simpan tabel riwayat_diagnosis
        RiwayatDiagnosis::create([
            'tanggal'      => now()->toDateString(),
            'hasil'        => $result['nama_penyakit'] . ($result['nilai_crisp'] > 0 ? ' (' . $result['nilai_crisp'] . '%)' : ''),
            'id_petani'    => $userId,
            'nama_petani'  => $namaPetani,
            'id_diagnosis' => $diagnosis->id,
        ]);

        return redirect()->route('diagnosis.show', $diagnosis->id)
            ->with('success', 'Diagnosis berhasil dilakukan menggunakan algoritma Fuzzy Mamdani.');
    }

    /**
     * Menampilkan Halaman Hasil Belum Dapat Dipastikan (tanpa menyimpan ke database)
     */
    public function inconclusive(Request $request)
    {
        if (! $request->session()->has('diagnosis_draft')) {
            return redirect()->route('diagnosis.form');
        }

        return view('diagnosis.inconclusive');
    }

    /**
     * Menampilkan Halaman Hasil Diagnosis
     */
    public function show($id)
    {
        $diagnosis = Diagnosis::with(['penyakit.obats', 'riwayat.petani'])->findOrFail($id);

        return view('diagnosis.result', compact('diagnosis'));
    }

    /**
     * Menampilkan Halaman Rincian Diagnosis (Fuzzy Breakdown, Gejala, dll)
     */
    public function details($id)
    {
        $diagnosis = Diagnosis::with(['penyakit.obats', 'riwayat.petani'])->findOrFail($id);

        // Hitung ulang detail fuzzy untuk ditampilkan di tabel breakdown
        $resultDetail = $this->fuzzyService->diagnose($diagnosis->data_gejala ?? []);

        return view('diagnosis.details', compact('diagnosis', 'resultDetail'));
    }

    /**
     * Menampilkan Halaman Riwayat Diagnosis
     */
    public function history()
    {
        $riwayats = RiwayatDiagnosis::with(['petani', 'diagnosis.penyakit'])
            ->orderBy('tanggal', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(15);

        return view('diagnosis.history', compact('riwayats'));
    }

    /**
     * Menghapus Satu Riwayat Diagnosis
     */
    public function destroy($id)
    {
        $riwayat = RiwayatDiagnosis::findOrFail($id);
        
        // Hapus juga data diagnosis yang terkait jika ingin menghapus total
        if ($riwayat->diagnosis) {
            $riwayat->diagnosis->delete();
        }
        
        $riwayat->delete();

        return redirect()->route('diagnosis.history')
            ->with('success', 'Satu riwayat diagnosis berhasil dihapus.');
    }

    /**
     * Menghapus Semua Riwayat Diagnosis
     */
    public function destroyAll()
    {
        // Karena ada relasi ke tabel diagnosis, kita perlu menghapus diagnosis terkait
        // atau jika onDelete('cascade') sudah diatur di database, cukup hapus riwayat atau diagnosisnya.
        // Asumsi lebih aman mengambil semua riwayat dan hapus diagnosis terkait
        $riwayats = RiwayatDiagnosis::all();
        foreach ($riwayats as $riwayat) {
            if ($riwayat->diagnosis) {
                $riwayat->diagnosis->delete();
            }
            $riwayat->delete();
        }

        return redirect()->route('diagnosis.history')
            ->with('success', 'Semua riwayat diagnosis berhasil dihapus.');
    }
}
