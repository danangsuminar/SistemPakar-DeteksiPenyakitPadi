# Dokumentasi Algoritma & Alur Fuzzy Mamdani — Sistem Pakar Deteksi Penyakit Padi

Dokumen ini menjelaskan secara lengkap, matematis, dan sesuai dengan implementasi aktual pada kode sumber mengenai alur **Logika Fuzzy Metode Mamdani (Max-Min Inference)** yang berjalan pada sistem `deteksi-penyakit-padi`.

Implementasi inti berada pada [`app/Services/FuzzyService.php`](../app/Services/FuzzyService.php), terintegrasi dengan [`app/Http/Controllers/DiagnosisController.php`](../app/Http/Controllers/DiagnosisController.php), pengelolaan basis pengetahuan dinamis pada [`app/Http/Controllers/KnowledgeBaseController.php`](../app/Http/Controllers/KnowledgeBaseController.php), serta data awal pada [`database/seeders/DatabaseSeeder.php`](../database/seeders/DatabaseSeeder.php).

---

## 1. Alur End-to-End Sistem Fuzzy pada Aplikasi

Berbeda dari model statis, proses fuzzy pada sistem ini berjalan pada **dua titik siklus request**:
1. **Saat Diagnosis Baru (`POST /diagnosis/proses` → `DiagnosisController@store`)**: menghitung skor kepastian seluruh penyakit, memvalidasi keterdeteksian gejala, memilih penyakit dengan skor tertinggi, lalu menyimpan hasil utama beserta input gejala mentah (`data_gejala` JSON) ke basis data.
2. **Saat Melihat Rincian (`GET /diagnosis/hasil/{id}/rincian` → `DiagnosisController@details`)**: menghitung ulang `FuzzyService::diagnose($diagnosis->data_gejala ?? [])` secara *on-the-fly* karena tabel `diagnosis` hanya menyimpan hasil pemenang (bukan breakdown `α` dan skor seluruh 6 penyakit).

```mermaid
flowchart TD
    A["Input Form: gejala[G01..G13] (Tidak ada gejala / Ringan / Sedang / Berat)"] --> B["DiagnosisController@store: Validasi Request & Cek hasSymptoms"]
    B --> C["FuzzyService::diagnose()"]
    C --> D["1. Pemetaan Kualitatif ke Crisp: mapQualitativeToCrisp (0 / 25 / 50 / 85)"]
    D --> E["2. Fuzzifikasi: fuzzify() -> muRingan, muSedang, muBerat"]
    E --> F["3. Evaluasi Aturan Dinamis (DB gejala_penyakit) & Operator MIN"]
    F --> G["4. Defuzzifikasi COG Diskrit (8 Titik Sampel) & Agregasi MAX Clipped"]
    G --> H["5. Pemilihan Penyakit Pemenang (nilai_crisp tertinggi > 0.0)"]
    H --> I{"hasSymptoms && penyakit_id === null ?"}
    I -->|Ya| J["Tolak & Redirect Back dengan Error Validasi Gejala"]
    I -->|Tidak, penyakit_id === null| K["Simpan sebagai Tanaman Sehat / Tidak Terdeteksi Penyakit (0%)"]
    I -->|Tidak, penyakit_id terdeteksi| L["Simpan ke diagnosis & riwayat_diagnosis + Redirect ke Hasil"]
```

---

## 2. Tahap 1: Pemetaan Input & Fuzzifikasi

### 2.1 Konversi Input Kualitatif ke Nilai Crisp (`mapQualitativeToCrisp`)

Method `FuzzyService::mapQualitativeToCrisp(string|int $value): float` menerima nilai numerik maupun string kualitatif dari form:
- Jika input bersifat numerik (`is_numeric($value)`), langsung dikonversi menjadi `(float) $value`.
- Jika berupa string, dinormalisasi dengan `strtolower(trim($value))` dan dipetakan ke domain $x \in [0, 100]$:

