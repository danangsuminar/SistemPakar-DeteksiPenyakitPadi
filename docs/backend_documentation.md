# Dokumentasi Alur Backend — Sistem Pakar Deteksi Penyakit Padi (PadiCheck AI)

Dokumen ini menjelaskan secara lengkap arsitektur, sistem autentikasi dan otorisasi berbasis peran (*Role-Based Access Control* / RBAC), siklus request HTTP, alur logika controller, integrasi service layer, skema basis data, relasi Eloquent ORM, konfigurasi runtime, serta pengujian otomatis yang berjalan pada sisi **backend** aplikasi `deteksi-penyakit-padi`.

---

## 1. Arsitektur & Teknologi Backend

Backend aplikasi dibangun menggunakan **Laravel `^13.8`** di atas **PHP `^8.3`** dengan pola arsitektur **MVC + Service Layer**:

- **Routing Layer** ([`routes/web.php`](../routes/web.php)): Menerima seluruh permintaan web (tidak ada endpoint REST API di `routes/api.php`) dan mengelompokkan rute berdasarkan hak akses (`publik`, `guest`, `auth`, `role:admin,developer`, `role:developer`).
- **Middleware Layer** ([`app/Http/Middleware/EnsureUserHasRole.php`](../app/Http/Middleware/EnsureUserHasRole.php)): Menegakkan proteksi RBAC native Laravel pada rute admin dan developer.
- **Controller Layer**:
  - [`app/Http/Controllers/DiagnosisController.php`](../app/Http/Controllers/DiagnosisController.php): Menangani beranda, formulir konsultasi, proses inferensi, hasil, rincian, riwayat, serta penghapusan riwayat (khusus `developer`).
  - [`app/Http/Controllers/AuthController.php`](../app/Http/Controllers/AuthController.php): Menangani autentikasi login dan logout khusus peran `admin` dan `developer`.
  - [`app/Http/Controllers/KnowledgeBaseController.php`](../app/Http/Controllers/KnowledgeBaseController.php): Menangani penampilan dan penambahan data master basis pengetahuan (Gejala, Obat, dan Penyakit beserta relasi pivotnya).
- **Service Layer** ([`app/Services/FuzzyService.php`](../app/Services/FuzzyService.php)): Mengenkapsulasi seluruh mesin inferensi **Logika Fuzzy Mamdani** agar terpisah dari layer HTTP.
- **Model / ORM Layer** (`app/Models/`): Memetakan tabel relasional dan relasi antar entitas menggunakan **Eloquent ORM**.
- **Database Layer** (`database/migrations/`, `database/seeders/`): Mengelola 11 berkas migrasi skema tabel serta seeder data pakar dan akun RBAC bawaan.

### Konfigurasi Bootstrap (`bootstrap/app.php`)

Pada [`bootstrap/app.php`](../bootstrap/app.php), aplikasi dikonfigurasi untuk:
- Memuat rute web (`routes/web.php`) dan perintah console (`routes/console.php`).
- Menyediakan endpoint health check bawaan pada `GET /up`.
- Mendaftarkan alias middleware `'role' => EnsureUserHasRole::class` di dalam `withMiddleware()`.
- Mengembalikan exception dalam format JSON hanya untuk path yang cocok dengan pola `api/*`.
- Menggunakan stack middleware grup `web` standar Laravel (enkripsi cookie, session database, proteksi CSRF, dan *share errors from session*).

### Struktur Berkas Backend

```text
app/
├── Http/
│   ├── Controllers/
│   │   ├── AuthController.php             # Login & Logout Admin (Pakar) dan Developer
│   │   ├── Controller.php                 # Base controller abstrak
│   │   ├── DiagnosisController.php        # Alur diagnosis, hasil, rincian, riwayat & hapus
│   │   └── KnowledgeBaseController.php    # Kelola tambah Gejala, Obat, dan Penyakit (+ pivot)
│   └── Middleware/
│       └── EnsureUserHasRole.php          # Middleware RBAC (`role:...`)
├── Models/
│   ├── Diagnosis.php                      # Hasil diagnosis & JSON input gejala
│   ├── Gejala.php                         # Master gejala klinis
│   ├── Obat.php                           # Master rekomendasi penanganan/obat
│   ├── Penyakit.php                       # Master kelas penyakit padi
│   ├── RiwayatDiagnosis.php               # Log riwayat konsultasi per petani/guest
│   └── User.php                           # Akun RBAC (admin/developer) & profil petani + helper role
├── Providers/
│   └── AppServiceProvider.php             # Service provider default
└── Services/
    └── FuzzyService.php                   # Mesin inferensi Fuzzy Mamdani (Max-Min + COG)

bootstrap/
└── app.php                                # Konfigurasi routing, alias middleware `role`, exception

database/
├── migrations/                            # 11 berkas migrasi (3 bawaan Laravel + 8 domain/RBAC)
└── seeders/
    └── DatabaseSeeder.php                 # Seeder penyakit, gejala, obat, pivot & akun admin/developer

routes/
├── web.php                                # 15 rute aktif aplikasi (publik, auth, admin, developer)
└── console.php                            # Command artisan bawaan (`inspire`)
```

