# Sistem Pakar Deteksi Penyakit Padi (Fuzzy Mamdani)

[![Laravel 12](https://img.shields.io/badge/Laravel-12.x-FF2D20?style=flat-square&logo=laravel&logoColor=white)](https://laravel.com)
[![PHP 8.5](https://img.shields.io/badge/PHP-8.5+-777BB4?style=flat-square&logo=php&logoColor=white)](https://php.net)
[![MySQL](https://img.shields.io/badge/MySQL-Database-4479A1?style=flat-square&logo=mysql&logoColor=white)](https://www.mysql.com)
[![Tailwind CSS v4](https://img.shields.io/badge/Tailwind_CSS-v4.0-38B2AC?style=flat-square&logo=tailwind-css&logoColor=white)](https://tailwindcss.com)
[![Fuzzy Mamdani](https://img.shields.io/badge/AI_Engine-Fuzzy_Mamdani-9fe870?style=flat-square&labelColor=0e0f0c)](docs/Dokumentasi_Algoritma_Fuzzy_Mamdani.md)

**Sistem Pakar Deteksi Penyakit Padi** adalah aplikasi web sistem pakar (*expert system*) cerdas berbantuan kecerdasan buatan berbasis **Logika Fuzzy Metode Mamdani (*Max-Min Inference*)** untuk mendeteksi dini penyakit yang menyerang tanaman padi dan memberikan rekomendasi penanganan akurat bagi petani Indonesia.

---

## ✨ Keunggulan & Fitur Utama

### 1. 🔬 Algoritma Presisi Logika Fuzzy Mamdani Dinamis
Sistem tidak sekadar mencocokkan gejala secara kaku, melainkan melakukan kalkulasi matematis derajat keparahan pada setiap petakan sawah. Memanfaatkan arsitektur **Dynamic Rule Base** (*Data-Driven Engine*), sistem tidak lagi menggunakan aturan *hard-code* sehingga penambahan penyakit dan gejala baru dapat langsung dikenali. Kalkulasi berjalan melalui 4 tahap:
- **Fuzzifikasi:** Pemetaan input gejala kualitatif (*Tidak Ada* `0`, *Ringan* `25`, *Sedang* `50`, *Berat* `85`) ke dalam kurva keanggotaan trapesium & segitiga.
- **Basis Aturan Dinamis:** Evaluasi secara dinamis antara relasi Penyakit dan Gejala dari database menggunakan operator logika `MIN` ($\wedge$).
- **Agregasi Output:** Penggabungan area fuzzy per penyakit menggunakan operator `MAX` ($\vee$).
- **Defuzzifikasi (*Center of Gravity / COG*):** Perhitungan titik pusat massa pada sampel diskrit $z = [35, 40, 45, 50, 55, 60, 70, 80]$ untuk menghasilkan skor persentase kepastian diagnosis (`0.0% - 100.0%`).

### 2. 🌾 6 Target Penyakit Utama Padi (Dapat Ditambah)
1. **Hawar Daun Bakteri / Kresek (`P01`)** (*Xanthomonas oryzae pv. oryzae*)
2. **Blas / Rice Blast (`P02`)** (*Pyricularia oryzae*)
3. **Bercak Daun Coklat / Brown Spot (`P03`)** (*Bipolaris oryzae*)
4. **Tungro (`P04`)** (*RTBV / RTSV via vektor Wereng Hijau*)
5. **Hawar Pelepah Daun / Sheath Blight (`P05`)** (*Rhizoctonia solani*)
6. **Fusarium / Busuk Bakal Malai / Bakanae (`P06`)** (*Fusarium moniliforme*)

### 3. 🩺 Gejala Klinis & Rekomendasi Penanganan
Menampilkan anjuran tindakan medis maupun kultur teknis sesuai penyakit yang terdeteksi (seperti aplikasi Bakterisida, Fungisida Metil Tiofanat, hingga Pola Tanam Jajar Legowo dan Manajemen Drainase Air).

### 4. 👤 Konsultasi Cepat & Manajemen Riwayat Terpadu
Pengguna dapat langsung mendiagnosa sebagai **Petani Tamu (Guest)** atau memilih **Nama Petani** dari daftar otomatis (tanpa proses registrasi rumit). Seluruh rekam jejak konsultasi disimpan dengan rapi dan dilengkapi fitur untuk **menghapus riwayat (secara individual maupun massal)**.

### 5. 🛡️ Validasi Gejala Ketat (*Strict Inference & Rollback*)
Sistem pakar menggunakan evaluasi logika `AND` yang ketat pada himpunan gejala. Jika pengguna memasukkan gejala acak yang tidak memenuhi prasyarat kombinasi penyakit, sistem akan otomatis membatalkan proses (*rollback*) dan memunculkan notifikasi error edukatif. Sebaliknya, jika tidak ada gejala yang dipilih, sistem menyimpulkan tanaman dalam keadaan "Sehat".

### 6. 🎨 Desain Modern (*Wise Design System*)
Antarmuka berdesain *magazine-style* bernuansa hijau lime `#9fe870`, dark slate `#0e0f0c`, dan kartu berborder-radius besar (`rounded-[24px]` - `rounded-[32px]`) yang responsif di komputer maupun ponsel.

### 7. 📊 Transparansi AI & Pemisahan Rincian
Menyajikan antarmuka hasil diagnosis yang bersih dan fokus pada tindakan. Untuk transparansi algoritma, tersedia halaman khusus **Rincian Diagnosis** yang menampilkan tabel *breakdown* nilai keanggotaan $\alpha$, skor COG untuk seluruh penyakit, serta riwayat lengkap input gejala pengguna.

---

## 🛠️ Persyaratan Sistem

- **PHP:** Versi 8.2 atau lebih baru (Diuji pada PHP 8.5+)
- **Composer:** Versi 2.x
- **Node.js & npm:** Versi 18.x atau lebih baru
- **Database Server:** MySQL 8.0+ atau MariaDB 10.4+ (misalnya via XAMPP)

---

## 🚀 Panduan Instalasi & Pengoperasian

### Step 1: Kloning Repositori
```bash
git clone https://github.com/username/deteksi-penyakit-padi.git
cd deteksi-penyakit-padi
```

### Step 2: Install Dependensi
```bash
composer install
npm install
```

### Step 3: Konfigurasi Environment (`.env`)
Salin berkas contoh `.env` lalu buat kunci aplikasi:
```bash
copy .env.example .env
php artisan key:generate
```
Atur koneksi database MySQL pada berkas `.env` Anda:
```ini
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=deteksi_penyakit_padi
DB_USERNAME=root
DB_PASSWORD=
```

### Step 4: Migrasi & Seeder Basis Pengetahuan Pakar
Buat database `deteksi_penyakit_padi` di phpMyAdmin/MySQL Anda, lalu jalankan perintah:
```bash
php artisan migrate:fresh --seed
```
*(Perintah ini akan membuat skema database lengkap dan mengisinya dengan 6 penyakit, 13 gejala, 8 obat, dan mapping relasinya).*

### Step 5: Kompilasi Aset Frontend (Tailwind CSS v4)
```bash
npm run build
# Jika menggunakan PowerShell Windows dan terjadi kendala policy, gunakan: npm.cmd run build
```

### Step 6: Jalankan Server Lokal Laravel
```bash
php artisan serve
```
🌐 Buka peramban web dan akses: **`http://localhost:8000`**

---

## 🧪 Pengujian Otomatis (*Automated Testing*)

Sistem telah dilengkapi dengan automated unit & feature test menggunakan **PHPUnit** untuk memverifikasi akurasi matematis Fuzzy Mamdani dan alur web secara keseluruhan:

```bash
php artisan test
```

*Output pengujian:*
```text
PASS  Tests\Feature\DiagnosisControllerTest
PASS  Tests\Feature\ExampleTest
PASS  Tests\Feature\FuzzyServiceTest

Tests:    10 passed (40 assertions)
Duration: ~2.2s
```

---

## 📂 Struktur Folder & Berkas Utama

```text
deteksi-penyakit-padi/
├── app/
│   ├── Http/Controllers/
│   │   └── DiagnosisController.php   # Controller alur form, hitung fuzzy, hasil, & riwayat
│   ├── Models/
│   │   ├── Penyakit.php, Gejala.php, Obat.php, Diagnosis.php, RiwayatDiagnosis.php
│   └── Services/
│       └── FuzzyService.php          # Core Engine AI Logika Fuzzy Mamdani (4 Tahapan)
├── database/
│   ├── migrations/                   # Skema tabel relasional
│   └── seeders/
│       └── DatabaseSeeder.php        # Injeksi katalog penyakit P01-P06 & gejala G01-G13
├── docs/
│   └── Dokumentasi_Algoritma_Fuzzy_Mamdani.md # Dokumentasi ilmiah & matematis algoritma
├── resources/
│   ├── css/app.css                   # Konfigurasi Tailwind CSS v4 & Wise Design tokens
│   └── views/
│       ├── layouts/app.blade.php     # Layout utama bergaya Wise dengan Navbar & Footer
│       ├── home.blade.php            # Landing Page modern
│       └── diagnosis/
│           ├── form.blade.php        # Form interaktif dengan segmented pills
│           ├── result.blade.php      # Halaman hasil, rekomendasi obat, & breakdown fuzzy
│           └── history.blade.php     # Halaman riwayat & laporan konsultasi
└── tests/Feature/                    # Automated testing suite
```

---

## 📚 Dokumentasi Ilmiah Algoritma

Untuk mempelajari detail penjelasan matematis, fungsi keanggotaan trapesium/segitiga, tabel 18 basis pengetahuan pakar (`R01 - R18`), serta pembuktian rumus *Center of Gravity*, silakan baca dokumentasi resmi pada folder `docs`:

👉 **[docs/Dokumentasi_Algoritma_Fuzzy_Mamdani.md](docs/Dokumentasi_Algoritma_Fuzzy_Mamdani.md)**

---

## 🌾 Lisensi & Dedikasi

Dikembangkan untuk mendukung digitalisasi pertanian dan ketahanan pangan Indonesia.  
Dibuat dengan ♥ menggunakan **Laravel 12** dan **Logika Fuzzy Mamdani**.
