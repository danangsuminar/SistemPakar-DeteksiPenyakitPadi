<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InconclusiveDiagnosisTest extends TestCase
{
    use RefreshDatabase;

    public function test_unmatched_symptoms_redirect_to_inconclusive_page_without_saving_to_database(): void
    {
        $this->seed();

        $response = $this->post('/diagnosis/proses', [
            'tipe_pengguna' => 'petani',
            'nama_petani' => 'Pak Slamet',
            'gejala' => [
                'G01' => 'Ringan',
                'G02' => 'Tidak ada gejala',
                'G03' => 'Tidak ada gejala',
            ],
        ]);

        $response->assertRedirect(route('diagnosis.inconclusive'));
        $this->assertDatabaseCount('diagnosis', 0);
        $this->assertDatabaseCount('riwayat_diagnosis', 0);

        $page = $this->get(route('diagnosis.inconclusive'));
        $page->assertStatus(200);
        $page->assertSee('Hasil Belum Dapat Dipastikan');
        $page->assertSee('Kembali Ubah Gejala');
    }

    public function test_restore_query_preserves_previous_farmer_identity_and_symptoms_on_form(): void
    {
        $this->seed();

        $this->post('/diagnosis/proses', [
            'tipe_pengguna' => 'petani',
            'nama_petani' => 'Pak Slamet',
            'gejala' => [
                'G01' => 'Ringan',
                'G02' => 'Tidak ada gejala',
            ],
        ])->assertRedirect(route('diagnosis.inconclusive'));

        $restoredForm = $this->get(route('diagnosis.form', ['restore' => 1]));
        $restoredForm->assertStatus(200);
        $restoredForm->assertSee('value="Pak Slamet"', false);
        $restoredForm->assertSee('name="gejala[G01]" value="Ringan" class="peer hidden" checked', false);
    }

    public function test_normal_form_visit_clears_draft_and_starts_fresh(): void
    {
        $this->seed();

        $this->post('/diagnosis/proses', [
            'tipe_pengguna' => 'petani',
            'nama_petani' => 'Pak Slamet',
            'gejala' => [
                'G01' => 'Ringan',
            ],
        ])->assertRedirect(route('diagnosis.inconclusive'));

        $freshForm = $this->get(route('diagnosis.form'));
        $freshForm->assertStatus(200);
        $freshForm->assertDontSee('value="Pak Slamet"', false);
        $freshForm->assertSee('name="gejala[G01]" value="Tidak ada gejala" class="peer hidden" checked', false);
    }

    public function test_direct_visit_to_inconclusive_without_draft_redirects_to_form(): void
    {
        $this->get(route('diagnosis.inconclusive'))
            ->assertRedirect(route('diagnosis.form'));
    }
}
