# Dokumentasi Alur Backend — Sistem Pakar Deteksi Penyakit Padi (PadiCheck AI)

Dokumen ini menjelaskan secara lengkap arsitektur, siklus request HTTP, alur logika controller, integrasi service layer, skema basis data, relasi Eloquent ORM, konfigurasi runtime, serta pengujian otomatis yang berjalan pada sisi **backend** aplikasi `deteksi-penyakit-padi`.

---

## 1. Arsitektur & Teknologi Backend

Backend aplikasi dibangun menggunakan **Laravel `^13.8`** di atas **PHP `^8.3`** dengan pola arsitektur **MVC + Service Layer**:

- **Routing Layer** ([`routes/web.php`](../routes/web.php)): Menerima seluruh permintaan web (tidak ada endpoint REST API di `routes/api.php`).
- **Controller Layer** ([`app/Http/Controllers/DiagnosisController.php`](../app/Http/Controllers/DiagnosisController.php)): Menangani validasi HTTP, orkestrasi bisnis, manajemen identitas petani, persistensi data, dan pengembalian view/redirect.
- **Service Layer** ([`app/Services/FuzzyService.php`](../app/Services/FuzzyService.php)): Mengenkapsulasi seluruh mesin inferensi **Logika Fuzzy Mamdani** agar terpisah dari layer HTTP.
- **Model / ORM Layer** (`app/Models/`): Memetakan tabel relasional dan relasi antar entitas menggunakan **Eloquent ORM**.
- **Database Layer** (`database/migrations/`, `database/seeders/`): Mengelola skema tabel dan data master basis pengetahuan pakar.

### Konfigurasi Bootstrap (`bootstrap/app.php`)

Pada [`bootstrap/app.php`](../bootstrap/app.php), aplikasi dikonfigurasi untuk:
- Memuat rute web (`routes/web.php`) dan perintah console (`routes/console.php`).
- Menyediakan endpoint health check bawaan pada `GET /up`.
- Mengembalikan exception dalam format JSON hanya untuk path yang cocok dengan pola `api/*`.
- Tidak menambahkan middleware autentikasi/otorisasi kustom; seluruh rute menggunakan stack middleware grup `web` standar Laravel (enkripsi cookie, session database, proteksi CSRF, dan *share errors from session*).

### Struktur Berkas Backend

```text
app/
├── Http/
│   └── Controllers/
│       ├── Controller.php            # Base controller abstrak
│       └── DiagnosisController.php   # Controller utama seluruh alur aplikasi
├── Models/
│   ├── Diagnosis.php                 # Hasil diagnosis & JSON input gejala
│   ├── Gejala.php                    # Master 13 gejala klinis
│   ├── Obat.php                      # Master 8 rekomendasi penanganan/obat
│   ├── Penyakit.php                  # Master 6 kelas penyakit padi
│   ├── RiwayatDiagnosis.php          # Log riwayat konsultasi per petani/guest
│   └── User.php                      # Pencatatan profil petani (tanpa login)
├── Providers/
│   └── AppServiceProvider.php        # Service provider default
└── Services/
    └── FuzzyService.php              # Mesin inferensi Fuzzy Mamdani (Max-Min + COG)

bootstrap/
└── app.php                           # Konfigurasi routing, middleware, exception

database/
├── migrations/                       # 10 berkas migrasi (3 bawaan Laravel + 7 domain)
└── seeders/
    └── DatabaseSeeder.php            # Seeder 6 penyakit, 13 gejala, 8 obat & pivot

routes/
├── web.php                           # 8 rute aktif aplikasi
└── console.php                       # Command artisan bawaan (`inspire`)
```

---

## 2. Siklus Permintaan HTTP & Peta Endpoint

### Diagram Siklus Request Backend