---

## 2. Sistem Autentikasi & RBAC

Aplikasi menerapkan kontrol akses tiga tingkat tanpa *package* eksternal:

| Peran (`users.role`) | Perlu Login? | Hak Akses |
| :--- | :---: | :--- |
| **Petani / Tamu** (`petani` / non-login) | Tidak *(diblokir dari `/login`)* | Beranda, Form Diagnosis, Proses Diagnosis, Hasil, Rincian Fuzzy, Lihat Riwayat. |
| **Admin / Pakar** (`admin`) | Ya | Seluruh akses publik + panel `/admin/basis-pengetahuan` (tambah Gejala, Obat, Penyakit + relasi pivot). |
| **Developer** (`developer`) | Ya | Seluruh akses `admin` + hak menghapus riwayat diagnosis (`DELETE /riwayat/{id}` dan `DELETE /riwayat`). |

### Middleware `EnsureUserHasRole` (`app/Http/Middleware/EnsureUserHasRole.php`)
- Terdaftar dengan alias `'role'` pada `bootstrap/app.php`.
- Menerima parameter variadik `string ...$roles` (contoh: `role:admin,developer` atau `role:developer`).
- Jika `$request->user()` bernilai `null` → redirect ke `route('login')`.
- Jika `$user->role` tidak termasuk di dalam `$roles` → memanggil `abort(403, 'Anda tidak memiliki hak akses untuk tindakan ini.')`.

---

## 3. Siklus Permintaan HTTP & Peta Endpoint

### Diagram Siklus Request Backend

```mermaid
flowchart TD
    REQ["HTTP Request dari Browser"] --> BOOT["bootstrap/app.php + Middleware web + Alias role"]
    BOOT --> ROUTE["Router: routes/web.php"]

    ROUTE -->|Publik| DCTRL["DiagnosisController (DI: FuzzyService)"]
    ROUTE -->|guest / auth| ACTRL["AuthController"]
    ROUTE -->|auth + role:admin,developer| KCTRL["KnowledgeBaseController"]
    ROUTE -->|auth + role:developer| DDEL["DiagnosisController: destroy / destroyAll"]

    ACTRL -->|POST /login| AUTH_CHK["Auth::attempt username + password + role IN admin,developer"]
    AUTH_CHK -->|Sukses| REGEN["session()->regenerate() -> Redirect admin.knowledge-base.index"]
    AUTH_CHK -->|Gagal atau role petani| AUTH_ERR["Redirect back + withErrors"]
    ACTRL -->|POST /logout| LOGOUT["Auth::logout + invalidate session -> Redirect home"]

    KCTRL -->|GET /admin/basis-pengetahuan| K_IDX["Load Gejala, Penyakit+relasi, Obat -> view admin.knowledge-base"]
    KCTRL -->|POST /gejala, /obat, /penyakit| K_STR["Validasi + Simpan DB (+ sync pivot untuk penyakit) -> Redirect + flash"]

    DCTRL -->|GET / atau /diagnosis/form| V_PUB["Render home atau diagnosis.form"]
    DCTRL -->|POST /diagnosis/proses| VAL["Validasi Input & Cek hasSymptoms -> FuzzyService::diagnose()"]
    VAL -->|hasSymptoms && penyakit_id === null| RED_ERR["302 Redirect back + withErrors"]
    VAL -->|Valid| SAVE["Simpan Diagnosis -> Resolusi User role=petani -> Simpan RiwayatDiagnosis -> Redirect diagnosis.show"]
    DCTRL -->|GET /hasil, /rincian, /riwayat| V_RES["Render result, details (recompute fuzzy), atau history (paginate 15)"]

    DDEL -->|DELETE /riwayat/id atau /riwayat| DEL["Hapus Diagnosis & RiwayatDiagnosis -> Redirect diagnosis.history"]
```

