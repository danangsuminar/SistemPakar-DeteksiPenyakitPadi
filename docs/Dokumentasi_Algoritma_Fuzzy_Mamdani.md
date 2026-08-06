# Dokumentasi Algoritma Sistem Pakar Deteksi Penyakit Padi Menggunakan Logika Fuzzy Mamdani

Dokumen ini menjelaskan secara spesifik, matematis, dan komprehensif mengenai penerapan algoritma **Logika Fuzzy Metode Mamdani (Max-Min Inference)** yang diimplementasikan pada sistem (`deteksi-penyakit-padi`). 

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
         │  2. EVALUASI ATURAN │ ──► Mengekstrak relasi dinamis Penyakit-Gejala dari Database dengan operator MIN (∧)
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

## 3. Tahap 2: Basis Aturan Inferensi (Dynamic Rule Base)

Sistem pakar ini menggunakan arsitektur **Dynamic Rule Base** (*Data-Driven*). Tidak ada aturan yang di-*hardcode* di dalam kode sumber. Alih-alih mengevaluasi 18 aturan heuristik tetap, sistem secara dinamis menghubungkan himpunan gejala klinis utama terhadap seluruh kelas penyakit berdasarkan relasi *many-to-many* (`gejala_penyakit`) di basis data.

Predikat yang menggunakan operator logika **AND** dievaluasi menggunakan operator **MIN ($\wedge$)** secara ketat untuk seluruh gejala yang terhubung pada penyakit bersangkutan untuk menentukan kekuatan tembakan aturan ($\alpha$-predicate).

### Evaluasi Dinamis

Untuk setiap penyakit $P_k$ yang memiliki himpunan gejala $G_1, G_2, \dots, G_n$:
$$\alpha_{\text{ringan}} = \min(\mu_{\text{ringan}}(G_1), \mu_{\text{ringan}}(G_2), \dots, \mu_{\text{ringan}}(G_n))$$
$$\alpha_{\text{sedang}} = \min(\mu_{\text{sedang}}(G_1), \mu_{\text{sedang}}(G_2), \dots, \mu_{\text{sedang}}(G_n))$$
$$\alpha_{\text{berat}} = \min(\mu_{\text{berat}}(G_1), \mu_{\text{berat}}(G_2), \dots, \mu_{\text{berat}}(G_n))$$

Jika pengguna melewatkan (tidak memilih) salah satu gejala prasyarat, maka nilai keanggotaan untuk gejala tersebut dianggap $0$, sehingga hasil operator **MIN** akan menjadi $0$ (diagnosa untuk penyakit tersebut otomatis gagal / ter-*rollback*). Pendekatan inferensi ketat (*Strict Inference*) ini mencegah terjadinya bias diagnosis ketika gejala tidak memenuhi himpunan lengkap.

---

## 4. Tahap 3: Agregasi Output (Max Aggregation)

Karena arsitektur ini secara dinamis menghitung $\alpha$ langsung di perulangan per penyakit, proses agregasi **MAX ($\vee$)** sudah tersirat tereduksi jika sistem diatur sebagai relasi *strict AND*. Dalam pengembangan lanjutan di mana satu penyakit dapat memiliki beberapa cabang (*sub-rules* yang menggunakan operator **OR**), sistem dapat disesuaikan untuk melakukan penggabungan area fuzzy:

$$\alpha_{\text{P01 (Ringan)}} = \max(\alpha_{\text{aturan\_1}},\ \dots)$$

Namun pada iterasi saat ini, hasil evaluasi *Dynamic Rule Base* menghasilkan 3 nilai keanggotaan aktif tunggal ($\alpha_{\text{ringan}}$, $\alpha_{\text{sedang}}$, $\alpha_{\text{berat}}$) untuk setiap penyakit secara final.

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
   - Method `evaluateRulesAndAggregate()`: Mengekstrak aturan dari tabel basis data `Penyakit::with('gejalas')` lalu mengevaluasinya secara iteratif dengan operator `MIN`.
   - Method `defuzzifyDisease()`: Perhitungan Center of Gravity (`$numerator / $denominator`) pada titik sampel diskrit `$samplePoints = [35, 40, 45, 50, 55, 60, 70, 80]`.
   - Method `diagnose()`: Koordinasi alur inferensi dan pencarian diagnosis dengan skor crisp tertinggi.

2. **`App\Http\Controllers\DiagnosisController.php`:**
   - Method `store()`: Menerima request gejala dari form, memanggil `$fuzzyService->diagnose()`, dan menyimpan rekam jejak diagnosis ke dalam tabel `diagnosis` dan `riwayat_diagnosis`.
