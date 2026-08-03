<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Services\FuzzyService;
use Illuminate\Foundation\Testing\RefreshDatabase;

class FuzzyServiceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test mapping kualitatif ke nilai crisp
     */
    public function test_map_qualitative_to_crisp(): void
    {
        $service = new FuzzyService();
        $this->assertEquals(0.0, $service->mapQualitativeToCrisp('Tidak ada gejala'));
        $this->assertEquals(25.0, $service->mapQualitativeToCrisp('Ringan'));
        $this->assertEquals(50.0, $service->mapQualitativeToCrisp('Sedang'));
        $this->assertEquals(85.0, $service->mapQualitativeToCrisp('Berat'));
    }

    /**
     * Test perhitungan membership function
     */
    public function test_fuzzification_curves(): void
    {
        $service = new FuzzyService();

        // Pada x = 25 (Ringan): muRingan = 25/30 = 0.8333, muSedang = 0, muBerat = 0
        $f25 = $service->fuzzify(25);
        $this->assertEquals(round(25/30, 4), round($f25['ringan'], 4));
        $this->assertEquals(0.0, $f25['sedang']);
        $this->assertEquals(0.0, $f25['berat']);

        // Pada x = 45: muRingan = 0, muSedang = (45-30)/15 = 1.0, muBerat = 0
        $f45 = $service->fuzzify(45);
        $this->assertEquals(0.0, $f45['ringan']);
        $this->assertEquals(1.0, $f45['sedang']);
        $this->assertEquals(0.0, $f45['berat']);

        // Pada x = 85 (Berat): muRingan = 0, muSedang = 0, muBerat = 1.0
        $f85 = $service->fuzzify(85);
        $this->assertEquals(0.0, $f85['ringan']);
        $this->assertEquals(0.0, $f85['sedang']);
        $this->assertEquals(1.0, $f85['berat']);
    }

    /**
     * Test diagnosis P01 Hawar Daun Bakteri (Kresek) dengan gejala G01 dan G02 Ringan/Sedang
     */
    public function test_diagnosis_p01_kresek(): void
    {
        $this->seed();
        $service = new FuzzyService();
        $result = $service->diagnose([
            'G01' => 'Ringan',
            'G02' => 'Ringan'
        ]);

        $this->assertEquals('P01', $result['kode_penyakit']);
        $this->assertGreaterThan(0.0, $result['nilai_crisp']);
        $this->assertNotEmpty($result['rekomendasi_obat']);
    }
}