### Daftar Endpoint Aktif

| Metode | URI | Nama Route | Middleware | Handler | Respons |
| :---: | :--- | :--- | :--- | :--- | :--- |
| `GET` | `/up` | *(built-in)* | — | Laravel Health Check | `200 OK` |
| `GET` | `/` | `home` | `web` | `DiagnosisController@index` | View `home` |
| `GET` | `/diagnosis/form` | `diagnosis.form` | `web` | `DiagnosisController@create` | View `diagnosis.form` |
| `POST` | `/diagnosis/proses` | `diagnosis.store` | `web` | `DiagnosisController@store` | `302 Redirect` ke `diagnosis.show` atau `back()` |
| `GET` | `/diagnosis/hasil/{id}` | `diagnosis.show` | `web` | `DiagnosisController@show` | View `diagnosis.result` (atau `404`) |
| `GET` | `/diagnosis/hasil/{id}/rincian` | `diagnosis.details` | `web` | `DiagnosisController@details` | View `diagnosis.details` (atau `404`) |
| `GET` | `/riwayat` | `diagnosis.history` | `web` | `DiagnosisController@history` | View `diagnosis.history` |
| `GET` | `/login` | `login` | `web`, `guest` | `AuthController@showLoginForm` | View `auth.login` |
| `POST` | `/login` | `login.submit` | `web`, `guest` | `AuthController@login` | `302 Redirect` ke `admin.knowledge-base.index` atau `back()` |
| `POST` | `/logout` | `logout` | `web`, `auth` | `AuthController@logout` | `302 Redirect` ke `home` |
| `GET` | `/admin/basis-pengetahuan` | `admin.knowledge-base.index` | `web`, `auth`, `role:admin,developer` | `KnowledgeBaseController@index` | View `admin.knowledge-base` (`302`/`403`) |
| `POST` | `/admin/basis-pengetahuan/gejala` | `admin.knowledge-base.gejala.store` | `web`, `auth`, `role:admin,developer` | `KnowledgeBaseController@storeGejala` | `302 Redirect` ke `admin.knowledge-base.index` |
| `POST` | `/admin/basis-pengetahuan/penyakit` | `admin.knowledge-base.penyakit.store` | `web`, `auth`, `role:admin,developer` | `KnowledgeBaseController@storePenyakit` | `302 Redirect` ke `admin.knowledge-base.index` |
| `POST` | `/admin/basis-pengetahuan/obat` | `admin.knowledge-base.obat.store` | `web`, `auth`, `role:admin,developer` | `KnowledgeBaseController@storeObat` | `302 Redirect` ke `admin.knowledge-base.index` |
| `DELETE` | `/riwayat/{id}` | `diagnosis.destroy` | `web`, `auth`, `role:developer` | `DiagnosisController@destroy` | `302 Redirect` ke `diagnosis.history` (`302`/`403`/`404`) |
| `DELETE` | `/riwayat` | `diagnosis.destroyAll` | `web`, `auth`, `role:developer` | `DiagnosisController@destroyAll` | `302 Redirect` ke `diagnosis.history` (`302`/`403`) |

---

## 4. Alur Detail Controller

### 4.1 `AuthController` ([`app/Http/Controllers/AuthController.php`](../app/Http/Controllers/AuthController.php))
- **`showLoginForm()` (`GET /login`)**: Mengembalikan view `auth.login`.
- **`login(Request $request)` (`POST /login`)**:
  1. Validasi `username` (`required|string`) dan `password` (`required|string`).
  2. Menjalankan `Auth::attempt` dengan closure `fn ($query) => $query->whereIn('role', ['admin', 'developer'])`, sehingga akun dengan `role = 'petani'` otomatis ditolak meskipun memiliki kredensial.
  3. Jika gagal, kembali dengan `withInput($request->only('username'))` dan error pada field `username`.
  4. Jika berhasil, memanggil `$request->session()->regenerate()` untuk mencegah *session fixation*, lalu redirect ke `intended(route('admin.knowledge-base.index'))` dengan flash `success`.
- **`logout(Request $request)` (`POST /logout`)**: Memanggil `Auth::logout()`, `$request->session()->invalidate()`, `$request->session()->regenerateToken()`, lalu redirect ke `home`.

