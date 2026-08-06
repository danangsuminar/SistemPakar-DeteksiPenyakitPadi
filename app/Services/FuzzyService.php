<?php

namespace App\Services;

use App\Models\Penyakit;
use App\Models\Obat;

class FuzzyService
{
    /**
     * Titik sampel diskrit z untuk Defuzzifikasi Center of Gravity (COG)
     * Sesuai spesifikasi implementation.md: z = [35, 40, 45, 50, 55, 60, 70, 80]
     */
    protected array $samplePoints = [35, 40, 45, 50, 55, 60, 70, 80];

    /**
     * Map dari input kualitatif form ke nilai crisp (0 - 100)
     */
    public function mapQualitativeToCrisp(string|int $value): float
    {
        if (is_numeric($value)) {
            return (float) $value;
        }

        return match (strtolower(trim($value))) {
            'ringan' => 25.0,
            'sedang' => 50.0,
            'berat' => 85.0,
            default => 0.0, // 'tidak_ada' / 'tidak ada gejala' / 0
        };
    }

    /**
     * Tahap 1: Fuzzifikasi (Keanggotaan Ringan)
     * μ_ringan(x) = 0 jika x <= 0 atau x >= 45
     * μ_ringan(x) = x / 30 jika 0 < x < 30
     * μ_ringan(x) = (45 - x) / 15 jika 30 <= x < 45
     */
    public function muRingan(float $x): float
    {
        if ($x <= 0 || $x >= 45) {
            return 0.0;
        }
        if ($x < 30) {
            return $x / 30.0;
        }
        return (45.0 - $x) / 15.0;
    }

    /**
     * Tahap 1: Fuzzifikasi (Keanggotaan Sedang)
     * μ_sedang(x) = 0 jika x <= 30 atau x >= 60
     * μ_sedang(x) = (x - 30) / 15 jika 30 < x <= 45
     * μ_sedang(x) = (60 - x) / 15 jika 45 < x < 60
     */
    public function muSedang(float $x): float
    {
        if ($x <= 30 || $x >= 60) {
            return 0.0;
        }
        if ($x <= 45) {
            return ($x - 30.0) / 15.0;
        }
        return (60.0 - $x) / 15.0;
    }

    /**
     * Tahap 1: Fuzzifikasi (Keanggotaan Berat)
     * μ_berat(x) = 0 jika x <= 45
     * μ_berat(x) = (x - 45) / 15 jika 45 < x <= 60
     * μ_berat(x) = 1 jika x > 60
     */
    public function muBerat(float $x): float
    {
        if ($x <= 45) {
            return 0.0;
        }
        if ($x <= 60) {
            return ($x - 45.0) / 15.0;
        }
        return 1.0;
    }

    /**
     * Menghitung nilai keanggotaan lengkap untuk sebuah nilai crisp input x
     * @return array{ringan: float, sedang: float, berat: float}
     */
    public function fuzzify(float $x): array
    {
        return [
            'ringan' => $this->muRingan($x),
            'sedang' => $this->muSedang($x),
            'berat'  => $this->muBerat($x),
        ];
    }

    /**
     * Tahap 2 & 3: Evaluasi Rule Base (18 Rules R01-R18) & Agregasi per Penyakit
     * 
     * @param array<string, float|string> $inputSymptoms Array map misal ['G01' => 25, 'G02' => 50, ...]
     * @return array<string, array{ringan: float, sedang: float, berat: float}> Fire strength tiap penyakit
     */
    public function evaluateRulesAndAggregate(array $inputSymptoms): array
    {
        // 1. Ambil semua gejala dari database dan lakukan Fuzzifikasi
        $semuaGejala = \App\Models\Gejala::all();
        $fuzzified = [];
        foreach ($semuaGejala as $gejala) {
            $kode = $gejala->kode;
            $crispVal = isset($inputSymptoms[$kode]) ? $this->mapQualitativeToCrisp($inputSymptoms[$kode]) : 0.0;
            $fuzzified[$kode] = $this->fuzzify($crispVal);
        }

        $aggregated = [];
        
        // 2. Ambil semua penyakit beserta relasi gejalanya dari database (Dynamic Rule Base)
        $semuaPenyakit = \App\Models\Penyakit::with('gejalas')->get();

        foreach ($semuaPenyakit as $penyakit) {
            $pKode = $penyakit->kode;
            
            // Inisialisasi default 0.0
            $aggregated[$pKode] = ['ringan' => 0.0, 'sedang' => 0.0, 'berat' => 0.0];

            $gejalas = $penyakit->gejalas;
            
            // Evaluasi dengan operator MIN (AND Logic secara ketat)
            if ($gejalas->isNotEmpty()) {
                $minRingan = 1.0;
                $minSedang = 1.0;
                $minBerat = 1.0;

                foreach ($gejalas as $gejala) {
                    $gKode = $gejala->kode;
                    
                    if (isset($fuzzified[$gKode])) {
                        $minRingan = min($minRingan, $fuzzified[$gKode]['ringan']);
                        $minSedang = min($minSedang, $fuzzified[$gKode]['sedang']);
                        $minBerat = min($minBerat, $fuzzified[$gKode]['berat']);
                    } else {
                        // Jika gejala tidak valid/hilang, maka AND bernilai 0
                        $minRingan = 0.0;
                        $minSedang = 0.0;
                        $minBerat = 0.0;
                    }
                }

                // Jika nilai tidak berubah dari 1.0 (misal gejalas kosong/error), set ke 0.0
                $aggregated[$pKode]['ringan'] = $minRingan === 1.0 ? 0.0 : $minRingan;
                $aggregated[$pKode]['sedang'] = $minSedang === 1.0 ? 0.0 : $minSedang;
                $aggregated[$pKode]['berat']  = $minBerat === 1.0 ? 0.0 : $minBerat;
            }
        }

        return $aggregated;
    }