```mermaid
flowchart TD
    REQ["HTTP Request dari Browser"] --> BOOT["bootstrap/app.php + Middleware Grup web (Session, CSRF, Cookie)"]
    BOOT --> ROUTE["Router: routes/web.php"]
    ROUTE --> CTRL["DiagnosisController (DI: FuzzyService)"]

    CTRL -->|GET /| V_HOME["Render view: home"]
    CTRL -->|GET /diagnosis/form| Q_GEJALA["Query Gejala::orderBy kode"]
    Q_GEJALA --> V_FORM["Render view: diagnosis.form"]

    CTRL -->|POST /diagnosis/proses| VAL["Validasi Input & Cek hasSymptoms"]
    VAL --> FUZZY["FuzzyService::diagnose()"]
    FUZZY --> CHK{"hasSymptoms && penyakit_id === null ?"}
    CHK -->|Ya| RED_ERR["302 Redirect back + withInput + withErrors"]
    CHK -->|Tidak| SAVE["Simpan Diagnosis -> Resolusi User (jika petani) -> Simpan RiwayatDiagnosis"]
    SAVE --> RED_SHOW["302 Redirect ke diagnosis.show + flash success"]

    CTRL -->|GET /diagnosis/hasil/id| Q_SHOW["Diagnosis::with penyakit.obats, riwayat.petani -> findOrFail"]
    Q_SHOW --> V_SHOW["Render view: diagnosis.result"]

    CTRL -->|GET /diagnosis/hasil/id/rincian| Q_DET["Diagnosis::with ... -> findOrFail + hitung ulang FuzzyService::diagnose()"]
    Q_DET --> V_DET["Render view: diagnosis.details"]

    CTRL -->|GET /riwayat| Q_HIST["RiwayatDiagnosis::with ... -> paginate 15"]
    Q_HIST --> V_HIST["Render view: diagnosis.history"]

    CTRL -->|DELETE /riwayat/id atau /riwayat| DEL["Hapus Diagnosis & RiwayatDiagnosis terkait"]
    DEL --> RED_HIST["302 Redirect ke diagnosis.history + flash success"]
```

### Daftar Endpoint Aktif

| Metode | URI | Nama Route | Handler | Respons |
| :---: | :--- | :--- | :--- | :--- |
| `GET` | `/up` | *(built-in)* | Laravel Health Check | `200 OK` |
| `GET` | `/` | `home` | `DiagnosisController@index` | View `home` |
| `GET` | `/diagnosis/form` | `diagnosis.form` | `DiagnosisController@create` | View `diagnosis.form` |
| `POST` | `/diagnosis/proses` | `diagnosis.store` | `DiagnosisController@store` | `302 Redirect` ke `diagnosis.show` atau `back()` |
| `GET` | `/diagnosis/hasil/{id}` | `diagnosis.show` | `DiagnosisController@show` | View `diagnosis.result` (atau `404`) |
| `GET` | `/diagnosis/hasil/{id}/rincian` | `diagnosis.details` | `DiagnosisController@details` | View `diagnosis.details` (atau `404`) |
| `GET` | `/riwayat` | `diagnosis.history` | `DiagnosisController@history` | View `diagnosis.history` |
| `DELETE` | `/riwayat/{id}` | `diagnosis.destroy` | `DiagnosisController@destroy` | `302 Redirect` ke `diagnosis.history` (atau `404`) |
| `DELETE` | `/riwayat` | `diagnosis.destroyAll` | `DiagnosisController@destroyAll` | `302 Redirect` ke `diagnosis.history` |

---

## 3. Alur Detail Controller (`DiagnosisController`)

[`DiagnosisController`](../app/Http/Controllers/DiagnosisController.php) menyuntikkan `FuzzyService` melalui *Constructor Dependency Injection* (`__construct(FuzzyService $fuzzyService)`), yang di-resolve otomatis oleh Laravel Service Container.

### 3.1 `index()` — Landing Page (`GET /`)
- Tidak melakukan query basis data.
- Langsung mengembalikan view `home`.

### 3.2 `create()` — Form Konsultasi (`GET /diagnosis/form`)
- Mengambil seluruh master gejala dari tabel `gejala` secara terurut berdasarkan kolom `kode` (`G01`–`G13`):
  ```php
  $gejalas = Gejala::orderBy('kode')->get();
  ```