### 4.2 `KnowledgeBaseController` ([`app/Http/Controllers/KnowledgeBaseController.php`](../app/Http/Controllers/KnowledgeBaseController.php))
Hanya dapat diakses oleh `admin` dan `developer`:
- **`index()` (`GET /admin/basis-pengetahuan`)**: Mengambil seluruh `Gejala`, `Penyakit::with(['gejalas', 'obats'])`, dan `Obat` yang diurutkan berdasarkan `kode`, lalu merender `admin.knowledge-base`.
- **`storeGejala(Request $request)`**: Menormalisasi `kode` (`strtoupper(trim(...))`), validasi `kode` (`required|string|max:20|unique:gejala,kode`) & `deskripsi` (`required|string|max:1000`), menyimpan ke `gejala`, lalu redirect dengan flash `success`.
- **`storePenyakit(Request $request)`**: Menormalisasi `kode`, validasi `kode` (unik di `penyakit`), `nama`, `deskripsi`, `gejala_ids` (`required|array|min:1`, tiap ID `exists:gejala,id`), dan `obat_ids` (`nullable|array`, tiap ID `exists:obat,id`). Setelah membuat record `Penyakit`, memanggil `$penyakit->gejalas()->sync(...)` dan `$penyakit->obats()->sync(...)` sehingga aturan baru langsung aktif pada `FuzzyService`.
- **`storeObat(Request $request)`**: Menormalisasi `kode`, validasi `kode` (unik di `obat`), `nama`, dan `deskripsi`, menyimpan ke `obat`, lalu redirect dengan flash `success`.

### 4.3 `DiagnosisController` ([`app/Http/Controllers/DiagnosisController.php`](../app/Http/Controllers/DiagnosisController.php))
Menyuntikkan `FuzzyService` melalui *Constructor Dependency Injection*:
1. **`index()` (`GET /`)**: Mengembalikan view `home` tanpa query database.
2. **`create()` (`GET /diagnosis/form`)**: Memuat `Gejala::orderBy('kode')->get()` dan merender `diagnosis.form`.
3. **`store(Request $request)` (`POST /diagnosis/proses`)**:
   - Validasi `tipe_pengguna` (`required|in:guest,petani`), `nama_petani` (`nullable|string|max:255`), dan `gejala` (`required|array`).
   - Mengecek `$hasSymptoms` via `mapQualitativeToCrisp($val) > 0`.
   - Menjalankan `$this->fuzzyService->diagnose($inputSymptoms)`.
   - Jika `$hasSymptoms === true` dan `penyakit_id === null` → tolak tanpa menulis ke database, redirect kembali dengan error.
   - Jika valid → simpan `Diagnosis::create(...)` (dengan `data_gejala` JSON).
   - Resolusi identitas petani: default `'Petani Tamu (Guest)'` (`id_petani = null`). Bila mode `petani` dan nama diisi, menjalankan `User::firstOrCreate(['username' => $slugName], ['role' => 'petani', 'nama' => ..., 'name' => ..., 'email' => ..., 'password' => null])`.
   - Simpan `RiwayatDiagnosis::create(...)` lalu redirect ke `diagnosis.show` dengan flash `success`.
4. **`show($id)` (`GET /diagnosis/hasil/{id}`)**: Eager loading `Diagnosis::with(['penyakit.obats', 'riwayat.petani'])->findOrFail($id)` → view `diagnosis.result`.
5. **`details($id)` (`GET /diagnosis/hasil/{id}/rincian`)**: Eager loading `Diagnosis` + kalkulasi ulang `$this->fuzzyService->diagnose($diagnosis->data_gejala ?? [])` → view `diagnosis.details`.
6. **`history()` (`GET /riwayat`)**: `RiwayatDiagnosis::with(['petani', 'diagnosis.penyakit'])->orderBy('tanggal', 'desc')->orderBy('id', 'desc')->paginate(15)` → view `diagnosis.history`.
7. **`destroy($id)` & `destroyAll()` (`DELETE /riwayat/{id}` & `DELETE /riwayat`, khusus `developer`)**: Menghapus `diagnosis` terkait dan `riwayat_diagnosis`, lalu redirect ke `diagnosis.history` dengan flash `success`.

---

## 5. Service Layer (`App\Services\FuzzyService`)

