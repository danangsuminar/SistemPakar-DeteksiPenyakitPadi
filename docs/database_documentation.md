# Dokumentasi Alur Database — Sistem Pakar Deteksi Penyakit Padi (PadiCheck AI)

Dokumen ini menjelaskan secara lengkap arsitektur basis data, konfigurasi koneksi, urutan migrasi, skema tabel (kamus data), relasi antar entitas, alur *seeding* (termasuk akun RBAC), serta siklus operasi baca/tulis/hapus (*query lifecycle*) yang berjalan pada sistem `deteksi-penyakit-padi`.

---

## 1. Konfigurasi & Lingkungan Basis Data

Sistem mendukung tiga mode koneksi basis data melalui [`config/database.php`](../config/database.php), `.env`, dan [`phpunit.xml`](../phpunit.xml):

| Mode Lingkungan | Driver (`DB_CONNECTION`) | Target Database | Pengaturan Utama |
| :--- | :---: | :--- | :--- |
| **Pengembangan Lokal Aktif (`.env`)** | `mysql` | `127.0.0.1:3306` / `deteksi_penyakit_padi` | `charset: utf8mb4`, `collation: utf8mb4_unicode_ci`, `strict: true` |
| **Default / Fallback (`config/database.php` & `.env.example`)** | `sqlite` | `database/database.sqlite` | `foreign_key_constraints: true`, `transaction_mode: DEFERRED` |
| **Pengujian Otomatis (`phpunit.xml`)** | `sqlite` | `:memory:` | Di-reset tiap test via trait `RefreshDatabase` |

Selain data aplikasi utama, konfigurasi default Laravel pada proyek ini juga memanfaatkan basis data untuk subsistem berikut:
- **Session**: `SESSION_DRIVER=database` → tabel `sessions` (menyimpan sesi login RBAC, token CSRF, dan flash message)
- **Cache**: `CACHE_STORE=database` (pada `.env.example`) → tabel `cache`, `cache_locks`
- **Queue**: `QUEUE_CONNECTION=database` (pada `.env.example`) → tabel `jobs`, `job_batches`, `failed_jobs`

---

## 2. Alur Inisialisasi Skema (Migrasi & Seeding)

```mermaid
flowchart TD
    M0["php artisan migrate"] --> M1["1. Tabel Infrastruktur & Users: users, password_reset_tokens, sessions, cache, jobs"]
    M1 --> M2["2. Tabel Master Pengetahuan: penyakit, gejala, obat"]
    M2 --> M3["3. Tabel Pivot & Transaksi: penyakit_obat, diagnosis, riwayat_diagnosis, gejala_penyakit"]
    M3 --> M4["4. Migrasi RBAC: Tambah kolom role (index, default petani) ke tabel users"]
    M4 --> S0["php artisan db:seed (DatabaseSeeder)"]
    S0 --> S1["Seed Master (updateOrCreate by kode): 6 Penyakit, 13 Gejala, 8 Obat"]
    S1 --> S2["Sinkronisasi Pivot (sync): 9 relasi penyakit_obat & 13 relasi gejala_penyakit"]
    S2 --> S3["Seed Akun RBAC (updateOrCreate by username): admin & developer"]
    S3 --> READY["Database Siap Digunakan oleh Aplikasi, RBAC, & FuzzyService"]
```

### Urutan Eksekusi 11 Berkas Migrasi

Urutan timestamp pada `database/migrations/` menjaga agar tabel induk selalu dibuat sebelum tabel yang mereferensikannya melalui *Foreign Key* maupun migrasi perubahan kolom:

| Urutan | Berkas Migrasi | Tabel yang Dibuat / Diubah | Ketergantungan FK / Skema |
| :---: | :--- | :--- | :--- |
| 1 | `0001_01_01_000000_create_users_table.php` | `users`, `password_reset_tokens`, `sessions` | — |
| 2 | `0001_01_01_000001_create_cache_table.php` | `cache`, `cache_locks` | — |
| 3 | `0001_01_01_000002_create_jobs_table.php` | `jobs`, `job_batches`, `failed_jobs` | — |
| 4 | `2026_07_17_073658_create_penyakit_table.php` | `penyakit` | — |
| 5 | `2026_07_17_073659_create_gejala_table.php` | `gejala` | — |
| 6 | `2026_07_17_073700_create_obat_table.php` | `obat` | — |
| 7 | `2026_07_17_073701_create_penyakit_obat_table.php` | `penyakit_obat` | `penyakit`, `obat` |
| 8 | `2026_07_17_073702_create_diagnosis_table.php` | `diagnosis` | `penyakit` |
| 9 | `2026_07_17_073703_create_riwayat_diagnosis_table.php` | `riwayat_diagnosis` | `users`, `diagnosis` |
| 10 | `2026_08_06_143554_create_gejala_penyakit_table.php` | `gejala_penyakit` | `penyakit`, `gejala` |
| 11 | `2026_12_13_000000_add_role_to_users_table.php` | *Alter* `users` (+ kolom `role` + indeks) | `users` |