| Pilihan Kualitatif pada Form | Nilai Crisp Input ($x$) | Keterangan |
| :--- | :---: | :--- |
| `Tidak ada gejala` *(atau nilai default lain)* | `0.0` | Gejala tidak muncul pada tanaman |
| `Ringan` | `25.0` | Gejala awal / intensitas rendah |
| `Sedang` | `50.0` | Gejala terlihat jelas / intensitas menengah |
| `Berat` | `85.0` | Gejala parah / intensitas tinggi |

> **Catatan implementasi:** Di dalam `evaluateRulesAndAggregate()`, sistem mengambil seluruh daftar gejala dari tabel `gejala` (`Gejala::all()`). Jika suatu kode gejala tidak dikirim di `$inputSymptoms`, nilai crisp-nya otomatis dianggap `0.0`.

### 2.2 Fungsi Keanggotaan (`fuzzify`, `muRingan`, `muSedang`, `muBerat`)

Setiap nilai input $x$ dihitung derajat keanggotaannya ($\mu(x) \in [0, 1]$) pada 3 himpunan linguistik menggunakan 2 kurva segitiga (**Ringan**, **Sedang**) dan 1 kurva bahu kanan / trapesium terbuka (**Berat**):

#### A. Himpunan "Ringan" — `muRingan(float $x)` (Kurva Segitiga `[0, 30, 45]`)

$$\mu_{\text{ringan}}(x) = \begin{cases} 0 & \text{jika } x \le 0 \text{ atau } x \ge 45 \\ \frac{x}{30} & \text{jika } 0 < x < 30 \\ \frac{45 - x}{15} & \text{jika } 30 \le x < 45 \end{cases}$$

#### B. Himpunan "Sedang" — `muSedang(float $x)` (Kurva Segitiga `[30, 45, 60]`)

$$\mu_{\text{sedang}}(x) = \begin{cases} 0 & \text{jika } x \le 30 \text{ atau } x \ge 60 \\ \frac{x - 30}{15} & \text{jika } 30 < x \le 45 \\ \frac{60 - x}{15} & \text{jika } 45 < x < 60 \end{cases}$$

#### C. Himpunan "Berat" — `muBerat(float $x)` (Kurva Bahu Kanan `[45, 60, ∞)`)

$$\mu_{\text{berat}}(x) = \begin{cases} 0 & \text{jika } x \le 45 \\ \frac{x - 45}{15} & \text{jika } 45 < x \le 60 \\ 1 & \text{jika } x > 60 \end{cases}$$

### 2.3 Tabel Hasil Fuzzifikasi untuk 4 Nilai Input Form

| Input Form | $x$ | $\mu_{\text{ringan}}(x)$ | $\mu_{\text{sedang}}(x)$ | $\mu_{\text{berat}}(x)$ |
| :--- | :---: | :---: | :---: | :---: |
| **Tidak ada gejala** | `0.0` | `0.0000` | `0.0000` | `0.0000` |
| **Ringan** | `25.0` | `0.8333` ($\frac{5}{6}$) | `0.0000` | `0.0000` |
| **Sedang** | `50.0` | `0.0000` | `0.6667` ($\frac{2}{3}$) | `0.3333` ($\frac{1}{3}$) |
| **Berat** | `85.0` | `0.0000` | `0.0000` | `1.0000` |

Perhatikan bahwa untuk input **Sedang** ($x = 50$), dua himpunan aktif sekaligus ($\mu_{\text{sedang}} = \frac{2}{3}$ dan $\mu_{\text{berat}} = \frac{1}{3}$) karena $50$ berada pada daerah tumpang tindih $(45, 60)$.

---

## 3. Tahap 2: Evaluasi Basis Aturan Dinamis (`evaluateRulesAndAggregate`)

