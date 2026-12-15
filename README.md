# Sistem Pakar Deteksi Penyakit Padi (Fuzzy Mamdani)

[![Laravel 13](https://img.shields.io/badge/Laravel-13.x-FF2D20?style=flat-square&logo=laravel&logoColor=white)](https://laravel.com)
[![PHP 8.3+](https://img.shields.io/badge/PHP-8.3+-777BB4?style=flat-square&logo=php&logoColor=white)](https://php.net)
[![MySQL](https://img.shields.io/badge/MySQL-Database-4479A1?style=flat-square&logo=mysql&logoColor=white)](https://www.mysql.com)
[![Tailwind CSS v4](https://img.shields.io/badge/Tailwind_CSS-v4.0-38B2AC?style=flat-square&logo=tailwind-css&logoColor=white)](https://tailwindcss.com)
[![Fuzzy Mamdani](https://img.shields.io/badge/AI_Engine-Fuzzy_Mamdani-9fe870?style=flat-square&labelColor=0e0f0c)](docs/fuzzy_documentation.md)

**Sistem Pakar Deteksi Penyakit Padi (PadiCheck AI)** adalah aplikasi web sistem pakar (*expert system*) berbasis **Logika Fuzzy Metode Mamdani (*Max-Min Inference*)** untuk mendeteksi dini penyakit tanaman padi dan memberikan rekomendasi penanganan yang tepat bagi petani.

---

## ✨ Keunggulan & Fitur Utama

### 1. 🔬 Algoritma Logika Fuzzy Mamdani Dinamis
Memanfaatkan arsitektur **Dynamic Rule Base** (*Data-Driven Engine*) berbasis relasi tabel `gejala_penyakit` di database. Kalkulasi berjalan melalui 4 tahap:
- **Fuzzifikasi:** Pemetaan input gejala kualitatif (*Tidak ada gejala* `0`, *Ringan* `25`, *Sedang* `50`, *Berat* `85`) ke dalam kurva keanggotaan segitiga (`Ringan`, `Sedang`) dan bahu kanan (`Berat`).
- **Evaluasi Aturan Dinamis:** Evaluasi relasi Penyakit dan Gejala dari basis data menggunakan operator logika `MIN` ($\wedge$) secara ketat per kategori intensitas.
- **Agregasi & Defuzzifikasi (*Center of Gravity / COG*):** Penggabungan area terpotong (*clipped membership*) menggunakan operator `MAX` ($\vee$) dan perhitungan titik pusat massa pada 8 sampel diskrit $z = [35, 40, 45, 50, 55, 60, 70, 80]$ untuk menghasilkan skor persentase kepastian (`0.0% - 100.0%`).

### 2. 🌾 6 Target Penyakit Utama Padi
1. **Hawar Daun Bakteri / Kresek (`P01`)** — *Xanthomonas oryzae pv. oryzae* (`G01`, `G02`)
2. **Blas / Rice Blast (`P02`)** — *Pyricularia oryzae* (`G03`, `G04`)
3. **Bercak Daun Coklat / Brown Spot (`P03`)** — *Bipolaris oryzae* (`G05`, `G06`)
4. **Tungro (`P04`)** — Virus kompleks RTBV/RTSV via wereng hijau (`G07`, `G10`)
5. **Hawar Pelepah Daun / Sheath Blight (`P05`)** — *Rhizoctonia solani* (`G08`, `G09`)
6. **Fusarium / Busuk Bakal Malai / Bakanae (`P06`)** — *Fusarium moniliforme* (`G11`, `G12`, `G13`)

### 3. 🩺 Rekomendasi Penanganan & Cetak Laporan
Menampilkan rekomendasi penanganan spesifik sesuai penyakit terdeteksi (seperti Bakterisida, Agens Hayati *Corynebacterium*, Fungisida spesifik/umum, Insektisida vektor, Manajemen Drainase Air, Pola Tanam Jajar Legowo, hingga Perlakuan Benih), dilengkapi tombol **Cetak / Simpan Laporan PDF** (`window.print()`).

### 4. 👤 Konsultasi Cepat & Manajemen Riwayat Terpadu
Pengguna (petani) dapat langsung berkonsultasi **tanpa perlu login** sebagai **Petani Tamu (Guest)** atau mengisi/memilih **Nama Petani** dengan fitur autocomplete (`<datalist>`). Seluruh riwayat konsultasi tersimpan dengan paginasi (15 data per halaman), sedangkan aksi **hapus riwayat satuan maupun hapus semua** dibatasi khusus untuk peran **Developer**.

### 5. 🔐 Autentikasi Login & RBAC (Role-Based Access Control)
Sistem menerapkan kontrol akses tiga tingkat berbasis native Laravel:
- **Petani / Tamu (Tanpa Login):** Beranda, form diagnosis, hasil, rincian fuzzy, dan melihat riwayat.
- **Admin / Pakar (`admin`):** Login melalui `/login` untuk mengakses panel `/admin/basis-pengetahuan` dan menambahkan data **Gejala**, **Obat**, serta **Penyakit** beserta pemetaan relasi gejala dan obatnya.
- **Developer (`developer`):** Memiliki seluruh hak akses `admin`, ditambah hak untuk **menghapus riwayat diagnosis** (satuan maupun hapus semua).

### 6. 🛡️ Validasi Gejala Ketat
Jika seluruh gejala diisi *Tidak ada gejala*, sistem menyimpulkan **"Tanaman Sehat / Tidak Terdeteksi Penyakit"**. Namun jika pengguna memilih gejala tetapi kombinasinya tidak merujuk pada penyakit mana pun, sistem menolak penyimpanan dan menampilkan notifikasi error validasi agar pengguna mengisi ulang gejala.

### 7. 🎨 Antarmuka Modern (*Wise Design System*)
Menggunakan pendekatan **Server-Side Rendering (SSR)** berbasis **Laravel Blade** dan **Tailwind CSS v4** (dengan fallback CDN jika build Vite belum dijalankan), berpalet hijau lime `#9fe870`, dark `#0e0f0c`, dan sage canvas `#e8ebe6`.

### 8. 📊 Transparansi AI pada Halaman Rincian Diagnosis
Halaman hasil utama difokuskan pada diagnosis dan rekomendasi obat, sementara transparansi algoritma tersedia di halaman terpisah **Rincian Diagnosis** (`/diagnosis/hasil/{id}/rincian`) yang menampilkan skor Crisp COG, tabel *breakdown* nilai $\alpha$ (`Ringan`, `Sedang`, `Berat`) untuk seluruh kelas penyakit, serta log lengkap input gejala pengguna.

---

## 🛠️ Tech Stack & Persyaratan Sistem

- **Backend:** Laravel `^13.8` (PHP `^8.3`)
- **Frontend:** Laravel Blade, Tailwind CSS `^4.0`, Vite `^8.0` (`laravel-vite-plugin`), Vanilla JavaScript
- **Database:** MySQL (konfigurasi aktif `.env`), dengan SQLite sebagai default fallback dan SQLite `:memory:` untuk pengujian PHPUnit
- **Prasyarat Lokal:**
  - PHP `>= 8.3`
  - Composer `2.x`
  - Node.js & npm (untuk kompilasi aset Vite & Tailwind CSS v4)
  - MySQL / MariaDB (misalnya via XAMPP/Laragon) atau SQLite

---

## 🚀 Panduan Instalasi & Pengoperasian

### Opsi 1: Instalasi Langkah demi Langkah

#### 1. Kloning Repositori
```bash
git clone <url-repositori>
cd deteksi-penyakit-padi
```

#### 2. Install Dependensi
```bash
composer install
npm install
```

#### 3. Konfigurasi Environment (`.env`)
Salin `.env.example` menjadi `.env`, lalu buat application key:
```bash
copy .env.example .env
php artisan key:generate
```
Atur koneksi database MySQL pada berkas `.env`:
```ini
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=deteksi_penyakit_padi
DB_USERNAME=root
DB_PASSWORD=
```

#### 4. Migrasi & Seeding Basis Pengetahuan & Akun RBAC
Pastikan database `deteksi_penyakit_padi` sudah dibuat di MySQL, lalu jalankan:
```bash
php artisan migrate:fresh --seed
```
*(Membuat seluruh skema tabel, mengisi 6 penyakit, 13 gejala, 8 obat, relasi `gejala_penyakit` & `penyakit_obat`, serta 2 akun RBAC bawaan.)*

**Akun Bawaan Hasil Seeder (Login di `/login`):**
| Peran | Username | Password | Hak Akses |
| :--- | :--- | :--- | :--- |
| **Admin (Pakar)** | `admin` | `admin123` | Tambah Gejala, Obat, dan Penyakit (+ relasi) |
| **Developer** | `developer` | `developer123` | Semua akses Admin + Hapus Riwayat Diagnosis |

#### 5. Kompilasi Aset Frontend
```bash
npm run build
# Untuk pengembangan dengan Hot Module Replacement (HMR):
npm run dev
```

#### 6. Jalankan Server Aplikasi
```bash
php artisan serve
```
Buka peramban dan akses **`http://127.0.0.1:8000`**.

### Opsi 2: Script Cepat via Composer
Proyek juga menyediakan script bawaan pada [`composer.json`](composer.json):
```bash
# Setup awal (install dependensi, .env, key, migrate, build aset)
composer setup

# Menjalankan server Laravel, queue listener, log Pail, dan Vite dev server bersamaan
composer dev
```

### Opsi 3: Menjalankan Secara Lokal via Docker Compose
Pastikan runtime Docker (misalnya Kiri atau Docker Desktop) sedang aktif, lalu jalankan:
```bash
# Build image dan nyalakan container app (PHP 8.4 + Apache) & db (MySQL 8.0)
docker compose up -d --build
```
- Aplikasi otomatis menjalankan migrasi dan seeder, lalu dapat diakses di **`http://localhost:8000`**.
- MySQL container diekspos pada port **`3307`** agar tidak bentrok dengan MySQL/XAMPP lokal di port `3306`.
- Perintah pengelolaan lainnya:
```bash
# Melihat status & log container
docker compose ps
docker compose logs -f app

# Menghentikan container (data database tetap aman pada volume mysql_data)
docker compose down

# Menghentikan container sekaligus menghapus volume database (reset total)
docker compose down -v
```

---

## 🧪 Pengujian Otomatis

Pengujian menggunakan **PHPUnit `^12.5`** dengan database terisolasi **SQLite `:memory:`** (dikonfigurasi di [`phpunit.xml`](phpunit.xml)):

```bash
composer test
# atau
php artisan test
```

Suite pengujian berada di:
- [`tests/Feature/RbacAuthTest.php`](tests/Feature/RbacAuthTest.php) — pengujian autentikasi login/logout, penolakan login petani, kelola basis pengetahuan (`admin` & `developer`), serta pembatasan hapus riwayat khusus `developer`.
- [`tests/Feature/FuzzyServiceTest.php`](tests/Feature/FuzzyServiceTest.php) — pengujian pemetaan nilai crisp, kurva fuzzifikasi, dan inferensi diagnosis.
- [`tests/Feature/DiagnosisControllerTest.php`](tests/Feature/DiagnosisControllerTest.php) — pengujian alur endpoint beranda, form, simpan diagnosis, hasil, dan riwayat.

---

## 📂 Struktur Folder & Berkas Utama

```text
deteksi-penyakit-padi/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── AuthController.php        # Login & logout pengelola (admin & developer)
│   │   │   ├── DiagnosisController.php   # Beranda, form, proses fuzzy, hasil, rincian, riwayat & hapus
│   │   │   └── KnowledgeBaseController.php # Kelola tambah gejala, obat, & penyakit (+ pivot)
│   │   └── Middleware/
│   │       └── EnsureUserHasRole.php     # Middleware RBAC berbasis kolom users.role
│   ├── Models/
│   │   ├── Diagnosis.php                 # Model hasil diagnosis & JSON data_gejala
│   │   ├── Gejala.php                    # Model gejala klinis
│   │   ├── Obat.php                      # Model rekomendasi penanganan/obat
│   │   ├── Penyakit.php                  # Model penyakit padi
│   │   ├── RiwayatDiagnosis.php          # Model riwayat konsultasi
│   │   └── User.php                      # Model akun RBAC & profil petani (+ helper role)
│   └── Services/
│       └── FuzzyService.php              # Core Engine Logika Fuzzy Mamdani (Max-Min + COG)
├── database/
│   ├── migrations/                       # 11 berkas migrasi (skema relasional, RBAC, & infrastruktur)
│   └── seeders/
│       └── DatabaseSeeder.php            # Seeder 6 penyakit, 13 gejala, 8 obat, pivot & akun RBAC
├── resources/
│   ├── css/app.css                       # Entry Tailwind CSS v4 & token desain
│   ├── js/app.js                         # Entry JS Vite
│   └── views/
│       ├── layouts/app.blade.php         # Master layout (navbar RBAC, flash alert, footer)
│       ├── home.blade.php                # Halaman beranda
│       ├── auth/
│       │   └── login.blade.php           # Halaman login Admin (Pakar) & Developer
│       ├── admin/
│       │   └── knowledge-base.blade.php  # Panel kelola basis pengetahuan (Gejala, Obat, Penyakit)
│       └── diagnosis/
│           ├── form.blade.php            # Form konsultasi identitas & gejala dinamis
│           ├── result.blade.php          # Halaman hasil utama & rekomendasi obat
│           ├── details.blade.php         # Halaman rincian skor COG, breakdown fuzzy, & log gejala
│           └── history.blade.php         # Halaman daftar riwayat & aksi hapus (khusus developer)
├── routes/
│   └── web.php                           # Definisi rute publik, autentikasi, admin, & developer
├── docker/
│   └── entrypoint.sh                     # Script startup otomatis migrasi & seeder container
├── Dockerfile                            # Multi-stage build (Composer, Node/Vite, PHP 8.4 + Apache)
├── docker-compose.yml                    # Orkestrasi lokal service app (port 8000) & MySQL 8.0 (port 3307)
└── tests/Feature/                        # Suite pengujian PHPUnit (termasuk RbacAuthTest)
```

---

## 📚 Dokumentasi Teknis Lengkap

Seluruh alur sistem telah didokumentasikan secara terpisah pada direktori `docs/`:

| Dokumen | Cakupan Pembahasan |
| :--- | :--- |
| **[`docs/frontend_documentation.md`](docs/frontend_documentation.md)** | Arsitektur SSR Blade, alur navigasi tiap halaman (termasuk login & panel basis pengetahuan), kontrol tampilan RBAC, interaksi JavaScript, dan build Vite + Tailwind CSS v4. |
| **[`docs/backend_documentation.md`](docs/backend_documentation.md)** | Siklus request HTTP, sistem autentikasi & RBAC (`EnsureUserHasRole`, `AuthController`, `KnowledgeBaseController`), `DiagnosisController`, integrasi `FuzzyService`, dan Eloquent ORM. |
| **[`docs/database_documentation.md`](docs/database_documentation.md)** | Konfigurasi MySQL & SQLite, 11 migrasi (termasuk kolom `users.role`), ERD, kamus data lengkap, *seeding* data pakar & akun RBAC, serta *query lifecycle* per fitur. |
| **[`docs/fuzzy_documentation.md`](docs/fuzzy_documentation.md)** | Rumus matematis Fuzzifikasi, Dynamic Rule Base (`gejala_penyakit`) & pembaruan dinamis via panel pakar, Defuzzifikasi COG (8 titik sampel), contoh perhitungan numerik, dan katalog basis pengetahuan. |

---

## 🌾 Dedikasi

Dikembangkan untuk mendukung digitalisasi pertanian dan ketahanan pangan Indonesia menggunakan **Laravel 13** dan **Logika Fuzzy Mamdani**.