---

## 3. Entity Relationship Diagram (ERD) & Integritas Referensial

### Diagram Relasi Tabel Domain

```mermaid
erDiagram
    penyakit ||--o{ gejala_penyakit : "aturan gejala"
    gejala ||--o{ gejala_penyakit : "milik penyakit"
    penyakit ||--o{ penyakit_obat : "rekomendasi obat"
    obat ||--o{ penyakit_obat : "untuk penyakit"
    penyakit ||--o{ diagnosis : "penyakit_id"
    diagnosis ||--o| riwayat_diagnosis : "id_diagnosis"
    users ||--o{ riwayat_diagnosis : "id_petani"

    penyakit {
        bigint id PK
        string kode UK
        string nama
        text deskripsi
        timestamp created_at
        timestamp updated_at
    }

    gejala {
        bigint id PK
        string kode UK
        text deskripsi
        timestamp created_at
        timestamp updated_at
    }

    obat {
        bigint id PK
        string kode UK
        string nama
        text deskripsi
        timestamp created_at
        timestamp updated_at
    }

    gejala_penyakit {
        bigint id PK
        bigint penyakit_id FK
        bigint gejala_id FK
        timestamp created_at
        timestamp updated_at
    }

    penyakit_obat {
        bigint id PK
        bigint penyakit_id FK
        bigint obat_id FK
        timestamp created_at
        timestamp updated_at
    }

    diagnosis {
        bigint id PK
        date tanggal
        text hasil
        bigint penyakit_id FK
        float nilai_crisp
        json data_gejala
        timestamp created_at
        timestamp updated_at
    }

    riwayat_diagnosis {
        bigint id PK
        date tanggal
        text hasil
        bigint id_petani FK
        string nama_petani
        bigint id_diagnosis FK
        timestamp created_at
        timestamp updated_at
    }

    users {
        bigint id PK
        string username UK
        string role
        string nama
        string name
        string email UK
        text alamat
        timestamp email_verified_at
        string password
        string remember_token
        timestamp created_at
        timestamp updated_at
    }
```

### Matriks Foreign Key & Perilaku Penghapusan (`ON DELETE`)

| Tabel Anak | Kolom FK | Referensi Induk | Aksi `ON DELETE` | Dampak Saat Baris Induk Dihapus |
| :--- | :--- | :--- | :---: | :--- |
| `gejala_penyakit` | `penyakit_id` | `penyakit.id` | `CASCADE` | Relasi aturan gejala untuk penyakit terkait ikut terhapus otomatis. |
| `gejala_penyakit` | `gejala_id` | `gejala.id` | `CASCADE` | Relasi aturan yang memakai gejala terkait ikut terhapus otomatis. |
| `penyakit_obat` | `penyakit_id` | `penyakit.id` | `CASCADE` | Pemetaan rekomendasi obat penyakit terkait ikut terhapus otomatis. |
| `penyakit_obat` | `obat_id` | `obat.id` | `CASCADE` | Pemetaan obat terkait pada seluruh penyakit ikut terhapus otomatis. |
| `diagnosis` | `penyakit_id` | `penyakit.id` | `SET NULL` | Rekam diagnosis tetap tersimpan (teks `hasil` & `data_gejala` utuh), hanya `penyakit_id` menjadi `NULL`. |
| `riwayat_diagnosis` | `id_petani` | `users.id` | `SET NULL` | Riwayat tetap tersimpan dengan nama snapshot di kolom `nama_petani`, hanya `id_petani` menjadi `NULL`. |
| `riwayat_diagnosis` | `id_diagnosis` | `diagnosis.id` | `CASCADE` | Menghapus satu baris `diagnosis` secara otomatis menghapus baris `riwayat_diagnosis` pasangannya. |