- Mengembalikan view `diagnosis.form` dengan variabel `$gejalas`.

### 3.3 `store(Request $request)` — Proses Diagnosis & Penyimpanan (`POST /diagnosis/proses`)

Method ini menjalankan seluruh alur pemrosesan konsultasi dalam 6 langkah berurutan:

1. **Validasi Request HTTP**:
   ```php
   $request->validate([
       'tipe_pengguna' => 'required|in:guest,petani',
       'nama_petani'   => 'nullable|string|max:255',
       'gejala'        => 'required|array',
   ]);
   ```
   Jika gagal, Laravel otomatis melakukan redirect kembali beserta `$errors` dan input lama.

2. **Deteksi Keberadaan Gejala (`$hasSymptoms`)**:
   - Mengiterasi `$request->input('gejala', [])`.
   - Memanggil `$this->fuzzyService->mapQualitativeToCrisp($val)`.
   - Jika minimal satu gejala bernilai crisp `> 0`, `$hasSymptoms` diset `true`.

3. **Eksekusi Inferensi Fuzzy Mamdani**:
   - Memanggil `$result = $this->fuzzyService->diagnose($inputSymptoms)`.

4. **Validasi Kesesuaian Klinis**:
   - Jika `$hasSymptoms === true` **dan** `$result['penyakit_id'] === null`:
     - Proses dihentikan tanpa menyimpan ke basis data.
     - Mengembalikan `redirect()->back()->withInput()->withErrors(['gejala' => 'Gejala tidak valid, silahkan masukkan ulang gejala. Gejala yang Anda pilih tidak merujuk pada suatu penyakit.'])`.
   - Sebaliknya, jika `$hasSymptoms === false` (semua gejala `Tidak ada gejala`), proses tetap dilanjutkan dan dicatat sebagai *"Tanaman Sehat / Tidak Terdeteksi Penyakit"*.

5. **Persistensi Tabel `diagnosis`**:
   - Membuat baris baru pada tabel `diagnosis`:
     - `tanggal`: `now()->toDateString()` (`YYYY-MM-DD`)
     - `hasil`: `$result['nama_penyakit']`
     - `penyakit_id`: `$result['penyakit_id']` (`int` atau `null`)
     - `nilai_crisp`: `$result['nilai_crisp']` (`float`, `0.0` jika sehat)
     - `data_gejala`: `$inputSymptoms` (otomatis diserialisasi ke JSON oleh cast `'array'`)

6. **Resolusi Identitas Petani & Persistensi Tabel `riwayat_diagnosis`**:
   - Nilai default: `$namaPetani = 'Petani Tamu (Guest)'`, `$userId = null`.
   - Jika `$request->tipe_pengguna === 'petani'` dan `trim($request->nama_petani)` tidak kosong:
     - Membuat slug username dengan `Str::slug($cleanName)`.
     - Jika slug tidak kosong, memanggil `User::firstOrCreate(['username' => $slugName], [...])`:
       - `nama` dan `name`: `$cleanName`
       - `email`: `$slugName . '-' . rand(100, 999) . '@petani.lokal'`
       - `password`: `bcrypt('password123')`
     - `$userId` diisi `$user->id`.
   - Membuat baris baru pada tabel `riwayat_diagnosis`:
     - `tanggal`: `now()->toDateString()`
     - `hasil`: `$result['nama_penyakit']` + suffix `' (' . $result['nilai_crisp'] . '%)'` jika `nilai_crisp > 0`
     - `id_petani`: `$userId`
     - `nama_petani`: `$namaPetani`
     - `id_diagnosis`: `$diagnosis->id`
   - Mengembalikan `redirect()->route('diagnosis.show', $diagnosis->id)` dengan flash session `success`.

### 3.4 `show($id)` — Hasil Utama (`GET /diagnosis/hasil/{id}`)
- Mengambil data diagnosis dengan eager loading untuk menghindari N+1 query:
  ```php
  $diagnosis = Diagnosis::with(['penyakit.obats', 'riwayat.petani'])->findOrFail($id);
  ```