Sistem menggunakan **Dynamic Rule Base (Data-Driven)** berbasis relasi *many-to-many* tabel `gejala_penyakit` (`Penyakit::with('gejalas')->get()`), bukan 18 aturan statis yang di-*hardcode* di dalam PHP. Selain data awal dari `DatabaseSeeder`, **Admin (Pakar)** dan **Developer** dapat menambahkan gejala, obat, serta penyakit baru beserta relasi `gejala_penyakit` dan `penyakit_obat` melalui panel `/admin/basis-pengetahuan` (`KnowledgeBaseController`), yang langsung ikut dievaluasi oleh `FuzzyService` tanpa perubahan kode sumber.

Untuk setiap penyakit $P_k$ yang memiliki himpunan gejala terhubung $\{G_{k,1}, G_{k,2}, \dots, G_{k,m}\}$:
- Setiap kategori intensitas (`ringan`, `sedang`, `berat`) dievaluasi secara **terpisah** dengan operator **AND / MIN ($\wedge$)** ketat di seluruh gejala milik penyakit tersebut:

$$\alpha_{\text{ringan}}(P_k) = \min_{j=1}^{m} \mu_{\text{ringan}}(G_{k,j})$$

$$\alpha_{\text{sedang}}(P_k) = \min_{j=1}^{m} \mu_{\text{sedang}}(G_{k,j})$$

$$\alpha_{\text{berat}}(P_k) = \min_{j=1}^{m} \mu_{\text{berat}}(G_{k,j})$$

### Mekanisme Aktual pada Kode (`FuzzyService.php` baris 128–152)

1. Sebelum iterasi gejala, sistem menginisialisasi `$minRingan = 1.0`, `$minSedang = 1.0`, `$minBerat = 1.0`.
2. Untuk setiap gejala milik penyakit, ketiga nilai diperbarui dengan `min($min..., $fuzzified[$gKode][...])`. Jika kode gejala tidak ditemukan di `$fuzzified`, ketiganya langsung di-set ke `0.0`.
3. Setelah loop selesai, kode menerapkan guard berikut:
   ```php
   $aggregated[$pKode]['ringan'] = $minRingan === 1.0 ? 0.0 : $minRingan;
   $aggregated[$pKode]['sedang'] = $minSedang === 1.0 ? 0.0 : $minSedang;
   $aggregated[$pKode]['berat']  = $minBerat === 1.0 ? 0.0 : $minBerat;
   ```
   *(Lihat **Bagian 8 — Catatan Teknis & Edge Case Kode Aktual** mengenai dampak guard `=== 1.0` terhadap input semua gejala `Berat`.)*

### Konsekuensi Inferensi Ketat (*Strict AND per Kategori*)

- **Gejala tidak lengkap:** Jika salah satu gejala prasyarat suatu penyakit bernilai `Tidak ada gejala` ($0$), maka seluruh $\alpha$ penyakit tersebut menjadi `0.0`.
- **Kombinasi `Ringan` + `Sedang`:** Karena `Ringan` ($x=25$) hanya mengaktifkan $\mu_{\text{ringan}}$ sedangkan `Sedang` ($x=50$) hanya mengaktifkan $\mu_{\text{sedang}}$ dan $\mu_{\text{berat}}$, irisan ketiganya bernilai `0.0` (tidak ada kategori yang sama-sama $> 0$).
- **Kombinasi `Sedang` + `Berat`:** Keduanya sama-sama memiliki $\mu_{\text{berat}} > 0$ ($\frac{1}{3}$ dan $1.0$), sehingga $\alpha_{\text{berat}} = \min(\frac{1}{3}, 1.0) = \frac{1}{3}$ tetap aktif.

---

## 4. Tahap 3 & 4: Implikasi, Agregasi Output & Defuzzifikasi COG (`defuzzifyDisease`)