---

## 4. Kamus Data Lengkap (Data Dictionary)

### A. Tabel Master Basis Pengetahuan

#### 1. `penyakit` (Model: `App\Models\Penyakit`)
Menyimpan daftar kelas penyakit padi target (6 kelas awal `P01`–`P06`, dapat ditambah secara dinamis oleh `admin`/`developer` melalui `KnowledgeBaseController`).

| Kolom | Tipe | Constraint | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PK`, `AUTO_INCREMENT` | ID internal penyakit |
| `kode` | `VARCHAR(255)` | `UNIQUE`, `NOT NULL` | Kode penyakit (`P01`, `P02`, ...) — dinormalisasi kapital saat ditambah via panel |
| `nama` | `VARCHAR(255)` | `NOT NULL` | Nama lengkap penyakit |
| `deskripsi` | `TEXT` | `NOT NULL` | Penjelasan patogen & karakteristik penyakit |
| `created_at`, `updated_at` | `TIMESTAMP` | `NULLABLE` | Timestamps Eloquent |

#### 2. `gejala` (Model: `App\Models\Gejala`)
Menyimpan indikator gejala klinis yang ditampilkan pada form konsultasi (13 gejala awal `G01`–`G13`, dapat ditambah secara dinamis oleh `admin`/`developer`).

| Kolom | Tipe | Constraint | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PK`, `AUTO_INCREMENT` | ID internal gejala |
| `kode` | `VARCHAR(255)` | `UNIQUE`, `NOT NULL` | Kode gejala (`G01`, `G02`, ...) — dinormalisasi kapital saat ditambah via panel |
| `deskripsi` | `TEXT` | `NOT NULL` | Deskripsi klinis yang dipilih pengguna di form |
| `created_at`, `updated_at` | `TIMESTAMP` | `NULLABLE` | Timestamps Eloquent |

#### 3. `obat` (Model: `App\Models\Obat`)
Menyimpan katalog rekomendasi obat kimia, agens hayati, maupun tindakan kultur teknis (8 item awal `O01`–`O08`, dapat ditambah secara dinamis oleh `admin`/`developer`).

| Kolom | Tipe | Constraint | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PK`, `AUTO_INCREMENT` | ID internal obat/penanganan |
| `kode` | `VARCHAR(255)` | `UNIQUE`, `NOT NULL` | Kode rekomendasi (`O01`, `O02`, ...) — dinormalisasi kapital saat ditambah via panel |
| `nama` | `VARCHAR(255)` | `NOT NULL` | Nama obat atau metode pengendalian |
| `deskripsi` | `TEXT` | `NOT NULL` | Panduan/bahan aktif penanganan |
| `created_at`, `updated_at` | `TIMESTAMP` | `NULLABLE` | Timestamps Eloquent |

---

### B. Tabel Pivot (Aturan Dinamis & Pemetaan Obat)

#### 4. `gejala_penyakit`
Menjadi sumber **Dynamic Rule Base** bagi `FuzzyService::evaluateRulesAndAggregate()`. Relasi *many-to-many* antara `penyakit` dan `gejala`, diisi oleh `DatabaseSeeder` serta diperbarui saat penambahan penyakit baru di `KnowledgeBaseController@storePenyakit`.

| Kolom | Tipe | Constraint | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PK`, `AUTO_INCREMENT` | ID baris pivot |
| `penyakit_id` | `BIGINT UNSIGNED` | `FK → penyakit.id`, `ON DELETE CASCADE` | Penyakit target |
| `gejala_id` | `BIGINT UNSIGNED` | `FK → gejala.id`, `ON DELETE CASCADE` | Gejala prasyarat penyakit |
| `created_at`, `updated_at` | `TIMESTAMP` | `NULLABLE` | Timestamps |

#### 5. `penyakit_obat`
Menghubungkan setiap penyakit ke satu atau beberapa rekomendasi penanganan.

