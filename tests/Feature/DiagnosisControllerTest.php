<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Diagnosis;
use App\Models\RiwayatDiagnosis;
use Illuminate\Foundation\Testing\RefreshDatabase;

class DiagnosisControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test Landing Page
     */
    public function test_home_page_loads_successfully(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertSee('Lindungi Panen Padi Anda');
    }

    /**
     * Test Form Page
     */
    public function test_form_page_loads_with_symptoms(): void
    {
        $this->seed();
        $response = $this->get('/diagnosis/form');
        $response->assertStatus(200);
        $response->assertSee('Diagnosis Kesehatan Tanaman Padi');
        $response->assertSee('G01');
    }

    /**
     * Test Store Diagnosis as Guest
     */
    public function test_store_diagnosis_as_guest(): void
    {
        $this->seed();

        $response = $this->post('/diagnosis/proses', [
            'tipe_pengguna' => 'guest',
            'gejala' => [
                'G01' => 'Ringan',
                'G02' => 'Sedang',
                'G03' => 'Tidak ada gejala',
            ],
        ]);

        $diagnosis = Diagnosis::first();
        $this->assertNotNull($diagnosis);
        $this->assertEquals('P01', $diagnosis->penyakit->kode);

        $riwayat = RiwayatDiagnosis::first();
        $this->assertNotNull($riwayat);
        $this->assertEquals('Petani Tamu (Guest)', $riwayat->nama_petani);

        $response->assertRedirect(route('diagnosis.show', $diagnosis->id));
    }

    /**
     * Test Store Diagnosis as Named Farmer
     */
    public function test_store_diagnosis_as_named_farmer(): void
    {
        $this->seed();

        $response = $this->post('/diagnosis/proses', [
            'tipe_pengguna' => 'petani',
            'nama_petani'   => 'Pak Danang Tani Makmur',
            'gejala' => [
                'G03' => 'Berat',
                'G04' => 'Berat',
            ],
        ]);

        $diagnosis = Diagnosis::latest('id')->first();
        $this->assertNotNull($diagnosis);
        $this->assertEquals('P02', $diagnosis->penyakit->kode);

        $riwayat = RiwayatDiagnosis::latest('id')->first();
        $this->assertEquals('Pak Danang Tani Makmur', $riwayat->nama_petani);

        $response->assertRedirect(route('diagnosis.show', $diagnosis->id));
    }

    /**
     * Test Result and History pages
     */
    public function test_show_and_history_pages(): void
    {
        $this->seed();

        $this->post('/diagnosis/proses', [
            'tipe_pengguna' => 'guest',
            'gejala' => ['G05' => 'Sedang', 'G06' => 'Sedang'],
        ]);

        $diagnosis = Diagnosis::first();

        // Test Show Result
        $showResponse = $this->get(route('diagnosis.show', $diagnosis->id));
        $showResponse->assertStatus(200);
        $showResponse->assertSee('Hasil Analisis Pakar AI');
        $showResponse->assertSee('Breakdown Perhitungan Fuzzy Mamdani');

        // Test History Page
        $historyResponse = $this->get(route('diagnosis.history'));
        $historyResponse->assertStatus(200);
        $historyResponse->assertSee('Riwayat Diagnosis', false);
        $historyResponse->assertSee('Petani Tamu (Guest)');
    }
}