Proses implikasi (*clipping* dengan `MIN`), agregasi komposisi output (*union* dengan `MAX`), dan defuzzifikasi **Center of Gravity (COG)** diskrit dijalankan sekaligus di dalam `FuzzyService::defuzzifyDisease(array $alphaDegrees): float`.

### 4.1 Titik Sampel Diskrit

Sistem menggunakan 8 titik sampel representatif pada domain output $[0, 100]$:

$$z = [35,\ 40,\ 45,\ 50,\ 55,\ 60,\ 70,\ 80]$$

Nilai fungsi keanggotaan dasar di 8 titik sampel tersebut:

| Titik Sampel ($z_i$) | $\mu_{\text{ringan}}(z_i)$ | $\mu_{\text{sedang}}(z_i)$ | $\mu_{\text{berat}}(z_i)$ |
| :---: | :---: | :---: | :---: |
| `35` | $\frac{2}{3}$ (`0.6667`) | $\frac{1}{3}$ (`0.3333`) | `0` |
| `40` | $\frac{1}{3}$ (`0.3333`) | $\frac{2}{3}$ (`0.6667`) | `0` |
| `45` | `0` | `1` | `0` |
| `50` | `0` | $\frac{2}{3}$ (`0.6667`) | $\frac{1}{3}$ (`0.3333`) |
| `55` | `0` | $\frac{1}{3}$ (`0.3333`) | $\frac{2}{3}$ (`0.6667`) |
| `60` | `0` | `0` | `1` |
| `70` | `0` | `0` | `1` |
| `80` | `0` | `0` | `1` |

### 4.2 Rumus Agregasi Clipped & COG

Pada setiap titik sampel $z_i$:

$$\mu_{\text{out}}(z_i) = \max\Big(\min(\alpha_{\text{ringan}},\ \mu_{\text{ringan}}(z_i)),\ \min(\alpha_{\text{sedang}},\ \mu_{\text{sedang}}(z_i)),\ \min(\alpha_{\text{berat}},\ \mu_{\text{berat}}(z_i))\Big)$$

Skor kepastian akhir (*crisp score*) dalam persen dihitung sebagai:

$$z^* = \begin{cases} 0.0 & \text{jika } \sum_{i=1}^{8} \mu_{\text{out}}(z_i) \le 0 \\ \text{round}\!\left(\dfrac{\sum_{i=1}^{8} \mu_{\text{out}}(z_i) \cdot z_i}{\sum_{i=1}^{8} \mu_{\text{out}}(z_i)},\ 2\right) & \text{jika } \sum_{i=1}^{8} \mu_{\text{out}}(z_i) > 0 \end{cases}$$

---

### 4.3 Contoh Perhitungan Numerik Lengkap

#### Contoh A: P01 (`G01 = Ringan`, `G02 = Ringan`) — 1 Himpunan Aktif
- $\alpha_{\text{ringan}} = \frac{5}{6} \approx 0.8333$, $\alpha_{\text{sedang}} = 0$, $\alpha_{\text{berat}} = 0$.
- Titik aktif:
  - $z = 35$: $\mu_{\text{out}}(35) = \min(\frac{5}{6}, \frac{2}{3}) = \frac{2}{3}$
  - $z = 40$: $\mu_{\text{out}}(40) = \min(\frac{5}{6}, \frac{1}{3}) = \frac{1}{3}$
  - $z \in \{45, 50, 55, 60, 70, 80\}$: $\mu_{\text{out}}(z) = 0$
- Pembilang: $\frac{2}{3}(35) + \frac{1}{3}(40) = \frac{110}{3} \approx 36.6667$
- Penyebut: $\frac{2}{3} + \frac{1}{3} = 1.0$
- Hasil COG: $z^* = \text{round}(36.6667 / 1.0, 2) = \mathbf{36.67\%}$