- Jika ID tidak ditemukan, melempar `ModelNotFoundException` (`404 Not Found`).
- Mengembalikan view `diagnosis.result`.

### 3.5 `details($id)` — Rincian Perhitungan Fuzzy (`GET /diagnosis/hasil/{id}/rincian`)
- Mengambil `$diagnosis` dengan eager loading yang sama (`penyakit.obats`, `riwayat.petani`).
- Menjalankan ulang inferensi fuzzy berdasarkan data input yang tersimpan di kolom JSON `data_gejala`:
  ```php
  $resultDetail = $this->fuzzyService->diagnose($diagnosis->data_gejala ?? []);
  ```
- Mengembalikan view `diagnosis.details` beserta `$diagnosis` dan `$resultDetail`.

### 3.6 `history()` — Daftar Riwayat (`GET /riwayat`)
- Mengambil daftar `RiwayatDiagnosis` dengan eager loading `petani` dan `diagnosis.penyakit`.
- Diurutkan berdasarkan `tanggal DESC`, kemudian `id DESC`.
- Dipaginasi sebanyak **15 baris per halaman** (`paginate(15)`).
- Mengembalikan view `diagnosis.history`.

### 3.7 `destroy($id)` — Hapus Satu Riwayat (`DELETE /riwayat/{id}`)
- Mencari `RiwayatDiagnosis::findOrFail($id)`.
- Menghapus record `diagnosis` terkait (`$riwayat->diagnosis->delete()`) bila ada, kemudian memanggil `$riwayat->delete()`.
- Mengembalikan redirect ke `diagnosis.history` dengan flash message `success`.

### 3.8 `destroyAll()` — Hapus Semua Riwayat (`DELETE /riwayat`)
- Mengambil seluruh record `RiwayatDiagnosis::all()`.
- Mengiterasi tiap record untuk menghapus `$riwayat->diagnosis` (bila ada) dan `$riwayat`.
- Mengembalikan redirect ke `diagnosis.history` dengan flash message `success`.

---

## 4. Service Layer (`App\Services\FuzzyService`)

`FuzzyService` bertanggung jawab penuh atas komputasi sistem pakar. Untuk detail rumus matematis dan contoh perhitungan numerik lengkap, lihat [`docs/fuzzy_documentation.md`](./fuzzy_documentation.md).

Secara alur backend, pemanggilan `FuzzyService::diagnose(array $inputSymptoms)` mengeksekusi tahapan berikut:

1. **Query Basis Pengetahuan**:
   - `Gejala::all()` untuk daftar seluruh kode gejala yang akan di-fuzzifikasi.
   - `Penyakit::with('gejalas')->get()` untuk mengambil aturan relasi gejala tiap penyakit secara dinamis.
   - `Penyakit::with('obats')->get()->keyBy('kode')` untuk melengkapi metadata penyakit dan rekomendasi obat.
2. **Pemetaan & Fuzzifikasi**:
   - `mapQualitativeToCrisp()` mengubah teks (`Ringan` → `25.0`, `Sedang` → `50.0`, `Berat` → `85.0`, lainnya → `0.0`) atau angka langsung ke float.
   - `fuzzify()` menghitung derajat keanggotaan `ringan`, `sedang`, dan `berat`.
3. **Inferensi & Defuzzifikasi**:
   - `evaluateRulesAndAggregate()` menghitung `α` per kategori per penyakit menggunakan operator `MIN`.
   - `defuzzifyDisease()` menghitung Center of Gravity (COG) diskrit pada 8 titik sampel `$samplePoints = [35, 40, 45, 50, 55, 60, 70, 80]`.
4. **Agregasi Output Service**:
   - Memilih penyakit dengan `nilai_crisp` terbesar (`> 0.0`) dan mengembalikan array terstruktur berisi `penyakit_id`, `kode_penyakit`, `nama_penyakit`, `nilai_crisp`, `detail_penyakit`, dan `rekomendasi_obat`.