| Kolom | Tipe | Constraint | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PK`, `AUTO_INCREMENT` | ID baris pivot |
| `penyakit_id` | `BIGINT UNSIGNED` | `FK → penyakit.id`, `ON DELETE CASCADE` | Penyakit target |
| `obat_id` | `BIGINT UNSIGNED` | `FK → obat.id`, `ON DELETE CASCADE` | Obat/tindakan yang direkomendasikan |
| `created_at`, `updated_at` | `TIMESTAMP` | `NULLABLE` | Timestamps |

---

### C. Tabel Transaksional & Pengguna

#### 6. `users` (Model: `App\Models\User`)
Menyimpan dua kategori entitas yang dibedakan melalui kolom terindeks `role`:
- **Akun pengelola yang dapat login**: `role = 'admin'` (Pakar) dan `role = 'developer'`.
- **Profil petani non-login**: `role = 'petani'` (nilai default), dicatat otomatis saat petani memilih mode *"Masukkan / Pilih Nama"* pada form konsultasi dan menjadi sumber saran `<datalist>` (difilter `WHERE role = 'petani'`).

| Kolom | Tipe | Constraint | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PK`, `AUTO_INCREMENT` | ID pengguna / petani |
| `username` | `VARCHAR(255)` | `UNIQUE`, `NULLABLE` | Kunci login (`admin`/`developer`) atau slug nama petani (`Str::slug`) |
| `role` | `VARCHAR(255)` | `NOT NULL`, `DEFAULT 'petani'`, `INDEX` | Peran RBAC: `'petani'`, `'admin'`, atau `'developer'` |
| `nama` | `VARCHAR(255)` | `NOT NULL` | Nama lengkap pengguna / petani |
| `name` | `VARCHAR(255)` | `NULLABLE` | Salinan nama untuk kompatibilitas bawaan Laravel |
| `email` | `VARCHAR(255)` | `UNIQUE`, `NULLABLE` | Email akun RBAC atau email sintetis (`{slug}-{rand}@petani.lokal`) |
| `alamat` | `TEXT` | `NULLABLE` | Alamat (opsional, belum diisi form) |
| `email_verified_at` | `TIMESTAMP` | `NULLABLE` | Kolom bawaan Laravel |
| `password` | `VARCHAR(255)` | `NULLABLE` | Hash password (`hashed` cast) untuk `admin`/`developer`; **`NULL`** untuk `petani` |
| `remember_token` | `VARCHAR(100)` | `NULLABLE` | Token bawaan Laravel |
| `created_at`, `updated_at` | `TIMESTAMP` | `NULLABLE` | Timestamps Eloquent |

#### 7. `diagnosis` (Model: `App\Models\Diagnosis`)
Menyimpan hasil akhir setiap proses diagnosis yang lolos validasi beserta payload input gejala mentah dalam format JSON.

| Kolom | Tipe | Constraint | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PK`, `AUTO_INCREMENT` | ID diagnosis (dipakai di URL `/diagnosis/hasil/{id}`) |
| `tanggal` | `DATE` | `NOT NULL` | Tanggal konsultasi (`YYYY-MM-DD`, cast `date`) |
| `hasil` | `TEXT` | `NOT NULL` | Nama penyakit pemenang atau `'Tanaman Sehat / Tidak Terdeteksi Penyakit'` |
| `penyakit_id` | `BIGINT UNSIGNED` | `NULLABLE`, `FK → penyakit.id`, `ON DELETE SET NULL` | ID penyakit terdeteksi (`NULL` bila tanaman sehat) |
| `nilai_crisp` | `FLOAT` | `NULLABLE` | Skor kepastian COG pemenang (`0.0` s.d. `100.0`) |
| `data_gejala` | `JSON` | `NULLABLE` | Snapshot seluruh input gejala dari form (cast `array`) |
| `created_at`, `updated_at` | `TIMESTAMP` | `NULLABLE` | Timestamps Eloquent |

**Contoh isi kolom JSON `data_gejala`:**
```json
{
  "G01": "Ringan",
  "G02": "Ringan",
  "G03": "Tidak ada gejala",
  "G04": "Tidak ada gejala"
}
```
Kolom `data_gejala` inilah yang dibaca ulang oleh `DiagnosisController@details()` untuk merekonstruksi tabel breakdown Fuzzy Mamdani tanpa perlu menyimpan baris skor seluruh penyakit di tabel terpisah.

#### 8. `riwayat_diagnosis` (Model: `App\Models\RiwayatDiagnosis`)
Menyimpan entri tampilan riwayat konsultasi yang menghubungkan `diagnosis` dengan identitas petani (`users` maupun `Guest`).

| Kolom | Tipe | Constraint | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PK`, `AUTO_INCREMENT` | ID riwayat (dipakai di URL `DELETE /riwayat/{id}`) |
| `tanggal` | `DATE` | `NOT NULL` | Tanggal diagnosis (`YYYY-MM-DD`, cast `date`) |
| `hasil` | `TEXT` | `NOT NULL` | Ringkasan hasil: `"{nama_penyakit} ({nilai_crisp}%)"` jika `nilai_crisp > 0`, atau `"{nama_penyakit}"` jika `0` |
| `id_petani` | `BIGINT UNSIGNED` | `NULLABLE`, `FK → users.id`, `ON DELETE SET NULL` | Relasi ke `users.id` (`NULL` untuk Guest) |
| `nama_petani` | `VARCHAR(255)` | `NULLABLE` | Snapshot nama petani atau `'Petani Tamu (Guest)'` |
| `id_diagnosis` | `BIGINT UNSIGNED` | `NOT NULL`, `FK → diagnosis.id`, `ON DELETE CASCADE` | Relasi 1-ke-1 ke record `diagnosis` |
| `created_at`, `updated_at` | `TIMESTAMP` | `NULLABLE` | Timestamps Eloquent |

