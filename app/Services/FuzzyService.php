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
        // 1. Fuzzifikasi semua gejala G01 - G13
        $fuzzified = [];
        for ($i = 1; $i <= 13; $i++) {
            $kode = sprintf('G%02d', $i);
            $crispVal = isset($inputSymptoms[$kode]) ? $this->mapQualitativeToCrisp($inputSymptoms[$kode]) : 0.0;
            $fuzzified[$kode] = $this->fuzzify($crispVal);
        }

        // Inisialisasi agregasi tingkat keparahan (Ringan, Sedang, Berat) untuk P01 - P06
        $aggregated = [];
        for ($i = 1; $i <= 6; $i++) {
            $pKode = sprintf('P%02d', $i);
            $aggregated[$pKode] = ['ringan' => 0.0, 'sedang' => 0.0, 'berat' => 0.0];
        }

        /**
         * Evaluasi 18 Rules Spesifik (R01 - R18) dari Tabel 3.11
         * Menggunakan operator MIN untuk antecedents AND, serta operator MAX untuk agregasi ke hasil penyakit
         */
        // P01: Hawar Daun Bakteri (Kresek) -> Gejala G01 & G02
        // R01: IF G01 Ringan AND G02 Ringan THEN P01 Ringan
        $aggregated['P01']['ringan'] = max($aggregated['P01']['ringan'], min($fuzzified['G01']['ringan'], $fuzzified['G02']['ringan']));
        // R02: IF G01 Sedang AND G02 Sedang THEN P01 Sedang
        $aggregated['P01']['sedang'] = max($aggregated['P01']['sedang'], min($fuzzified['G01']['sedang'], $fuzzified['G02']['sedang']));
        // R03: IF G01 Berat AND G02 Berat THEN P01 Berat
        $aggregated['P01']['berat'] = max($aggregated['P01']['berat'], min($fuzzified['G01']['berat'], $fuzzified['G02']['berat']));

        // P02: Blas -> Gejala G03 & G04
        // R04: IF G03 Ringan AND G04 Ringan THEN P02 Ringan
        $aggregated['P02']['ringan'] = max($aggregated['P02']['ringan'], min($fuzzified['G03']['ringan'], $fuzzified['G04']['ringan']));
        // R05: IF G03 Sedang AND G04 Sedang THEN P02 Sedang
        $aggregated['P02']['sedang'] = max($aggregated['P02']['sedang'], min($fuzzified['G03']['sedang'], $fuzzified['G04']['sedang']));
        // R06: IF G03 Berat AND G04 Berat THEN P02 Berat
        $aggregated['P02']['berat'] = max($aggregated['P02']['berat'], min($fuzzified['G03']['berat'], $fuzzified['G04']['berat']));

        // P03: Bercak Daun Coklat -> Gejala G05 & G06
        // R07: IF G05 Ringan AND G06 Ringan THEN P03 Ringan
        $aggregated['P03']['ringan'] = max($aggregated['P03']['ringan'], min($fuzzified['G05']['ringan'], $fuzzified['G06']['ringan']));
        // R08: IF G05 Sedang AND G06 Sedang THEN P03 Sedang
        $aggregated['P03']['sedang'] = max($aggregated['P03']['sedang'], min($fuzzified['G05']['sedang'], $fuzzified['G06']['sedang']));
        // R09: IF G05 Berat AND G06 Berat THEN P03 Berat
        $aggregated['P03']['berat'] = max($aggregated['P03']['berat'], min($fuzzified['G05']['berat'], $fuzzified['G06']['berat']));

        // P04: Tungro -> Gejala G07 & G06
        // R10: IF G07 Ringan AND G06 Ringan THEN P04 Ringan
        $aggregated['P04']['ringan'] = max($aggregated['P04']['ringan'], min($fuzzified['G07']['ringan'], $fuzzified['G06']['ringan']));
        // R11: IF G07 Sedang AND G06 Sedang THEN P04 Sedang
        $aggregated['P04']['sedang'] = max($aggregated['P04']['sedang'], min($fuzzified['G07']['sedang'], $fuzzified['G06']['sedang']));
        // R12: IF G07 Berat AND G06 Berat THEN P04 Berat
        $aggregated['P04']['berat'] = max($aggregated['P04']['berat'], min($fuzzified['G07']['berat'], $fuzzified['G06']['berat']));

        // P05: Hawar Pelepah Daun -> Gejala G08 & G09
        // R13: IF G08 Ringan AND G09 Ringan THEN P05 Ringan
        $aggregated['P05']['ringan'] = max($aggregated['P05']['ringan'], min($fuzzified['G08']['ringan'], $fuzzified['G09']['ringan']));
        // R14: IF G08 Sedang AND G09 Sedang THEN P05 Sedang
        $aggregated['P05']['sedang'] = max($aggregated['P05']['sedang'], min($fuzzified['G08']['sedang'], $fuzzified['G09']['sedang']));
        // R15: IF G08 Berat AND G09 Berat THEN P05 Berat
        $aggregated['P05']['berat'] = max($aggregated['P05']['berat'], min($fuzzified['G08']['berat'], $fuzzified['G09']['berat']));

        // P06: Fusarium -> Gejala G11 & G12 (atau G11 & G13)
        // R16: IF G11 Ringan AND G12 Ringan THEN P06 Ringan
        $aggregated['P06']['ringan'] = max($aggregated['P06']['ringan'], min($fuzzified['G11']['ringan'], $fuzzified['G12']['ringan']));
        // R17: IF G11 Sedang AND G12 Sedang THEN P06 Sedang
        $aggregated['P06']['sedang'] = max($aggregated['P06']['sedang'], min($fuzzified['G11']['sedang'], $fuzzified['G12']['sedang']));
        // R18: IF G11 Berat AND G12 Berat THEN P06 Berat
        $aggregated['P06']['berat'] = max($aggregated['P06']['berat'], min($fuzzified['G11']['berat'], $fuzzified['G12']['berat']));

        /**
         * Tambahan Single-Symptom / Fallback Rules:
         * Agar jika pengguna hanya mengisi salah satu gejala utama dari pasangan (misal G01 saja tanpa G02),
         * sistem pakar tetap mendeteksi kontribusi gejala tersebut terhadap penyakit terkait secara proporsional.
         */
        $diseaseSingleMap = [
            'P01' => ['G01', 'G02'],
            'P02' => ['G03', 'G04'],
            'P03' => ['G05', 'G06'],
            'P04' => ['G07', 'G10'],
            'P05' => ['G08', 'G09'],
            'P06' => ['G11', 'G12', 'G13'],
        ];

        foreach ($diseaseSingleMap as $pKode => $symptomKodes) {
            foreach ($symptomKodes as $sKode) {
                $aggregated[$pKode]['ringan'] = max($aggregated[$pKode]['ringan'], $fuzzified[$sKode]['ringan'] * 0.75);
                $aggregated[$pKode]['sedang'] = max($aggregated[$pKode]['sedang'], $fuzzified[$sKode]['sedang'] * 0.75);
                $aggregated[$pKode]['berat']  = max($aggregated[$pKode]['berat'], $fuzzified[$sKode]['berat'] * 0.75);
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