#### Contoh B: P03 (`G05 = Sedang`, `G06 = Sedang`) — 2 Himpunan Aktif Bersamaan
- $\alpha_{\text{ringan}} = 0$, $\alpha_{\text{sedang}} = \frac{2}{3} \approx 0.6667$, $\alpha_{\text{berat}} = \frac{1}{3} \approx 0.3333$.
- Evaluasi $\mu_{\text{out}}(z_i)$:
  - $z = 35$: $\max(0,\ \min(\frac{2}{3}, \frac{1}{3}),\ 0) = \frac{1}{3}$
  - $z = 40$: $\max(0,\ \min(\frac{2}{3}, \frac{2}{3}),\ 0) = \frac{2}{3}$
  - $z = 45$: $\max(0,\ \min(\frac{2}{3}, 1),\ 0) = \frac{2}{3}$
  - $z = 50$: $\max(0,\ \min(\frac{2}{3}, \frac{2}{3}),\ \min(\frac{1}{3}, \frac{1}{3})) = \frac{2}{3}$
  - $z = 55$: $\max(0,\ \min(\frac{2}{3}, \frac{1}{3}),\ \min(\frac{1}{3}, \frac{2}{3})) = \frac{1}{3}$
  - $z = 60, 70, 80$: $\max(0,\ 0,\ \min(\frac{1}{3}, 1)) = \frac{1}{3}$
- Pembilang: $\frac{35 + 2(40) + 2(45) + 2(50) + 55 + 60 + 70 + 80}{3} = \frac{570}{3} = 190.0$
- Penyebut: $\frac{1 + 2 + 2 + 2 + 1 + 1 + 1 + 1}{3} = \frac{11}{3} \approx 3.6667$
- Hasil COG: $z^* = \text{round}\!\left(\frac{190}{11/3}, 2\right) = \text{round}(51.8182, 2) = \mathbf{51.82\%}$

#### Contoh C: P02 (`G03 = Sedang`, `G04 = Berat`) — Campuran Sedang & Berat
- $\mu(50) = (0,\ \frac{2}{3},\ \frac{1}{3})$ dan $\mu(85) = (0,\ 0,\ 1.0)$.
- $\alpha_{\text{ringan}} = 0$, $\alpha_{\text{sedang}} = 0$, $\alpha_{\text{berat}} = \min(\frac{1}{3}, 1.0) = \frac{1}{3}$.
- Titik aktif: $z \in \{50, 55, 60, 70, 80\}$ masing-masing menghasilkan $\mu_{\text{out}}(z_i) = \frac{1}{3}$.
- Pembilang: $\frac{1}{3}(50 + 55 + 60 + 70 + 80) = \frac{315}{3} = 105.0$
- Penyebut: $\frac{5}{3}$
- Hasil COG: $z^* = \frac{105}{5/3} = \mathbf{63.00\%}$

---

## 5. Penentuan Diagnosis Utama, Validasi Controller & Penyimpanan

### 5.1 Pemilihan Pemenang di `FuzzyService::diagnose()`

1. Seluruh 6 penyakit dihitung skor COG-nya (`defuzzifyDisease`). Jika seluruh $\alpha$ sebuah penyakit bernilai `0`, skor dipastikan `0.0`.
2. Nilai `ringan`, `sedang`, `berat` pada array `detail_penyakit` dibulatkan ke 4 angka desimal (`round(..., 4)`).
3. Penyakit pemenang ditentukan dengan perbandingan ketat:
   ```php
   if ($crispScore > $maxCrisp && $crispScore > 0.0) {
       $maxCrisp = $crispScore;
       $winningKode = $pKode;
   }
   ```
   - Jika terdapat dua penyakit dengan skor `nilai_crisp` sama persis, penyakit yang muncul lebih dulu dalam urutan iterasi database (`P01` lebih dulu daripada `P02`, dst.) menjadi pemenang.
