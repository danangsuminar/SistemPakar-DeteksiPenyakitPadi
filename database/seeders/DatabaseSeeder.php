<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Penyakit;
use App\Models\Gejala;
use App\Models\Obat;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Seed Penyakit (6 Diseases)
        $penyakits = [
            [
                'kode' => 'P01',
                'nama' => 'Hawar Daun Bakteri (Kresek)',
                'deskripsi' => 'Disebabkan oleh infeksi bakteri Xanthomonas oryzae pv. oryzae yang menyerang sistem pembuluh daun dan pelepah, menyebabkan daun mengering dari tepi ke ujung.'
            ],
            [
                'kode' => 'P02',
                'nama' => 'Blas (Rice Blast)',
                'deskripsi' => 'Disebabkan oleh jamur Pyricularia oryzae yang menyerang daun (blas daun) dan leher malai (blas leher), menyebabkan tangkai bulir patah dan hampa.'
            ],
            [
                'kode' => 'P03',
                'nama' => 'Bercak Daun Coklat (Brown Spot)',
                'deskripsi' => 'Disebabkan oleh jamur Bipolaris oryzae (Cochliobolus miyabeanus) yang sering menyerang tanaman padi pada kondisi hara tanah buruk atau kurang air.'
            ],
            [
                'kode' => 'P04',
                'nama' => 'Tungro',
                'deskripsi' => 'Penyakit virus kompleks (RTBV dan RTSV) yang ditularkan melalui vektor wereng hijau (Nephotettix virescens), mengakibatkan tanaman kerdil dan daun kuning jingga.'
            ],
            [
                'kode' => 'P05',
                'nama' => 'Hawar Pelepah Daun (Sheath Blight)',
                'deskripsi' => 'Disebabkan oleh jamur Rhizoctonia solani yang menyerang pelepah daun bagian bawah yang dekat dengan permukaan air sawah.'
            ],
            [
                'kode' => 'P06',
                'nama' => 'Fusarium / Busuk Bakal Malai (Bakanae)',
                'deskripsi' => 'Disebabkan oleh jamur Fusarium moniliforme (Gibberella fujikuroi) yang dapat menyebabkan tanaman tumbuh abnormal atau busuk pangkal batang.'
            ],
        ];

        foreach ($penyakits as $p) {
            Penyakit::updateOrCreate(['kode' => $p['kode']], $p);
        }

        // 2. Seed Gejala (13 Symptoms)
        $gejalas = [
            ['kode' => 'G01', 'deskripsi' => 'Daun tampak bercak basah memanjang atau menguning dari ujung daun bagian tepi (Kresek)'],
            ['kode' => 'G02', 'deskripsi' => 'Muncul cairan/eksudat bernanah warna keputihan atau kekuningan pada permukaan daun pagi hari'],
            ['kode' => 'G03', 'deskripsi' => 'Terdapat bercak berbentuk belah ketupat warna abu-abu di tengah dengan tepi coklat pada helai daun'],
            ['kode' => 'G04', 'deskripsi' => 'Pangkal malai atau tangkai bulir membusuk berwarna coklat dan mudah patah (Blas leher)'],
            ['kode' => 'G05', 'deskripsi' => 'Bercak coklat berbentuk oval atau bulat pada helai daun dan kulit bulir padi'],
            ['kode' => 'G06', 'deskripsi' => 'Tanaman tumbuh kerdil dan jumlah anakan berkurang drastis'],
            ['kode' => 'G07', 'deskripsi' => 'Daun berubah warna menjadi kuning sampai jingga dimulai dari pucuk ke arah pangkal'],
            ['kode' => 'G08', 'deskripsi' => 'Terdapat bercak elips warna putih keabu-abuan dengan tepi coklat kemerahan pada pelepah daun'],
            ['kode' => 'G09', 'deskripsi' => 'Pelepah daun yang terserang mengering dan helai daun di atasnya mati'],
            ['kode' => 'G10', 'deskripsi' => 'Daun menggulung, layu, dan mengering mendadak seperti tersiram air panas'],
            ['kode' => 'G11', 'deskripsi' => 'Batang bagian bawah atau pangkal batang membusuk berwarna coklat kehitaman'],
            ['kode' => 'G12', 'deskripsi' => 'Tanaman mudah rebah dan akar berwarna coklat gelap berbau busuk'],
            ['kode' => 'G13', 'deskripsi' => 'Pertumbuhan tanaman tidak merata dan bulir padi hampa/kosong'],
        ];

        foreach ($gejalas as $g) {
            Gejala::updateOrCreate(['kode' => $g['kode']], $g);
        }

        // 3. Seed Obat (8 Treatments)
        $obats = [
            [
                'kode' => 'O01',
                'nama' => 'Bakterisida',
                'deskripsi' => 'Pengaplikasian bakterisida berbahan aktif streptomisin sulfat atau tembaga hidroksida secara merata.'
            ],
            [
                'kode' => 'O02',
                'nama' => 'Corynebacterium',
                'deskripsi' => 'Penggunaan agens hayati Corynebacterium untuk mengendalikan bakteri patogen pada tanaman padi.'
            ],
            [
                'kode' => 'O03',
                'nama' => 'Fungisida Metil tiofanat / Fosdifen / Kaugamisin',
                'deskripsi' => 'Penyemprotan fungisida sistemik spesifik untuk mengendalikan jamur Pyricularia oryzae penyebab penyakit blas.'
            ],
            [
                'kode' => 'O04',
                'nama' => 'Fungisida Umum',
                'deskripsi' => 'Pengaplikasian fungisida berspektrum luas seperti mancozeb atau difenokonazol untuk menekan infeksi jamur daun dan pelepah.'
            ],
            [
                'kode' => 'O05',
                'nama' => 'Insektisida / Pestisida',
                'deskripsi' => 'Pengendalian vektor virus tungro (wereng hijau) menggunakan insektisida berbahan aktif imidakloprid atau buprofezin.'
            ],
            [
                'kode' => 'O06',
                'nama' => 'Manajemen Drainase Air',
                'deskripsi' => 'Pengeringan berselang (intermittent irrigation) dan menjaga kelembaban petakan agar tidak terlalu genang berlebihan.'
            ],
            [
                'kode' => 'O07',
                'nama' => 'Pola Tanam Jajar Legowo',
                'deskripsi' => 'Menerapkan sistem tanam jajar legowo (2:1 atau 4:1) untuk meningkatkan sirkulasi udara dan intensitas sinar matahari.'
            ],
            [
                'kode' => 'O08',
                'nama' => 'Perlakuan Benih',
                'deskripsi' => 'Melakukan seleksi dan perlakuan benih (seed treatment) menggunakan fungisida sebelum penyemaian.'
            ],
        ];

        foreach ($obats as $o) {
            Obat::updateOrCreate(['kode' => $o['kode']], $o);
        }

        // 4. Mapping Penyakit -> Obat
        $mapping = [
            'P01' => ['O01', 'O02'],
            'P02' => ['O03'],
            'P03' => ['O04', 'O08'],
            'P04' => ['O05'],
            'P05' => ['O04', 'O06'],
            'P06' => ['O07'],
        ];

        foreach ($mapping as $pKode => $oKodes) {
            $penyakit = Penyakit::where('kode', $pKode)->first();
            if ($penyakit) {
                $obatIds = Obat::whereIn('kode', $oKodes)->pluck('id')->toArray();
                $penyakit->obats()->sync($obatIds);
            }
        }

        // 5. Mapping Penyakit -> Gejala
        $gejalaMapping = [
            'P01' => ['G01', 'G02'],
            'P02' => ['G03', 'G04'],
            'P03' => ['G05', 'G06'],
            'P04' => ['G07', 'G10'],
            'P05' => ['G08', 'G09'],
            'P06' => ['G11', 'G12', 'G13'],
        ];

        foreach ($gejalaMapping as $pKode => $gKodes) {
            $penyakit = Penyakit::where('kode', $pKode)->first();
            if ($penyakit) {
                $gejalaIds = Gejala::whereIn('kode', $gKodes)->pluck('id')->toArray();
                $penyakit->gejalas()->sync($gejalaIds);
            }
        }

        // 6. Seed Default RBAC Accounts (Admin / Pakar & Developer)
        User::updateOrCreate(
            ['username' => 'admin'],
            [
                'role' => 'admin',
                'nama' => 'Pakar Pertanian',
                'name' => 'Pakar Pertanian',
                'email' => 'admin@padicheck.lokal',
                'password' => 'admin123',
            ]
        );

        User::updateOrCreate(
            ['username' => 'developer'],
            [
                'role' => 'developer',
                'nama' => 'Developer Sistem',
                'name' => 'Developer Sistem',
                'email' => 'developer@padicheck.lokal',
                'password' => 'developer123',
            ]
        );
    }
}