---

## 5. Skema Basis Data & Eloquent ORM

### 5.1 Entity Relationship Diagram (ERD)

```mermaid
erDiagram
    users ||--o{ riwayat_diagnosis : "memiliki (id_petani)"
    diagnosis ||--o| riwayat_diagnosis : "dicatat pada (id_diagnosis)"
    penyakit ||--o{ diagnosis : "hasil deteksi (penyakit_id)"
    penyakit ||--o{ gejala_penyakit : "memiliki gejala"
    gejala ||--o{ gejala_penyakit : "dimiliki penyakit"
    penyakit ||--o{ penyakit_obat : "memiliki penanganan"
    obat ||--o{ penyakit_obat : "digunakan pada"

    users {
        bigint id PK
        string username UK
        string nama
        string name
        string email UK
        text alamat
        string password
    }

    penyakit {
        bigint id PK
        string kode UK
        string nama
        text deskripsi
    }

    gejala {
        bigint id PK
        string kode UK
        text deskripsi
    }

    obat {
        bigint id PK
        string kode UK
        string nama
        text deskripsi
    }

    gejala_penyakit {
        bigint id PK
        bigint penyakit_id FK
        bigint gejala_id FK
    }

    penyakit_obat {
        bigint id PK
        bigint penyakit_id FK
        bigint obat_id FK
    }

    diagnosis {
        bigint id PK
        date tanggal
        text hasil
        bigint penyakit_id FK
        float nilai_crisp
        json data_gejala
    }

    riwayat_diagnosis {
        bigint id PK
        date tanggal
        text hasil
        bigint id_petani FK
        string nama_petani
        bigint id_diagnosis FK
    }
```

### 5.2 Rincian Migrasi & Constraint Foreign Key

#### Tabel Domain Aplikasi

| Tabel | Migrasi | Kolom Utama & Constraint |
| :--- | :--- | :--- |
| `users` | `0001_01_01_000000_create_users_table.php` | `id`, `username` (`unique`, `nullable`), `nama`, `name` (`nullable`), `email` (`unique`, `nullable`), `alamat` (`nullable`), `password` (`nullable`), `remember_token`, `timestamps` |
| `penyakit` | `2026_07_17_073658_create_penyakit_table.php` | `id`, `kode` (`unique`), `nama`, `deskripsi`, `timestamps` |
| `gejala` | `2026_07_17_073659_create_gejala_table.php` | `id`, `kode` (`unique`), `deskripsi`, `timestamps` |
| `obat` | `2026_07_17_073700_create_obat_table.php` | `id`, `kode` (`unique`), `nama`, `deskripsi`, `timestamps` |
| `penyakit_obat` | `2026_07_17_073701_create_penyakit_obat_table.php` | `id`, `penyakit_id` → `penyakit.id` (`onDelete cascade`), `obat_id` → `obat.id` (`onDelete cascade`), `timestamps` |
| `diagnosis` | `2026_07_17_073702_create_diagnosis_table.php` | `id`, `tanggal` (`date`), `hasil` (`text`), `penyakit_id` (`nullable`) → `penyakit.id` (`onDelete set null`), `nilai_crisp` (`float`, `nullable`), `data_gejala` (`json`, `nullable`), `timestamps` |
| `riwayat_diagnosis` | `2026_07_17_073703_create_riwayat_diagnosis_table.php` | `id`, `tanggal` (`date`), `hasil` (`text`), `id_petani` (`nullable`) → `users.id` (`onDelete set null`), `nama_petani` (`nullable`), `id_diagnosis` → `diagnosis.id` (`onDelete cascade`), `timestamps` |
| `gejala_penyakit` | `2026_08_06_143554_create_gejala_penyakit_table.php` | `id`, `penyakit_id` → `penyakit.id` (`onDelete cascade`), `gejala_id` → `gejala.id` (`onDelete cascade`), `timestamps` |