4. Struktur nilai kembalian `diagnose()`:
   - `penyakit_id`: `int|null`
   - `kode_penyakit`: `string|null`
   - `nama_penyakit`: nama penyakit pemenang, atau `'Tanaman Sehat / Tidak Terdeteksi Penyakit'` jika tidak ada yang $> 0.0$
   - `nilai_crisp`: `float` (`0.0` jika sehat/tidak terdeteksi)
   - `detail_penyakit`: array breakdown per kode penyakit (`ringan`, `sedang`, `berat`, `nilai_crisp`, `nama`, `deskripsi`, `model`)
   - `rekomendasi_obat`: koleksi relasi `obats` milik penyakit pemenang (atau koleksi kosong)

### 5.2 Logika Validasi & Keputusan di `DiagnosisController@store`

Setelah `$result = $this->fuzzyService->diagnose($inputSymptoms)` selesai, controller membedakan **3 skenario**:

| Kondisi | Perilaku Sistem |
| :--- | :--- |
| **1. Ada gejala dipilih (`$hasSymptoms === true`), tetapi `$result['penyakit_id'] === null`** | **Ditolak.** Data **tidak disimpan** ke database. Pengguna diarahkan kembali (`redirect()->back()->withInput()`) dengan pesan error: *"Gejala tidak valid, silahkan masukkan ulang gejala. Gejala yang Anda pilih tidak merujuk pada suatu penyakit."* |
| **2. Semua gejala bernilai `Tidak ada gejala` (`$hasSymptoms === false`) dan `$result['penyakit_id'] === null`** | **Disimpan sebagai Sehat.** Tabel `diagnosis` diisi `hasil = 'Tanaman Sehat / Tidak Terdeteksi Penyakit'`, `penyakit_id = null`, `nilai_crisp = 0.0`. Riwayat disimpan tanpa persentase. |
| **3. Terdeteksi penyakit (`$result['penyakit_id'] !== null`)** | **Disimpan sebagai Penyakit Terdeteksi.** Tabel `diagnosis` menyimpan hasil, `penyakit_id`, `nilai_crisp`, dan `data_gejala`. Tabel `riwayat_diagnosis` menyimpan ringkasan hasil berformat `"{nama_penyakit} ({nilai_crisp}%)"`. |

---

## 6. Katalog Basis Pengetahuan Pakar (Sesuai `DatabaseSeeder.php`)

### 6.1 Katalog 6 Penyakit (`penyakit`) & Pemetaan Relasi (`gejala_penyakit`, `penyakit_obat`)

| Kode | Nama Penyakit | Gejala Terkait (`gejala_penyakit`) | Obat / Penanganan (`penyakit_obat`) |
| :---: | :--- | :---: | :---: |
| **P01** | Hawar Daun Bakteri (Kresek) | `G01`, `G02` | `O01`, `O02` |
| **P02** | Blas (Rice Blast) | `G03`, `G04` | `O03` |
| **P03** | Bercak Daun Coklat (Brown Spot) | `G05`, `G06` | `O04`, `O08` |
| **P04** | Tungro | `G07`, `G10` | `O05` |
| **P05** | Hawar Pelepah Daun (Sheath Blight) | `G08`, `G09` | `O04`, `O06` |
| **P06** | Fusarium / Busuk Bakal Malai (Bakanae) | `G11`, `G12`, `G13` | `O07` |

### 6.2 Katalog 13 Gejala Klinis (`gejala`)