    /**
     * Tahap 4: Defuzzifikasi per penyakit menggunakan Center of Gravity (COG)
     * Titik sampel z = [35, 40, 45, 50, 55, 60, 70, 80]
     * Formula: z = sum(μ(zi) * zi) / sum(μ(zi))
     */
    public function defuzzifyDisease(array $alphaDegrees): float
    {
        $numerator = 0.0;
        $denominator = 0.0;

        foreach ($this->samplePoints as $zi) {
            // Evaluasi μ_out(zi) = max( min(α_ringan, μ_ringan(zi)), min(α_sedang, μ_sedang(zi)), min(α_berat, μ_berat(zi)) )
            $muRing = min($alphaDegrees['ringan'], $this->muRingan($zi));
            $muSed  = min($alphaDegrees['sedang'], $this->muSedang($zi));
            $muBer  = min($alphaDegrees['berat'], $this->muBerat($zi));

            $muZi = max($muRing, $muSed, $muBer);

            $numerator += ($muZi * $zi);
            $denominator += $muZi;
        }

        if ($denominator <= 0.0) {
            return 0.0;
        }

        return round($numerator / $denominator, 2);
    }

    /**
     * Menjalankan seluruh proses diagnosis Fuzzy Mamdani (dari input gejala sampai hasil rekomendasi)
     * 
     * @param array<string, float|string> $inputSymptoms
     * @return array{
     *     penyakit_id: int|null,
     *     kode_penyakit: string|null,
     *     nama_penyakit: string,
     *     nilai_crisp: float,
     *     detail_penyakit: array<string, array{ringan: float, sedang: float, berat: float, nilai_crisp: float, nama: string, deskripsi: string}>,
     *     rekomendasi_obat: \Illuminate\Database\Eloquent\Collection
     * }
     */
    public function diagnose(array $inputSymptoms): array
    {
        // 1. Evaluasi Rules dan Agregasi per Penyakit
        $aggregated = $this->evaluateRulesAndAggregate($inputSymptoms);

        // 2. Defuzzifikasi untuk masing-masing dari 6 penyakit
        $diseaseScores = [];
        $maxCrisp = -1.0;
        $winningKode = null;

        $allPenyakit = Penyakit::with('obats')->get()->keyBy('kode');

        foreach ($aggregated as $pKode => $alphaDegrees) {
            $crispScore = $this->defuzzifyDisease($alphaDegrees);
            $penyakitModel = $allPenyakit->get($pKode);

            // Jika semua alpha adalah 0, maka skor crisp dianggap 0.0 (sehat untuk penyakit tersebut)
            if ($alphaDegrees['ringan'] == 0 && $alphaDegrees['sedang'] == 0 && $alphaDegrees['berat'] == 0) {
                $crispScore = 0.0;
            }

            $diseaseScores[$pKode] = [
                'ringan' => round($alphaDegrees['ringan'], 4),
                'sedang' => round($alphaDegrees['sedang'], 4),
                'berat' => round($alphaDegrees['berat'], 4),
                'nilai_crisp' => $crispScore,
                'nama' => $penyakitModel ? $penyakitModel->nama : $pKode,
                'deskripsi' => $penyakitModel ? $penyakitModel->deskripsi : '',
                'model' => $penyakitModel,
            ];

            if ($crispScore > $maxCrisp && $crispScore > 0.0) {
                $maxCrisp = $crispScore;
                $winningKode = $pKode;
            }
        }

        // 3. Menentukan Diagnosis Utama dan Rekomendasi Obat
        if ($winningKode && isset($diseaseScores[$winningKode]) && $maxCrisp > 0.0) {
            $winnerModel = $diseaseScores[$winningKode]['model'];
            return [
                'penyakit_id' => $winnerModel->id,
                'kode_penyakit' => $winningKode,
                'nama_penyakit' => $winnerModel->nama,
                'nilai_crisp' => $maxCrisp,
                'detail_penyakit' => $diseaseScores,
                'rekomendasi_obat' => $winnerModel->obats,
            ];
        }

        // Jika tidak ada penyakit yang melebihi batas (semua gejala 0 / tidak terdeteksi)
        return [
            'penyakit_id' => null,
            'kode_penyakit' => null,
            'nama_penyakit' => 'Tanaman Sehat / Tidak Terdeteksi Penyakit',
            'nilai_crisp' => 0.0,
            'detail_penyakit' => $diseaseScores,
            'rekomendasi_obat' => collect([]),
        ];
    }
}