#### Tabel Infrastruktur Bawaan Laravel
- `password_reset_tokens` dan `sessions` (`0001_01_01_000000_create_users_table.php`) — `sessions` digunakan secara aktif karena `SESSION_DRIVER=database`.
- `cache` dan `cache_locks` (`0001_01_01_000001_create_cache_table.php`).
- `jobs`, `job_batches`, dan `failed_jobs` (`0001_01_01_000002_create_jobs_table.php`).

### 5.3 Ringkasan Eloquent Models

| Model | Tabel | Fillable & Casts | Relasi |
| :--- | :--- | :--- | :--- |
| [`Penyakit`](../app/Models/Penyakit.php) | `penyakit` | `kode`, `nama`, `deskripsi` | `obats()` (`belongsToMany`), `gejalas()` (`belongsToMany`) |
| [`Gejala`](../app/Models/Gejala.php) | `gejala` | `kode`, `deskripsi` | `penyakits()` (`belongsToMany`) |
| [`Obat`](../app/Models/Obat.php) | `obat` | `kode`, `nama`, `deskripsi` | `penyakits()` (`belongsToMany`) |
| [`Diagnosis`](../app/Models/Diagnosis.php) | `diagnosis` | `tanggal`, `hasil`, `penyakit_id`, `nilai_crisp`, `data_gejala`; casts: `data_gejala => array`, `tanggal => date` | `penyakit()` (`belongsTo`), `riwayat()` (`hasOne`) |
| [`RiwayatDiagnosis`](../app/Models/RiwayatDiagnosis.php) | `riwayat_diagnosis` | `tanggal`, `hasil`, `id_petani`, `nama_petani`, `id_diagnosis`; casts: `tanggal => date` | `petani()` (`belongsTo` `User`), `diagnosis()` (`belongsTo` `Diagnosis`) |
| [`User`](../app/Models/User.php) | `users` | Attribute `#[Fillable(['username', 'nama', 'name', 'email', 'alamat', 'password'])]`, `#[Hidden(['password', 'remember_token'])]`; casts: `email_verified_at => datetime`, `password => hashed` | `riwayatDiagnoses()` (`hasMany`) |

---

## 6. Seeding, Konfigurasi Lingkungan & Pengujian

### 6.1 Data Seeding (`DatabaseSeeder.php`)

[`DatabaseSeeder`](../database/seeders/DatabaseSeeder.php) dirancang bersifat **idempoten** (aman dijalankan berulang tanpa duplikasi) menggunakan `updateOrCreate(['kode' => ...])` untuk tabel master dan `sync()` untuk tabel pivot:
- **6 Penyakit**: `P01` s.d. `P06`.
- **13 Gejala**: `G01` s.d. `G13`.
- **8 Obat / Penanganan**: `O01` s.d. `O08`.
- **Relasi `penyakit_obat`** dan **`gejala_penyakit`** disinkronkan berdasarkan kode masing-masing.

### 6.2 Konfigurasi Database & Runtime

| Environment | Koneksi DB | Detail | Sumber Konfigurasi |
| :--- | :--- | :--- | :--- |
| **Lokal Aktif** | `mysql` | Host `127.0.0.1:3306`, DB `deteksi_penyakit_padi`, `SESSION_DRIVER=database` | `.env` |
| **Default / Fallback** | `sqlite` | File `database/database.sqlite` | `config/database.php`, `.env.example` |
| **Pengujian (PHPUnit)** | `sqlite` (`:memory:`) | `CACHE_STORE=array`, `SESSION_DRIVER=array`, `QUEUE_CONNECTION=sync` | [`phpunit.xml`](../phpunit.xml) |

### 6.3 Pengujian Otomatis & Perintah CLI

Pengujian menggunakan **PHPUnit `^12.5`** dengan trait `RefreshDatabase`:
- [`tests/Feature/FuzzyServiceTest.php`](../tests/Feature/FuzzyServiceTest.php): menguji `mapQualitativeToCrisp`, kurva fuzzifikasi (`x = 25, 45, 85`), dan diagnosis `P01`.
- [`tests/Feature/DiagnosisControllerTest.php`](../tests/Feature/DiagnosisControllerTest.php): menguji halaman beranda, form gejala, penyimpanan diagnosis sebagai Guest dan Petani bernama, halaman hasil, dan halaman riwayat.