---

### D. Tabel Infrastruktur Bawaan Laravel

| Tabel | Migrasi | Fungsi |
| :--- | :--- | :--- |
| `sessions` | `0001_01_01_000000_create_users_table.php` | Menyimpan session HTTP aktif (status login RBAC, flash message `success`, error validasi, CSRF token) karena `SESSION_DRIVER=database`. |
| `password_reset_tokens` | `0001_01_01_000000_create_users_table.php` | Bawaan autentikasi Laravel (belum digunakan). |
| `cache`, `cache_locks` | `0001_01_01_000001_create_cache_table.php` | Penyimpanan cache dan lock bila `CACHE_STORE=database`. |
| `jobs`, `job_batches`, `failed_jobs` | `0001_01_01_000002_create_jobs_table.php` | Antrean background job bila `QUEUE_CONNECTION=database`. |

---

## 5. Alur Operasi Database per Fitur (Query Lifecycle)

### Diagram Alur Baca / Tulis / Hapus Database

```mermaid
flowchart TD
    F0["0. Login Pengelola (POST /login)"] -->|SELECT users WHERE username & role IN admin,developer + update sessions| DB_AUTH["Autentikasi Sesi RBAC"]

    F_KB["0b. Kelola Basis Pengetahuan (Admin / Developer)"] -->|SELECT / INSERT gejala, obat, penyakit + sync gejala_penyakit & penyakit_obat| DB_KB["Pembaruan Basis Pengetahuan Dinamis"]

    F1["1. Buka Form (GET /diagnosis/form)"] -->|SELECT gejala + SELECT users.nama WHERE role=petani| DB_R1["Read Master Gejala & Daftar Petani"]

    F2["2. Submit Form (POST /diagnosis/proses)"] -->|SELECT gejala, penyakit + gejala_penyakit, penyakit + penyakit_obat| DB_FUZZY["Read Basis Pengetahuan oleh FuzzyService"]
    DB_FUZZY --> CHK{"hasSymptoms && penyakit_id === null ?"}
    CHK -->|Ya| NO_WRITE["Tidak Ada Operasi Tulis DB (Redirect Error)"]
    CHK -->|Tidak| W1["INSERT ke diagnosis (hasil, penyakit_id, nilai_crisp, data_gejala JSON)"]
    W1 --> CHK_USER{"tipe_pengguna === petani & nama terisi ?"}
    CHK_USER -->|Ya| W2["SELECT / INSERT ke users (firstOrCreate, role=petani, password=null)"]
    CHK_USER -->|Tidak| W3
    W2 --> W3["INSERT ke riwayat_diagnosis (id_petani, nama_petani, id_diagnosis)"]

    F3["3. Lihat Hasil (GET /diagnosis/hasil/id)"] -->|SELECT diagnosis + eager load penyakit, penyakit_obat, obat, riwayat_diagnosis, users| DB_R3["Read Detail Hasil & Obat"]

    F4["4. Lihat Rincian (GET /diagnosis/hasil/id/rincian)"] -->|SELECT diagnosis + relasi + query ulang FuzzyService + SELECT gejala| DB_R4["Read & Recompute Breakdown Penyakit"]

    F5["5. Lihat Riwayat (GET /riwayat)"] -->|SELECT COUNT + SELECT paginate 15 ORDER BY tanggal DESC, id DESC| DB_R5["Read Riwayat + Eager Load Petani & Diagnosis"]

    F6["6. Hapus Riwayat - Khusus Developer (DELETE /riwayat)"] -->|DELETE diagnosis + ON DELETE CASCADE ke riwayat_diagnosis| DB_DEL["Hapus Permanen Diagnosis & Riwayat"]
```