| Kode | Deskripsi Gejala Klinis | Penyakit Terkait |
| :---: | :--- | :---: |
| **G01** | Daun tampak bercak basah memanjang atau menguning dari ujung daun bagian tepi (Kresek) | P01 |
| **G02** | Muncul cairan/eksudat bernanah warna keputihan atau kekuningan pada permukaan daun pagi hari | P01 |
| **G03** | Terdapat bercak berbentuk belah ketupat warna abu-abu di tengah dengan tepi coklat pada helai daun | P02 |
| **G04** | Pangkal malai atau tangkai bulir membusuk berwarna coklat dan mudah patah (Blas leher) | P02 |
| **G05** | Bercak coklat berbentuk oval atau bulat pada helai daun dan kulit bulir padi | P03 |
| **G06** | Tanaman tumbuh kerdil dan jumlah anakan berkurang drastis | P03 |
| **G07** | Daun berubah warna menjadi kuning sampai jingga dimulai dari pucuk ke arah pangkal | P04 |
| **G08** | Terdapat bercak elips warna putih keabu-abuan dengan tepi coklat kemerahan pada pelepah daun | P05 |
| **G09** | Pelepah daun yang terserang mengering dan helai daun di atasnya mati | P05 |
| **G10** | Daun menggulung, layu, dan mengering mendadak seperti tersiram air panas | P04 |
| **G11** | Batang bagian bawah atau pangkal batang membusuk berwarna coklat kehitaman | P06 |
| **G12** | Tanaman mudah rebah dan akar berwarna coklat gelap berbau busuk | P06 |
| **G13** | Pertumbuhan tanaman tidak merata dan bulir padi hampa/kosong | P06 |

### 6.3 Katalog 8 Penanganan & Obat (`obat`)

| Kode | Nama Penanganan / Obat | Deskripsi Singkat | Penyakit Terkait |
| :---: | :--- | :--- | :---: |
| **O01** | Bakterisida | Streptomisin sulfat atau tembaga hidroksida | P01 |
| **O02** | Corynebacterium | Agens hayati pengendali bakteri patogen | P01 |
| **O03** | Fungisida Metil tiofanat / Fosdifen / Kaugamisin | Fungisida sistemik spesifik *Pyricularia oryzae* | P02 |
| **O04** | Fungisida Umum | Berspektrum luas (mancozeb / difenokonazol) | P03, P05 |
| **O05** | Insektisida / Pestisida | Imidakloprid / buprofezin pengendali wereng hijau | P04 |
| **O06** | Manajemen Drainase Air | Pengeringan berselang (*intermittent irrigation*) | P05 |
| **O07** | Pola Tanam Jajar Legowo | Sistem tanam jajar legowo (2:1 atau 4:1) | P06 |
| **O08** | Perlakuan Benih | Seleksi & *seed treatment* fungisida sebelum semai | P03 |

---

## 7. Peta Method & Berkas Kode Sumber

| Berkas | Method / Bagian | Peran dalam Alur Fuzzy |
| :--- | :--- | :--- |
| [`app/Services/FuzzyService.php`](../app/Services/FuzzyService.php) | `mapQualitativeToCrisp()` | Konversi label form ke nilai crisp (`0 / 25 / 50 / 85`) atau angka langsung. |
| [`app/Services/FuzzyService.php`](../app/Services/FuzzyService.php) | `muRingan()`, `muSedang()`, `muBerat()`, `fuzzify()` | Menghitung derajat keanggotaan fuzzy untuk satu nilai crisp input. |
| [`app/Services/FuzzyService.php`](../app/Services/FuzzyService.php) | `evaluateRulesAndAggregate()` | Mengambil `Gejala::all()` dan `Penyakit::with('gejalas')->get()`, lalu menghitung `α` per penyakit dengan operator `MIN`. |
| [`app/Services/FuzzyService.php`](../app/Services/FuzzyService.php) | `defuzzifyDisease()` | Melakukan clipping `MIN`, agregasi `MAX`, dan defuzzifikasi COG pada 8 titik sampel `$samplePoints`. |
| [`app/Services/FuzzyService.php`](../app/Services/FuzzyService.php) | `diagnose()` | Mengorkestrasi evaluasi, defuzzifikasi 6 penyakit, pemilihan pemenang, dan pemuatan relasi `obats`. |
| [`app/Http/Controllers/DiagnosisController.php`](../app/Http/Controllers/DiagnosisController.php) | `store()` | Memvalidasi input, mengecek `$hasSymptoms`, memanggil `diagnose()`, menolak gejala tidak cocok, dan menyimpan hasil. |
| [`app/Http/Controllers/DiagnosisController.php`](../app/Http/Controllers/DiagnosisController.php) | `details()` | Memanggil ulang `diagnose($diagnosis->data_gejala ?? [])` untuk merender tabel breakdown di `diagnosis/details.blade.php`. |
| [`app/Http/Controllers/KnowledgeBaseController.php`](../app/Http/Controllers/KnowledgeBaseController.php) | `storeGejala()`, `storeObat()`, `storePenyakit()` | Menambah data gejala, obat, dan penyakit baru beserta sinkronisasi pivot `gejala_penyakit` & `penyakit_obat` secara dinamis (khusus `admin` & `developer`). |
| [`database/seeders/DatabaseSeeder.php`](../database/seeders/DatabaseSeeder.php) | `run()` | Mengisi data awal 6 penyakit, 13 gejala, 8 obat, tabel pivot `penyakit_obat` & `gejala_penyakit`, serta akun RBAC bawaan. |