Perintah penting pada [`composer.json`](../composer.json):
- `composer setup` — install dependensi Composer & NPM, salin `.env`, generate key, jalankan migrasi, dan build aset Vite.
- `composer dev` — menjalankan `php artisan serve`, `queue:listen`, `pail`, dan `npm run dev` secara paralel.
- `composer test` — membersihkan cache konfigurasi dan menjalankan seluruh suite `php artisan test`.
- `php artisan migrate --seed` — membuat skema tabel sekaligus mengisi data basis pengetahuan pakar.

---

## 7. Catatan Teknis & Hal yang Perlu Diperhatikan pada Implementasi Saat Ini

Beberapa temuan faktual dari kode backend saat ini yang relevan untuk pemeliharaan maupun pengembangan lanjutan:

1. **Belum Menggunakan Database Transaction (`DB::transaction`)**:
   Pada `DiagnosisController@store()`, pembuatan record `Diagnosis`, `User`, dan `RiwayatDiagnosis` dilakukan sebagai query terpisah tanpa blok transaksi. Jika salah satu operasi gagal di tengah proses, data dapat tersimpan secara parsial.
2. **Perilaku Penghapusan Berantai (`destroy` & `destroyAll`)**:
   Kolom `riwayat_diagnosis.id_diagnosis` sudah memiliki foreign key `onDelete('cascade')` ke `diagnosis.id`. Pada `destroy()` dan `destroyAll()`, pemanggilan `$riwayat->diagnosis->delete()` secara otomatis ikut menghapus baris `riwayat_diagnosis` di level database, sehingga pemanggilan `$riwayat->delete()` setelahnya bersifat redundan. Pada `destroyAll()`, loop `foreach` juga melakukan penghapusan satu per satu (N+1 delete query).
3. **Pembuatan Email Sintetis dengan `rand(100, 999)`**:
   Di `DiagnosisController@store()`, pembuatan user baru memakai format `$slugName . '-' . rand(100, 999) . '@petani.lokal'` pada kolom `email` yang ber-constraint `unique`. Meskipun jarang terjadi karena `firstOrCreate` mengecek `username`, tetap ada potensi kecil tabrakan jika dua nama berbeda menghasilkan kombinasi acak yang sama.
4. **Tanpa Autentikasi & Otorisasi pada Endpoint Destruktif**:
   Rute `DELETE /riwayat/{id}` dan `DELETE /riwayat` terbuka bagi semua pengunjung tanpa login/role admin, sehingga siapa pun dapat menghapus sebagian atau seluruh data riwayat diagnosis.
5. **Kueri Tambahan di Dalam Blade View**:
   Dua query Eloquent dijalankan langsung di layer view (bukan disiapkan dari controller): `User::orderBy('nama')->pluck('nama')->unique()` di `diagnosis/form.blade.php` dan `Gejala::all()->keyBy('kode')` di `diagnosis/details.blade.php`.
6. **Sinkronisasi Test & Edge Case Fuzzy**:
   - Guard `$min... === 1.0 ? 0.0 : $min...` pada [`FuzzyService.php`](../app/Services/FuzzyService.php) (baris 149–151) menyebabkan input semua gejala `Berat` (`85.0`) untuk suatu penyakit menghasilkan `nilai_crisp = 0.0` (terlihat berdampak pada skenario test `test_store_diagnosis_as_named_farmer`).
   - Beberapa assertion string pada `DiagnosisControllerTest.php` (seperti `'Lindungi Panen Padi Anda'` dan `'Breakdown Perhitungan Fuzzy Mamdani'` pada route `diagnosis.show`) mengacu pada tata letak lama sebelum rincian fuzzy dipisah ke halaman `diagnosis.details`.
