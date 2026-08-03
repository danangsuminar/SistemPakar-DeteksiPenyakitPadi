# Dokumentasi Algoritma Sistem Pakar Deteksi Penyakit Padi Menggunakan Logika Fuzzy Mamdani

Dokumen ini menjelaskan secara spesifik, matematis, dan komprehensif mengenai penerapan algoritma **Logika Fuzzy Metode Mamdani (Max-Min Inference)** yang diimplementasikan pada sistem **PadiCheck** (`deteksi-penyakit-padi`). 

Algoritma ini diimplementasikan di dalam berkas kode utama: [`App\Services\FuzzyService.php`](file:///e:/DANANG/Kuliah/3.%20Matkul/SKRIPSI/Repo/deteksi-penyakit-padi/app/Services/FuzzyService.php).

---

## 1. Arsitektur Umum Sistem Fuzzy Mamdani

Sistem pakar diagnosis penyakit tanaman padi beroperasi melalui 4 (empat) tahapan utama inferensi Fuzzy Mamdani:

```
[ Input Kualitatif Gejala (0 / 25 / 50 / 85) ]
                    │
                    ▼
         ┌─────────────────────┐
         │   1. FUZZIFIKASI    │ ──► Menghitung derajat keanggotaan μ(x) untuk Ringan, Sedang, dan Berat
         └─────────────────────┘
                    │
                    ▼
         ┌─────────────────────┐
         │  2. EVALUASI ATURAN │ ──► Menerapkan 18 Rule Base (R01-R18) dengan operator MIN (∧)
         └─────────────────────┘
                    │
                    ▼
         ┌─────────────────────┐
         │     3. AGREGASI     │ ──► Menggabungkan area keanggotaan per penyakit dengan operator MAX (∨)
         └─────────────────────┘
                    │
                    ▼
         ┌─────────────────────┐
         │ 4. DEFUZZIFIKASI    │ ──► Menghitung nilai crisp akhir menggunakan Center of Gravity (COG)
         └─────────────────────┘
                    │
                    ▼
[ Output: Persentase Kepastian Diagnosis (%) & Rekomendasi Penanganan ]
```

---

## 2. Tahap 1: Fuzzifikasi (Fuzzification)

Fuzzifikasi adalah proses memetakan nilai input tegas (*crisp*) ke dalam fungsi keanggotaan fuzzy (*membership function*). Pada sistem ini, masukan dari pengguna berupa pilihan kualitatif intensitas gejala yang dikonversi terlebih dahulu ke dalam domain numerik tegas $x \in [0, 100]$:

| Pilihan Kualitatif Pengguna | Nilai Crisp Input ($x$) | Keterangan Klinis |
| :--- | :---: | :--- |
| **Tidak ada gejala** | `0.0` | Gejala tidak terdeteksi pada tanaman / petakan sawah |
| **Ringan** | `25.0` | Gejala awal, bercak tipis, penyebaran di bawah 25% |
| **Sedang** | `50.0` | Gejala jelas terlihat, penyebaran 25% - 50% lahan |
| **Berat** | `85.0` | Kerusakan parah, busuk/mati mendadak, penyebaran > 50% |

### Fungsi Keanggotaan ($\mu(x)$)

Setiap nilai input gejala $x$ dipetakan ke dalam 3 himpunan linguistik: **Ringan**, **Sedang**, dan **Berat** menggunakan kombinasi kurva trapesium dan segitiga:

#### A. Himpunan "Ringan" ($\mu_{\text{ringan}}(x)$)
Fungsi keanggotaan untuk intensitas ringan dirumuskan sebagai:

$$\mu_{\text{ringan}}(x) = \begin{cases} 0 & \text{jika } x \le 0 \text{ atau } x \ge 45 \\ \frac{x}{30} & \text{jika } 0 < x < 30 \\ \frac{45 - x}{15} & \text{jika } 30 \le x < 45 \end{cases}$$

#### B. Himpunan "Sedang" ($\mu_{\text{sedang}}(x)$)
Fungsi keanggotaan untuk intensitas sedang dirumuskan sebagai:

$$\mu_{\text{sedang}}(x) = \begin{cases} 0 & \text{jika } x \le 30 \text{ atau } x \ge 60 \\ \frac{x - 30}{15} & \text{jika } 30 < x \le 45 \\ \frac{60 - x}{15} & \text{jika } 45 < x < 60 \end{cases}$$

#### C. Himpunan "Berat" ($\mu_{\text{berat}}(x)$)
Fungsi keanggotaan untuk intensitas berat dirumuskan sebagai:

$$\mu_{\text{berat}}(x) = \begin{cases} 0 & \text{jika } x \le 45 \\ \frac{x - 45}{15} & \text{jika } 45 < x \le 60 \\ 1 & \text{jika } x > 60 \end{cases}$$

---

### Contoh Perhitungan Numerik Fuzzifikasi

1. **Jika petani memilih input "Ringan" ($x = 25$):**
   - $\mu_{\text{ringan}}(25) = \frac{25}{30} \approx \mathbf{0.8333}$
   - $\mu_{\text{sedang}}(25) = \mathbf{0.0}$ *(karena $25 \le 30$)*
   - $\mu_{\text{berat}}(25) = \mathbf{0.0}$ *(karena $25 \le 45$)*

2. **Jika petani memilih input "Sedang" ($x = 50$):**
   - $\mu_{\text{ringan}}(50) = \mathbf{0.0}$ *(karena $50 \ge 45$)*
   - $\mu_{\text{sedang}}(50) = \frac{60 - 50}{15} = \frac{10}{15} \approx \mathbf{0.6667}$
   - $\mu_{\text{berat}}(50) = \frac{50 - 45}{15} = \frac{5}{15} \approx \mathbf{0.3333}$

3. **Jika petani memilih input "Berat" ($x = 85$):**
   - $\mu_{\text{ringan}}(85) = \mathbf{0.0}$
   - $\mu_{\text{sedang}}(85) = \mathbf{0.0}$
   - $\mu_{\text{berat}}(85) = \mathbf{1.0}$ *(karena $85 > 60$)*

---

## 3. Tahap 2: Basis Aturan Inferensi (18 Rule Base Mamdani)

Sistem pakar menggunakan 18 aturan heuristik (`R01 - R18`) yang menghubungkan pasangan gejala klinis utama terhadap ke-6 kelas penyakit padi. Predikat yang menggunakan operator logika **AND** dievaluasi menggunakan operator **MIN ($\wedge$)** untuk menentukan kekuatan tembakan aturan ($\alpha$-predicate).

### Tabel 18 Aturan Basis Pengetahuan

| Kode Rule | Gejala Antecedent (IF) | Kondisi Logika | Penyakit Konsekuen (THEN) | Tingkat Keparahan |
| :---: | :--- | :---: | :--- | :---: |
| **R01** | `G01` Ringan **AND** `G02` Ringan | $\alpha_{R01} = \min(\mu_{\text{ringan}}(G01), \mu_{\text{ringan}}(G02))$ | **P01 - Hawar Daun Bakteri (Kresek)** | Ringan |
| **R02** | `G01` Sedang **AND** `G02` Sedang | $\alpha_{R02} = \min(\mu_{\text{sedang}}(G01), \mu_{\text{sedang}}(G02))$ | **P01 - Hawar Daun Bakteri (Kresek)** | Sedang |
| **R03** | `G01` Berat **AND** `G02` Berat | $\alpha_{R03} = \min(\mu_{\text{berat}}(G01), \mu_{\text{berat}}(G02))$ | **P01 - Hawar Daun Bakteri (Kresek)** | Berat |
| **R04** | `G03` Ringan **AND** `G04` Ringan | $\alpha_{R04} = \min(\mu_{\text{ringan}}(G03), \mu_{\text{ringan}}(G04))$ | **P02 - Blas (Rice Blast)** | Ringan |
| **R05** | `G03` Sedang **AND** `G04` Sedang | $\alpha_{R05} = \min(\mu_{\text{sedang}}(G03), \mu_{\text{sedang}}(G04))$ | **P02 - Blas (Rice Blast)** | Sedang |
| **R06** | `G03` Berat **AND** `G04` Berat | $\alpha_{R06} = \min(\mu_{\text{berat}}(G03), \mu_{\text{berat}}(G04))$ | **P02 - Blas (Rice Blast)** | Berat |
| **R07** | `G05` Ringan **AND** `G06` Ringan | $\alpha_{R07} = \min(\mu_{\text{ringan}}(G05), \mu_{\text{ringan}}(G06))$ | **P03 - Bercak Daun Coklat (Brown Spot)** | Ringan |
| **R08** | `G05` Sedang **AND** `G06` Sedang | $\alpha_{R08} = \min(\mu_{\text{sedang}}(G05), \mu_{\text{sedang}}(G06))$ | **P03 - Bercak Daun Coklat (Brown Spot)** | Sedang |
| **R09** | `G05` Berat **AND** `G06` Berat | $\alpha_{R09} = \min(\mu_{\text{berat}}(G05), \mu_{\text{berat}}(G06))$ | **P03 - Bercak Daun Coklat (Brown Spot)** | Berat |
| **R10** | `G07` Ringan **AND** `G06` Ringan | $\alpha_{R10} = \min(\mu_{\text{ringan}}(G07), \mu_{\text{ringan}}(G06))$ | **P04 - Tungro** | Ringan |
| **R11** | `G07` Sedang **AND** `G06` Sedang | $\alpha_{R11} = \min(\mu_{\text{sedang}}(G07), \mu_{\text{sedang}}(G06))$ | **P04 - Tungro** | Sedang |
| **R12** | `G07` Berat **AND** `G06` Berat | $\alpha_{R12} = \min(\mu_{\text{berat}}(G07), \mu_{\text{berat}}(G06))$ | **P04 - Tungro** | Berat |
| **R13** | `G08` Ringan **AND** `G09` Ringan | $\alpha_{R13} = \min(\mu_{\text{ringan}}(G08), \mu_{\text{ringan}}(G09))$ | **P05 - Hawar Pelepah Daun (Sheath Blight)** | Ringan |
| **R14** | `G08` Sedang **AND** `G09` Sedang | $\alpha_{R14} = \min(\mu_{\text{sedang}}(G08), \mu_{\text{sedang}}(G09))$ | **P05 - Hawar Pelepah Daun (Sheath Blight)** | Sedang |
| **R15** | `G08` Berat **AND** `G09` Berat | $\alpha_{R15} = \min(\mu_{\text{berat}}(G08), \mu_{\text{berat}}(G09))$ | **P05 - Hawar Pelepah Daun (Sheath Blight)** | Berat |
| **R16** | `G11` Ringan **AND** `G12` Ringan | $\alpha_{R16} = \min(\mu_{\text{ringan}}(G11), \mu_{\text{ringan}}(G12))$ | **P06 - Fusarium / Busuk Bakal Malai (Bakanae)** | Ringan |
| **R17** | `G11` Sedang **AND** `G12` Sedang | $\alpha_{R17} = \min(\mu_{\text{sedang}}(G11), \mu_{\text{sedang}}(G12))$ | **P06 - Fusarium / Busuk Bakal Malai (Bakanae)** | Sedang |
| **R18** | `G11` Berat **AND** `G12` Berat | $\alpha_{R18} = \min(\mu_{\text{berat}}(G11), \mu_{\text{berat}}(G12))$ | **P06 - Fusarium / Busuk Bakal Malai (Bakanae)** | Berat |

#### Aturan Proporsional Pendukung (Single-Symptom Fallback)
Agar sistem tetap robust jika pengguna hanya menginput 1 (satu) gejala tunggal tanpa pasangannya (misalnya hanya menginput `G01=Berat` tetapi `G02=Tidak ada`), sistem menerapkan kontribusi tunggal dengan faktor bobot 0.75 pada derajat keanggotaan penyakit terkait sehingga nilai predikat tidak bernilai nol mutlak:

$$\alpha_{\text{penyakit, keparahan}} = \max(\alpha_{\text{existing}},\ \mu_{\text{keparahan}}(G_{i}) \times 0.75)$$

---

## 4. Tahap 3: Agregasi Output (Max Aggregation)

Setelah seluruh aturan (`R01 - R18` dan aturan pendukung) dievaluasi, sistem melakukan agregasi atau penggabungan area fuzzy untuk masing-masing penyakit dari kelas `P01` hingga `P06` menggunakan operator **MAX ($\vee$)**:

$$\alpha_{\text{P01 (Ringan)}} = \max(\alpha_{R01},\ \dots)$$
$$\alpha_{\text{P01 (Sedang)}} = \max(\alpha_{R02},\ \dots)$$
$$\alpha_{\text{P01 (Berat)}} = \max(\alpha_{R03},\ \dots)$$

Hasil agregasi ini menghasilkan 3 nilai keanggotaan aktif ($\alpha_{\text{ringan}}$, $\alpha_{\text{sedang}}$, $\alpha_{\text{berat}}$) untuk setiap penyakit.

---

## 5. Tahap 4: Defuzzifikasi Center of Gravity (COG)

Defuzzifikasi adalah tahapan akhir untuk mengubah area keanggotaan fuzzy hasil agregasi menjadi satu nilai ketegasan tunggal (*crisp score* dalam satuan persentase `0.0% - 100.0%`). 

Sesuai spesifikasi matematis, sistem menggunakan metode **Center of Gravity (COG)** diskrit dengan 8 titik sampel representatif $z_i$:

$$z = [35,\ 40,\ 45,\ 50,\ 55,\ 60,\ 70,\ 80]$$

### Rumus Matematis COG

Untuk setiap penyakit $P$, nilai kepastian akhir $z^*$ dihitung dengan rumus:

$$z^* = \frac{\sum_{i=1}^n \mu_{\text{out}}(z_i) \cdot z_i}{\sum_{i=1}^n \mu_{\text{out}}(z_i)}$$

Di mana nilai keanggotaan terpotong (*clipped membership*) pada setiap titik sampel $z_i$ adalah:

$$\mu_{\text{out}}(z_i) = \max \Big( \min(\alpha_{\text{ringan}},\ \mu_{\text{ringan}}(z_i)),\ \min(\alpha_{\text{sedang}},\ \mu_{\text{sedang}}(z_i)),\ \min(\alpha_{\text{berat}},\ \mu_{\text{berat}}(z_i)) \Big)$$

---

### Contoh Kalkulasi Defuzzifikasi COG

Misalkan dari hasil agregasi untuk penyakit **P01 (Kresek)** diperoleh firing strength:
- $\alpha_{\text{ringan}} = 0.8333$
- $\alpha_{\text{sedang}} = 0.0$
- $\alpha_{\text{berat}} = 0.0$

Sistem akan mengevaluasi $\mu_{\text{out}}(z_i)$ pada 8 titik sampel $z$:
1. Pada $z_1 = 35$: $\mu_{\text{ringan}}(35) = \frac{45 - 35}{15} = 0.6667 \implies \mu_{\text{out}}(35) = \min(0.8333, 0.6667) = 0.6667$
2. Pada $z_2 = 40$: $\mu_{\text{ringan}}(40) = \frac{45 - 40}{15} = 0.3333 \implies \mu_{\text{out}}(40) = \min(0.8333, 0.3333) = 0.3333$
3. Pada $z_3 = 45$ sampai $z_8 = 80$: $\mu_{\text{ringan}}(z_i) = 0.0 \implies \mu_{\text{out}}(z_i) = 0.0$

**Perhitungan pembilang dan penyebut COG:**
- **Pembilang ($\sum \mu_{\text{out}}(z_i) \cdot z_i$):**
  $$(0.6667 \times 35) + (0.3333 \times 40) = 23.3345 + 13.332 = \mathbf{36.6665}$$
- **Penyebut ($\sum \mu_{\text{out}}(z_i)$):**
  $$0.6667 + 0.3333 = \mathbf{1.0000}$$
- **Skor Crisp COG Akhir ($z^*$):**
  $$z^* = \frac{36.6665}{1.0000} \approx \mathbf{36.67\%}$$

---

## 6. Penentuan Diagnosis Utama & Rekomendasi

Setelah skor $z^*$ dihitung untuk seluruh 6 kelas penyakit (`P01` sampai `P06`), sistem mengambil keputusan sebagai berikut:
1. Penyakit dengan skor **$z^*$ tertinggi** (dan $z^* > 0.0$) ditetapkan sebagai **Diagnosis Utama Terdeteksi**.
2. Sistem secara otomatis memuat relasi obat (`penyakit_obat`) terkait penyakit pemenang dan menampilkannya sebagai **Rekomendasi Penanganan** di halaman hasil.
3. Jika seluruh 6 penyakit menghasilkan skor $z^* = 0.0$ (karena pengguna memilih "Tidak ada gejala" untuk semua indikator), maka sistem menetapkan diagnosis sebagai: **"Tanaman Sehat / Tidak Terdeteksi Penyakit"**.

---

## 7. Katalog Basis Pengetahuan Pakar

### A. Katalog 6 Penyakit Padi (`penyakit`)
| Kode | Nama Penyakit | Agen Penyebab & Karakteristik |
| :---: | :--- | :--- |
| **P01** | Hawar Daun Bakteri (Kresek) | Infeksi bakteri *Xanthomonas oryzae pv. oryzae* pada pembuluh daun. |
| **P02** | Blas (Rice Blast) | Infeksi jamur *Pyricularia oryzae* pada daun dan leher malai bulir. |
| **P03** | Bercak Daun Coklat (Brown Spot) | Infeksi jamur *Bipolaris oryzae* saat kondisi hara tanah buruk/kurang air. |
| **P04** | Tungro | Penyakit virus kompleks (RTBV/RTSV) oleh vektor wereng hijau (*Nephotettix virescens*). |
| **P05** | Hawar Pelepah Daun (Sheath Blight) | Infeksi jamur *Rhizoctonia solani* pada pelepah dekat permukaan air. |
| **P06** | Fusarium / Busuk Bakal Malai (Bakanae) | Infeksi jamur *Fusarium moniliforme* menyebabkan tanaman abnormal/busuk pangkal. |

### B. Katalog 13 Gejala Klinis (`gejala`)
| Kode | Deskripsi Gejala Klinis | Penyakit Terkait |
| :---: | :--- | :---: |
| **G01** | Daun tampak bercak basah memanjang atau menguning dari ujung daun bagian tepi (Kresek) | P01 |
| **G02** | Muncul cairan/eksudat bernanah warna keputihan atau kekuningan pada permukaan daun pagi hari | P01 |
| **G03** | Terdapat bercak berbentuk belah ketupat warna abu-abu di tengah dengan tepi coklat pada helai daun | P02 |
| **G04** | Pangkal malai atau tangkai bulir membusuk berwarna coklat dan mudah patah (Blas leher) | P02 |
| **G05** | Bercak coklat berbentuk oval atau bulat pada helai daun dan kulit bulir padi | P03 |
| **G06** | Tanaman tumbuh kerdil dan jumlah anakan berkurang drastis | P03, P04 |
| **G07** | Daun berubah warna menjadi kuning sampai jingga dimulai dari pucuk ke arah pangkal | P04 |
| **G08** | Terdapat bercak elips warna putih keabu-abuan dengan tepi coklat kemerahan pada pelepah daun | P05 |
| **G09** | Pelepah daun yang terserang mengering dan helai daun di atasnya mati | P05 |
| **G10** | Daun menggulung, layu, dan mengering mendadak seperti tersiram air panas | P04 (Vektor) |
| **G11** | Batang bagian bawah atau pangkal batang membusuk berwarna coklat kehitaman | P06 |
| **G12** | Tanaman mudah rebah dan akar berwarna coklat gelap berbau busuk | P06 |
| **G13** | Pertumbuhan tanaman tidak merata dan bulir padi hampa/kosong | P06 |

### C. Katalog 8 Penanganan & Obat (`obat`)
| Kode | Nama Penanganan / Obat | Pemetaan Penyakit (`penyakit_obat`) |
| :---: | :--- | :---: |
| **O01** | Bakterisida (Streptomisin sulfat / Tembaga hidroksida) | P01 |
| **O02** | Agens Hayati *Corynebacterium* | P01 |
| **O03** | Fungisida Metil tiofanat / Fosdifen / Kaugamisin | P02 |
| **O04** | Fungisida Umum Berspektrum Luas (Mancozeb / Difenokonazol) | P03, P05 |
| **O05** | Insektisida / Pestisida (Imidakloprid / Buprofezin untuk Wereng) | P04 |
| **O06** | Manajemen Drainase Air (Pengeringan Berselang / Intermittent) | P05 |
| **O07** | Pola Tanam Jajar Legowo (2:1 atau 4:1) | P06 |
| **O08** | Perlakuan Benih (*Seed Treatment* Fungisida sebelum Semai) | P03 |

---

## 8. Relasi Implementasi pada Berkas Kode Sumber

1. **`App\Services\FuzzyService.php`:**
   - Method `mapQualitativeToCrisp()`: Konversi kualitatif (`Ringan` $\to 25.0$, `Sedang` $\to 50.0$, `Berat` $\to 85.0$).
   - Method `muRingan()`, `muSedang()`, `muBerat()`: Kalkulasi fungsi keanggotaan trapesium dan segitiga.
   - Method `evaluateRulesAndAggregate()`: Evaluasi 18 aturan basis (`R01 - R18`), operator `MIN`, dan agregasi `MAX`.
   - Method `defuzzifyDisease()`: Perhitungan Center of Gravity (`$numerator / $denominator`) pada titik sampel diskrit `$samplePoints = [35, 40, 45, 50, 55, 60, 70, 80]`.
   - Method `diagnose()`: Koordinasi alur inferensi dan pencarian diagnosis dengan skor crisp tertinggi.

2. **`App\Http\Controllers\DiagnosisController.php`:**
   - Method `store()`: Menerima request gejala dari form, memanggil `$fuzzyService->diagnose()`, dan menyimpan rekam jejak diagnosis ke dalam tabel `diagnosis` dan `riwayat_diagnosis`.