---

## 8. Catatan Teknis & Edge Case pada Implementasi Saat Ini

Bagian ini mendokumentasikan perilaku khusus (termasuk *edge case*/bug potensial) yang benar-benar terjadi pada kode sumber saat ini agar tidak terjadi perbedaan antara dokumentasi dan perilaku sistem:

1. **Guard `=== 1.0` pada `evaluateRulesAndAggregate()` (Baris 149–151 `FuzzyService.php`)**:
   ```php
   $aggregated[$pKode]['ringan'] = $minRingan === 1.0 ? 0.0 : $minRingan;
   $aggregated[$pKode]['sedang'] = $minSedang === 1.0 ? 0.0 : $minSedang;
   $aggregated[$pKode]['berat']  = $minBerat === 1.0 ? 0.0 : $minBerat;
   ```
   Karena `muBerat(85.0)` menghasilkan tepat `1.0`, apabila pengguna memilih **Berat (`85.0`) untuk seluruh gejala suatu penyakit** (misalnya `G03 = Berat` dan `G04 = Berat`), maka `$minBerat` bernilai `1.0` dan justru **diubah menjadi `0.0`** oleh kondisi ternary tersebut. Hal yang sama juga terjadi jika semua gejala suatu penyakit bernilai tepat $x = 30$ (`muRingan = 1.0`) atau $x = 45$ (`muSedang = 1.0`). Dampaknya, input seluruh gejala `Berat` untuk satu penyakit akan menghasilkan `nilai_crisp = 0.0` dan ditolak oleh `DiagnosisController@store` dengan pesan *"Gejala tidak valid"*.
2. **Kombinasi `Ringan` + `Sedang` dalam Satu Penyakit**:
   Karena evaluasi `MIN` dijalankan terpisah per kategori (`ringan`, `sedang`, `berat`), memilih `Ringan` ($x=25$) pada satu gejala dan `Sedang` ($x=50$) pada gejala lain milik penyakit yang sama menghasilkan $\alpha_{\text{ringan}} = \alpha_{\text{sedang}} = \alpha_{\text{berat}} = 0.0$, sehingga diagnosis untuk penyakit tersebut juga tidak aktif dan akan ditolak oleh validasi controller.
3. **Keterangan "18 Rule Base" di UI vs Implementasi Dinamis**:
   Teks tampilan pada `home.blade.php`, `form.blade.php`, dan `layouts/app.blade.php` masih menyebut *"18 Rule Base Mamdani"* (3 tingkat intensitas $\times$ 6 kelas penyakit awal secara konseptual), sedangkan implementasi aktual di `FuzzyService.php` mengekstrak aturan secara dinamis dari tabel pivot `gejala_penyakit` (jumlah penyakit dan gejala dapat bertambah melalui panel `/admin/basis-pengetahuan` oleh `admin` dan `developer`).