`FuzzyService` bertanggung jawab penuh atas komputasi sistem pakar. Untuk detail rumus matematis dan contoh perhitungan numerik lengkap, lihat [`docs/fuzzy_documentation.md`](./fuzzy_documentation.md).

Secara alur backend, pemanggilan `FuzzyService::diagnose(array $inputSymptoms)` mengeksekusi tahapan berikut:
1. **Query Basis Pengetahuan**: `Gejala::all()`, `Penyakit::with('gejalas')->get()`, dan `Penyakit::with('obats')->get()->keyBy('kode')` (otomatis mencakup data baru yang ditambahkan oleh `admin`/`developer`).
2. **Pemetaan & Fuzzifikasi**: `mapQualitativeToCrisp()` dan `fuzzify()` (`muRingan`, `muSedang`, `muBerat`).
3. **Inferensi & Defuzzifikasi**: `evaluateRulesAndAggregate()` (operator `MIN`) dan `defuzzifyDisease()` (COG diskrit pada 8 titik sampel `$samplePoints = [35, 40, 45, 50, 55, 60, 70, 80]`).
4. **Agregasi Output Service**: Memilih penyakit dengan `nilai_crisp` terbesar (`> 0.0`) dan mengembalikan array terstruktur beserta koleksi `rekomendasi_obat`.

---

## 6. Skema Basis Data & Eloquent ORM

### 6.1 Entity Relationship Diagram (ERD)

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
        string role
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

### 6.2 Ringkasan Eloquent Models

| Model | Tabel | Fillable, Casts & Helper | Relasi |
| :--- | :--- | :--- | :--- |
| [`Penyakit`](../app/Models/Penyakit.php) | `penyakit` | `kode`, `nama`, `deskripsi` | `obats()` (`belongsToMany`), `gejalas()` (`belongsToMany`) |
| [`Gejala`](../app/Models/Gejala.php) | `gejala` | `kode`, `deskripsi` | `penyakits()` (`belongsToMany`) |
| [`Obat`](../app/Models/Obat.php) | `obat` | `kode`, `nama`, `deskripsi` | `penyakits()` (`belongsToMany`) |
| [`Diagnosis`](../app/Models/Diagnosis.php) | `diagnosis` | `tanggal`, `hasil`, `penyakit_id`, `nilai_crisp`, `data_gejala`; casts: `data_gejala => array`, `tanggal => date` | `penyakit()` (`belongsTo`), `riwayat()` (`hasOne`) |
| [`RiwayatDiagnosis`](../app/Models/RiwayatDiagnosis.php) | `riwayat_diagnosis` | `tanggal`, `hasil`, `id_petani`, `nama_petani`, `id_diagnosis`; casts: `tanggal => date` | `petani()` (`belongsTo` `User`), `diagnosis()` (`belongsTo` `Diagnosis`) |
| [`User`](../app/Models/User.php) | `users` | `#[Fillable(['username', 'role', 'nama', 'name', 'email', 'alamat', 'password'])]`, `#[Hidden(['password', 'remember_token'])]`; casts: `email_verified_at => datetime`, `password => hashed`; helpers: `isAdmin()`, `isDeveloper()`, `canManageKnowledgeBase()`, `canDeleteHistory()` | `riwayatDiagnoses()` (`hasMany`) |

---

## 7. Seeding, Konfigurasi Lingkungan & Pengujian

### 7.1 Data Seeding (`DatabaseSeeder.php`)

[`DatabaseSeeder`](../database/seeders/DatabaseSeeder.php) dirancang bersifat **idempoten** menggunakan `updateOrCreate` dan `sync()`:
- **6 Penyakit** (`P01`–`P06`), **13 Gejala** (`G01`–`G13`), **8 Obat** (`O01`–`O08`), beserta sinkronisasi pivot `penyakit_obat` dan `gejala_penyakit`.
- **2 Akun RBAC Bawaan**:
  - `username: admin` (`role: admin`, `nama: Pakar Pertanian`, password default `admin123`)
  - `username: developer` (`role: developer`, `nama: Developer Sistem`, password default `developer123`)

### 7.2 Konfigurasi Database & Runtime

| Environment | Koneksi DB | Detail | Sumber Konfigurasi |
| :--- | :--- | :--- | :--- |
| **Lokal Aktif** | `mysql` | Host `127.0.0.1:3306`, DB `deteksi_penyakit_padi`, `SESSION_DRIVER=database` | `.env` |
| **Default / Fallback** | `sqlite` | File `database/database.sqlite` | `config/database.php`, `.env.example` |
| **Pengujian (PHPUnit)** | `sqlite` (`:memory:`) | `CACHE_STORE=array`, `SESSION_DRIVER=array`, `QUEUE_CONNECTION=sync` | [`phpunit.xml`](../phpunit.xml) |

