<?php

namespace Tests\Feature;

use App\Models\Diagnosis;
use App\Models\Gejala;
use App\Models\Obat;
use App\Models\Penyakit;
use App\Models\RiwayatDiagnosis;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RbacAuthTest extends TestCase
{
    use RefreshDatabase;

    private function createSampleDiagnosis(): RiwayatDiagnosis
    {
        $diagnosis = Diagnosis::create([
            'tanggal' => now()->toDateString(),
            'hasil' => 'Tanaman Sehat / Tidak Terdeteksi Penyakit',
            'penyakit_id' => null,
            'nilai_crisp' => 0.0,
            'data_gejala' => ['G01' => 'Tidak ada gejala'],
        ]);

        return RiwayatDiagnosis::create([
            'tanggal' => now()->toDateString(),
            'hasil' => 'Tanaman Sehat / Tidak Terdeteksi Penyakit',
            'id_petani' => null,
            'nama_petani' => 'Petani Tamu (Guest)',
            'id_diagnosis' => $diagnosis->id,
        ]);
    }

    public function test_petani_can_use_public_features_without_login_and_home_has_no_catalog_or_stats(): void
    {
        $this->seed();
        $riwayat = $this->createSampleDiagnosis();

        $home = $this->get('/');
        $home->assertStatus(200);
        $home->assertDontSee('6 Target Penyakit Terdeteksi');
        $home->assertDontSee('Kelas Penyakit Utama');

        $form = $this->get('/diagnosis/form');
        $form->assertStatus(200);
        $form->assertSee('G01');
        $form->assertDontSee('Pakar Pertanian');
        $form->assertDontSee('Developer Sistem');

        $history = $this->get('/riwayat');
        $history->assertStatus(200);
        $history->assertDontSee('Hapus Semua');
        $history->assertDontSee('Hapus Riwayat');

        $this->get(route('diagnosis.show', $riwayat->id_diagnosis))->assertStatus(200);
        $this->get(route('diagnosis.details', $riwayat->id_diagnosis))->assertStatus(200);
    }

    public function test_guest_is_redirected_to_login_for_protected_routes(): void
    {
        $this->seed();
        $riwayat = $this->createSampleDiagnosis();

        $this->get('/admin/basis-pengetahuan')->assertRedirect(route('login'));
        $this->post('/admin/basis-pengetahuan/gejala', [
            'kode' => 'G99',
            'deskripsi' => 'Gejala uji',
        ])->assertRedirect(route('login'));
        $this->delete(route('diagnosis.destroy', $riwayat->id))->assertRedirect(route('login'));
        $this->delete(route('diagnosis.destroyAll'))->assertRedirect(route('login'));
    }

    public function test_petani_role_account_cannot_login(): void
    {
        User::create([
            'username' => 'pak-budi',
            'role' => 'petani',
            'nama' => 'Pak Budi',
            'name' => 'Pak Budi',
            'email' => 'pak-budi@petani.lokal',
            'password' => 'rahasia123',
        ]);

        $response = $this->post('/login', [
            'username' => 'pak-budi',
            'password' => 'rahasia123',
        ]);

        $response->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_admin_can_login_and_add_knowledge_base_but_cannot_delete_history(): void
    {
        $this->seed();
        $riwayat = $this->createSampleDiagnosis();

        $loginResponse = $this->post('/login', [
            'username' => 'admin',
            'password' => 'admin123',
        ]);
        $loginResponse->assertRedirect(route('admin.knowledge-base.index'));
        $this->assertAuthenticated();

        $this->get('/admin/basis-pengetahuan')->assertStatus(200);

        // Tambah gejala
        $this->post('/admin/basis-pengetahuan/gejala', [
            'kode' => 'g14',
            'deskripsi' => 'Bercak kehitaman pada batang bawah',
        ])->assertRedirect(route('admin.knowledge-base.index'));

        $gejalaBaru = Gejala::where('kode', 'G14')->first();
        $this->assertNotNull($gejalaBaru);

        // Tambah obat
        $this->post('/admin/basis-pengetahuan/obat', [
            'kode' => 'o09',
            'nama' => 'Fungisida Azoksistrobin',
            'deskripsi' => 'Aplikasi fungisida sistemik sesuai dosis anjuran.',
        ])->assertRedirect(route('admin.knowledge-base.index'));

        $obatBaru = Obat::where('kode', 'O09')->first();
        $this->assertNotNull($obatBaru);

        // Tambah penyakit + relasi pivot
        $this->post('/admin/basis-pengetahuan/penyakit', [
            'kode' => 'p07',
            'nama' => 'Busuk Batang',
            'deskripsi' => 'Infeksi jamur pada pangkal batang padi.',
            'gejala_ids' => [$gejalaBaru->id],
            'obat_ids' => [$obatBaru->id],
        ])->assertRedirect(route('admin.knowledge-base.index'));

        $penyakitBaru = Penyakit::with(['gejalas', 'obats'])->where('kode', 'P07')->first();
        $this->assertNotNull($penyakitBaru);
        $this->assertTrue($penyakitBaru->gejalas->contains($gejalaBaru));
        $this->assertTrue($penyakitBaru->obats->contains($obatBaru));

        // Admin tidak boleh hapus riwayat
        $this->get('/riwayat')->assertDontSee('Hapus Semua');
        $this->delete(route('diagnosis.destroy', $riwayat->id))->assertStatus(403);
        $this->delete(route('diagnosis.destroyAll'))->assertStatus(403);
        $this->assertDatabaseHas('riwayat_diagnosis', ['id' => $riwayat->id]);
    }

    public function test_developer_has_admin_access_and_can_delete_single_and_all_history(): void
    {
        $this->seed();
        $riwayat1 = $this->createSampleDiagnosis();
        $riwayat2 = $this->createSampleDiagnosis();

        $this->post('/login', [
            'username' => 'developer',
            'password' => 'developer123',
        ])->assertRedirect(route('admin.knowledge-base.index'));

        // Developer dapat menambah basis pengetahuan
        $this->post('/admin/basis-pengetahuan/gejala', [
            'kode' => 'G15',
            'deskripsi' => 'Malai keluar tidak sempurna',
        ])->assertRedirect(route('admin.knowledge-base.index'));
        $this->assertDatabaseHas('gejala', ['kode' => 'G15']);

        // Developer melihat tombol hapus dan dapat menghapus satu riwayat
        $this->get('/riwayat')->assertSee('Hapus Semua');
        $this->delete(route('diagnosis.destroy', $riwayat1->id))
            ->assertRedirect(route('diagnosis.history'));
        $this->assertDatabaseMissing('riwayat_diagnosis', ['id' => $riwayat1->id]);
        $this->assertDatabaseHas('riwayat_diagnosis', ['id' => $riwayat2->id]);

        // Developer dapat menghapus semua riwayat
        $this->delete(route('diagnosis.destroyAll'))
            ->assertRedirect(route('diagnosis.history'));
        $this->assertDatabaseCount('riwayat_diagnosis', 0);
        $this->assertDatabaseCount('diagnosis', 0);

        // Logout mengakhiri sesi
        $this->post('/logout')->assertRedirect(route('home'));
        $this->assertGuest();
    }
}