### Rincian Operasi SQL / Eloquent per Aksi

| Aksi / Endpoint | Sumber Kode | Tabel yang Diakses | Jenis Operasi & Keterangan |
| :--- | :--- | :--- | :--- |
| **Autentikasi Login / Logout** (`POST /login`, `POST /logout`) | `AuthController@login`, `AuthController@logout` | `users`, `sessions` | `SELECT` user berdasarkan `username` dengan filter `role IN ('admin', 'developer')`; regenerasi / invalidasi baris sesi pada `sessions`. |
| **Lihat Panel Basis Pengetahuan** (`GET /admin/basis-pengetahuan`) | `KnowledgeBaseController@index` | `gejala`, `penyakit`, `gejala_penyakit`, `penyakit_obat`, `obat` | `SELECT` seluruh `gejala`, `penyakit` (eager load `gejalas` & `obats`), dan `obat` terurut `ORDER BY kode`. |
| **Tambah Gejala / Obat / Penyakit** (`POST /admin/basis-pengetahuan/*`) | `KnowledgeBaseController@storeGejala`, `storeObat`, `storePenyakit` | `gejala`, `obat`, `penyakit`, `gejala_penyakit`, `penyakit_obat` | Validasi unik `kode` (`SELECT COUNT`) lalu `INSERT`; khusus `storePenyakit` dilanjutkan `sync()` pada pivot `gejala_penyakit` dan `penyakit_obat`. |
| **Buka Form Konsultasi** (`GET /diagnosis/form`) | `DiagnosisController@create`, `diagnosis/form.blade.php` | `gejala`, `users` | `SELECT` semua `gejala` (`ORDER BY kode`); `SELECT nama` dari `users WHERE role = 'petani'` (`ORDER BY nama`) untuk `<datalist>`. |
| **Inferensi & Simpan Diagnosis** (`POST /diagnosis/proses`) | `DiagnosisController@store`, `FuzzyService::diagnose` | `gejala`, `penyakit`, `gejala_penyakit`, `penyakit_obat`, `obat`, `diagnosis`, `users`, `riwayat_diagnosis` | 1. **Read** basis pengetahuan oleh `FuzzyService`.<br>2. Jika invalid, berhenti tanpa write.<br>3. **`INSERT`** ke `diagnosis`.<br>4. **`SELECT` / `INSERT`** ke `users` (`firstOrCreate`, `role = 'petani'`, `password = null`) bila mode `petani` diisi.<br>5. **`INSERT`** ke `riwayat_diagnosis`. |
| **Tampil Hasil Utama** (`GET /diagnosis/hasil/{id}`) | `DiagnosisController@show` | `diagnosis`, `penyakit`, `penyakit_obat`, `obat`, `riwayat_diagnosis`, `users` | `SELECT` 1 baris `diagnosis` (`findOrFail`) dengan eager loading `penyakit.obats` dan `riwayat.petani`. |
| **Tampil Rincian Fuzzy** (`GET /diagnosis/hasil/{id}/rincian`) | `DiagnosisController@details`, `FuzzyService::diagnose`, `diagnosis/details.blade.php` | `diagnosis`, `penyakit`, `gejala`, `gejala_penyakit`, `penyakit_obat`, `obat`, `riwayat_diagnosis`, `users` | `SELECT` `diagnosis` + relasinya, membaca `data_gejala` (JSON) untuk dihitung ulang lewat `FuzzyService::diagnose()`, ditambah `Gejala::all()` di Blade. |
| **Tampil Riwayat** (`GET /riwayat`) | `DiagnosisController@history` | `riwayat_diagnosis`, `users`, `diagnosis`, `penyakit` | `SELECT COUNT(*)` + `SELECT` 15 baris per halaman (`ORDER BY tanggal DESC, id DESC`) dengan eager load `petani` dan `diagnosis.penyakit`. |
| **Hapus Satu / Semua Riwayat** (`DELETE /riwayat/{id}` & `DELETE /riwayat`, *Khusus Developer*) | `DiagnosisController@destroy`, `destroyAll` | `riwayat_diagnosis`, `diagnosis` | `DELETE` pada `diagnosis` terkait (otomatis men-cascade ke `riwayat_diagnosis`), diikuti `DELETE` pada `riwayat_diagnosis`. |