### 7.3 Pengujian Otomatis & Perintah CLI

Pengujian menggunakan **PHPUnit `^12.5`** dengan trait `RefreshDatabase`:
- [`tests/Feature/RbacAuthTest.php`](../tests/Feature/RbacAuthTest.php): menguji akses publik petani tanpa login, redirect guest ke `/login`, penolakan login akun `role = 'petani'`, hak akses `admin` (tambah gejala/obat/penyakit + ditolak `403` hapus riwayat), hak akses `developer` (tambah data + hapus satuan & semua riwayat), serta logout (5 test, 59 assertions).
- [`tests/Feature/FuzzyServiceTest.php`](../tests/Feature/FuzzyServiceTest.php): menguji `mapQualitativeToCrisp`, kurva fuzzifikasi (`x = 25, 45, 85`), dan diagnosis `P01`.
- [`tests/Feature/DiagnosisControllerTest.php`](../tests/Feature/DiagnosisControllerTest.php): menguji halaman beranda, form gejala, penyimpanan diagnosis sebagai Guest dan Petani bernama, halaman hasil, dan halaman riwayat.

Perintah penting pada [`composer.json`](../composer.json):
- `composer setup` — install dependensi Composer & NPM, salin `.env`, generate key, jalankan migrasi, dan build aset Vite.
- `composer dev` — menjalankan `php artisan serve`, `queue:listen`, `pail`, dan `npm run dev` secara paralel.
- `composer test` — membersihkan cache konfigurasi dan menjalankan seluruh suite `php artisan test`.
- `php artisan migrate --seed` — membuat/memperbarui skema tabel (termasuk kolom `role`) sekaligus mengisi data basis pengetahuan pakar dan akun RBAC bawaan.

---

## 8. Catatan Teknis & Hal yang Perlu Diperhatikan pada Implementasi Saat Ini

1. **Belum Menggunakan Database Transaction (`DB::transaction`)**:
   Operasi tulis multi-tabel pada `DiagnosisController@store()` (`diagnosis` → `users` → `riwayat_diagnosis`) dan `KnowledgeBaseController@storePenyakit()` (`penyakit` → `gejala_penyakit` → `penyakit_obat`) dijalankan tanpa blok transaksi atomik.
2. **Perilaku Penghapusan Berantai (`destroy` & `destroyAll`)**:
   Kolom `riwayat_diagnosis.id_diagnosis` sudah memiliki foreign key `onDelete('cascade')` ke `diagnosis.id`. Pada `destroy()` dan `destroyAll()`, pemanggilan `$riwayat->diagnosis->delete()` secara otomatis ikut menghapus baris `riwayat_diagnosis` di level database, sehingga pemanggilan `$riwayat->delete()` setelahnya bersifat redundan. Pada `destroyAll()`, loop `foreach` juga melakukan penghapusan satu per satu (N+1 delete query).
3. **Pembuatan Email Sintetis dengan `rand(100, 999)`**:
   Di `DiagnosisController@store()`, pembuatan user petani memakai format `$slugName . '-' . rand(100, 999) . '@petani.lokal'` pada kolom `email` yang ber-constraint `unique`.
4. **Kueri Tambahan di Dalam Blade View**:
   Dua query Eloquent dijalankan langsung di layer view: `User::where('role', 'petani')->orderBy('nama')->pluck('nama')->unique()` di `diagnosis/form.blade.php` dan `Gejala::all()->keyBy('kode')` di `diagnosis/details.blade.php`.
5. **Sinkronisasi Test Lama & Edge Case Fuzzy**:
   - Guard `$min... === 1.0 ? 0.0 : $min...` pada [`FuzzyService.php`](../app/Services/FuzzyService.php) (baris 149–151) menyebabkan input semua gejala `Berat` (`85.0`) untuk suatu penyakit menghasilkan `nilai_crisp = 0.0` (berdampak pada skenario `test_store_diagnosis_as_named_farmer`).
   - Beberapa assertion string pada `DiagnosisControllerTest.php` masih mengacu pada tata letak lama sebelum rincian fuzzy dipisah ke halaman `diagnosis.details`.