---

## 6. Data Awal Basis Pengetahuan & Akun RBAC (`DatabaseSeeder`)

[`database/seeders/DatabaseSeeder.php`](../database/seeders/DatabaseSeeder.php) mengisi database secara **idempoten** (`updateOrCreate` pada tabel master & `users`, serta `sync` pada tabel pivot):

| Tabel | Jumlah Baris Awal | Ringkasan Isi |
| :--- | :---: | :--- |
| `penyakit` | **6** | `P01` Kresek, `P02` Blas, `P03` Brown Spot, `P04` Tungro, `P05` Sheath Blight, `P06` Fusarium/Bakanae |
| `gejala` | **13** | `G01` s.d. `G13` (seluruh indikator klinis daun, pelepah, batang, akar, dan malai) |
| `obat` | **8** | `O01` s.d. `O08` (bakterisida, hayati, fungisida, insektisida, drainase, jajar legowo, perlakuan benih) |
| `gejala_penyakit` | **13** | `P01: [G01, G02]`, `P02: [G03, G04]`, `P03: [G05, G06]`, `P04: [G07, G10]`, `P05: [G08, G09]`, `P06: [G11, G12, G13]` |
| `penyakit_obat` | **9** | `P01: [O01, O02]`, `P02: [O03]`, `P03: [O04, O08]`, `P04: [O05]`, `P05: [O04, O06]`, `P06: [O07]` |
| `users` | **2** | `admin` (`role: admin`, `Pakar Pertanian`) dan `developer` (`role: developer`, `Developer Sistem`) |

---

## 7. Catatan Teknis & Rekomendasi Optimasi Database

1. **Ketidakcocokan `UserFactory` terhadap Constraint `users.nama`**:
   Kolom `users.nama` didefinisikan sebagai `NOT NULL` tanpa nilai default, sedangkan [`database/factories/UserFactory.php`](../database/factories/UserFactory.php) hanya mengisi kolom `name`. Jika `User::factory()->create()` dipanggil tanpa override `'nama'`, query `INSERT` akan gagal dengan *integrity constraint violation*.
2. **Belum Ada Composite Unique Constraint pada Tabel Pivot**:
   Tabel `gejala_penyakit` dan `penyakit_obat` saat ini hanya memiliki primary key `id` tanpa indeks unik gabungan (`unique(['penyakit_id', 'gejala_id'])` / `unique(['penyakit_id', 'obat_id'])`). Duplikasi dicegah di level aplikasi melalui `sync()`.
3. **Belum Ada `DB::transaction()` pada Penyimpanan Multi-Tabel**:
   Operasi tulis berantai pada `DiagnosisController@store()` (`diagnosis` → `users` → `riwayat_diagnosis`) dan `KnowledgeBaseController@storePenyakit()` (`penyakit` → `gejala_penyakit` → `penyakit_obat`) dijalankan tanpa transaksi atomik.
4. **Efisiensi Query pada `destroyAll()` dan `details()`**:
   - Pada `destroyAll()`, penghapusan dilakukan melalui loop `foreach` per baris (`N+1` delete query) dan memanggil `$riwayat->delete()` meskipun `diagnosis->delete()` sudah men-cascade baris `riwayat_diagnosis`.
   - Pada `details()`, tabel `gejala` di-query dua kali dalam satu request: pertama oleh `FuzzyService::evaluateRulesAndAggregate()`, kedua oleh `Gejala::all()` di dalam `diagnosis/details.blade.php`.
5. **Indeks Pengurutan Riwayat**:
   Halaman riwayat mengurutkan data dengan `ORDER BY tanggal DESC, id DESC`. Jika jumlah catatan riwayat tumbuh besar, penambahan indeks komposit `(tanggal, id)` pada `riwayat_diagnosis` akan menjaga performa paginasi tetap optimal.
