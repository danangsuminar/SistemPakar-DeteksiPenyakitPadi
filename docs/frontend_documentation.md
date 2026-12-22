# Dokumentasi Alur Frontend — Sistem Pakar Deteksi Penyakit Padi (PadiCheck AI)

Dokumen ini menjelaskan secara lengkap arsitektur, alur navigasi, siklus data antara Blade dan Controller, kontrol tampilan berbasis peran (*Role-Based Access Control* / RBAC), interaktivitas client-side, sistem desain, serta mekanisme build aset yang berjalan pada sisi **frontend** aplikasi `deteksi-penyakit-padi`.

---

## 1. Arsitektur & Teknologi Frontend

Aplikasi ini menggunakan pendekatan **Server-Side Rendering (SSR)** penuh dengan **Laravel Blade** tanpa framework SPA (React/Vue). Seluruh perpindahan halaman terjadi melalui request HTTP standar ke Laravel yang mengembalikan HTML utuh.

| Komponen | Teknologi / Versi | Lokasi Utama |
| :--- | :--- | :--- |
| **Template Engine** | Laravel Blade (`laravel/framework ^13.8`) | `resources/views/` |
| **CSS Framework** | Tailwind CSS (`^4.0.0`) + `@tailwindcss/vite` (`^4.0.0`) | `resources/css/app.css`, `resources/views/layouts/app.blade.php` |
| **Asset Bundler** | Vite (`^8.0.0`) + `laravel-vite-plugin` (`^3.1`) | `vite.config.js`, `package.json` |
| **Client-Side Script** | Vanilla JavaScript inline + HTML5 native (`<datalist>`, `confirm`, `print`) | `resources/views/diagnosis/form.blade.php`, `result.blade.php`, `details.blade.php`, `history.blade.php` |
| **Tipografi** | Google Fonts (`Outfit` & `Plus Jakarta Sans`) + Bunny Fonts (`Instrument Sans` di Vite) | `resources/views/layouts/app.blade.php`, `vite.config.js` |

### Struktur Berkas Frontend

```text
resources/
├── css/
│   └── app.css                          # Entry Tailwind CSS v4 & token warna (@theme)
├── js/
│   └── app.js                           # Entry JS Vite (saat ini masih kosong)
└── views/
    ├── layouts/
    │   └── app.blade.php                # Master layout global (head, navbar RBAC, alert, footer)
    ├── home.blade.php                   # Halaman Beranda / Landing Page
    ├── welcome.blade.php                # Template bawaan Laravel (tidak digunakan di routing)
    ├── auth/
    │   └── login.blade.php              # Halaman Login Pengelola (Admin / Pakar & Developer)
    ├── admin/
    │   └── knowledge-base.blade.php     # Halaman Kelola Basis Pengetahuan (Gejala, Obat, Penyakit)
    └── diagnosis/
        ├── form.blade.php               # Halaman Form Konsultasi (identitas + gejala dinamis)
        ├── result.blade.php             # Halaman Hasil Diagnosis Utama & Rekomendasi Obat
        ├── details.blade.php            # Halaman Rincian Skor COG, Tabel Fuzzy & Log Gejala
        └── history.blade.php            # Halaman Daftar Riwayat Diagnosis & Aksi Hapus (Developer)
```

---

## 2. Peta Routing & Alur Navigasi Pengguna (User Flow)

Seluruh rute frontend didefinisikan di [`routes/web.php`](../routes/web.php) dan ditangani oleh [`DiagnosisController`](../app/Http/Controllers/DiagnosisController.php), [`AuthController`](../app/Http/Controllers/AuthController.php), dan [`KnowledgeBaseController`](../app/Http/Controllers/KnowledgeBaseController.php).

### Diagram Alur Lengkap Frontend

```mermaid
flowchart TD
    A["Beranda - GET / (home.blade.php)"] -->|Klik Mulai Diagnosis| B["Form Diagnosis - GET /diagnosis/form (diagnosis/form.blade.php)"]
    A -->|Klik Lihat Riwayat| F["Riwayat Diagnosis - GET /riwayat (diagnosis/history.blade.php)"]
    A -->|Klik Login di Navbar| L["Login Pengelola - GET /login (auth/login.blade.php)"]

    L -->|Submit POST /login sukses| KB["Kelola Basis Pengetahuan - GET /admin/basis-pengetahuan (admin/knowledge-base.blade.php)"]
    L -->|Kredensial salah atau role petani| L_ERR["Redirect back + withErrors (Alert Merah)"]
    L_ERR --> L
    KB -->|Tambah Gejala / Obat / Penyakit| KB_POST["POST /admin/basis-pengetahuan/..."]
    KB_POST -->|Redirect + Alert Sukses| KB
    KB -->|Klik Logout POST /logout| A

    B -->|Pilih Guest atau Petani| B1["JS: toggleFarmerInput"]
    B -->|Pilih Gejala atau Reset| B2["JS: resetSymptoms"]
    B -->|Submit POST /diagnosis/proses| C{"Validasi & Inferensi Fuzzy Mamdani"}

    C -->|Validasi gagal / tidak merujuk penyakit| B_ERR["Redirect back + withErrors (Alert Merah)"]
    B_ERR --> B

    C -->|Berhasil simpan Diagnosis & Riwayat| D["Hasil Diagnosis - GET /diagnosis/hasil/id (diagnosis/result.blade.php)"]

    D -->|Klik Rincian Diagnosis| E["Rincian Fuzzy - GET /diagnosis/hasil/id/rincian (diagnosis/details.blade.php)"]
    E -->|Klik Kembali ke Hasil Utama| D
    D -->|Klik Cetak PDF| P1["Browser: window.print"]
    E -->|Klik Cetak PDF| P2["Browser: window.print"]
    D -->|Klik Kembali ke Form| B
    D -->|Klik Lihat Semua Riwayat| F

    F -->|Klik Lihat| D
    F -->|Klik Diagnosis Baru| B
    F -->|Khusus Developer: Hapus Satuan + confirm| H1["DELETE /riwayat/id"]
    F -->|Khusus Developer: Hapus Semua + confirm| H2["DELETE /riwayat"]
    H1 -->|Redirect + Alert Sukses| F
    H2 -->|Redirect + Alert Sukses| F
```

### Tabel Pemetaan Route ke View

| Metode | URL | Nama Route | Hak Akses | Controller Action | View / Respons |
| :---: | :--- | :--- | :---: | :--- | :--- |
| `GET` | `/` | `home` | Publik | `DiagnosisController@index` | `home.blade.php` |
| `GET` | `/diagnosis/form` | `diagnosis.form` | Publik | `DiagnosisController@create` | `diagnosis.form` |
| `POST` | `/diagnosis/proses` | `diagnosis.store` | Publik | `DiagnosisController@store` | Redirect ke `diagnosis.show` atau `back()` dengan error |
| `GET` | `/diagnosis/hasil/{id}` | `diagnosis.show` | Publik | `DiagnosisController@show` | `diagnosis.result` |
| `GET` | `/diagnosis/hasil/{id}/rincian` | `diagnosis.details` | Publik | `DiagnosisController@details` | `diagnosis.details` |
| `GET` | `/riwayat` | `diagnosis.history` | Publik | `DiagnosisController@history` | `diagnosis.history` |
| `GET` | `/login` | `login` | `guest` | `AuthController@showLoginForm` | `auth.login` |
| `POST` | `/login` | `login.submit` | `guest` | `AuthController@login` | Redirect ke `admin.knowledge-base.index` atau `back()` |
| `POST` | `/logout` | `logout` | `auth` | `AuthController@logout` | Redirect ke `home` dengan flash `success` |
| `GET` | `/admin/basis-pengetahuan` | `admin.knowledge-base.index` | `admin`, `developer` | `KnowledgeBaseController@index` | `admin.knowledge-base` |
| `POST` | `/admin/basis-pengetahuan/gejala` | `admin.knowledge-base.gejala.store` | `admin`, `developer` | `KnowledgeBaseController@storeGejala` | Redirect ke `admin.knowledge-base.index` |
| `POST` | `/admin/basis-pengetahuan/penyakit` | `admin.knowledge-base.penyakit.store` | `admin`, `developer` | `KnowledgeBaseController@storePenyakit` | Redirect ke `admin.knowledge-base.index` |
| `POST` | `/admin/basis-pengetahuan/obat` | `admin.knowledge-base.obat.store` | `admin`, `developer` | `KnowledgeBaseController@storeObat` | Redirect ke `admin.knowledge-base.index` |
| `DELETE` | `/riwayat/{id}` | `diagnosis.destroy` | `developer` | `DiagnosisController@destroy` | Redirect ke `diagnosis.history` dengan flash `success` |
| `DELETE` | `/riwayat` | `diagnosis.destroyAll` | `developer` | `DiagnosisController@destroyAll` | Redirect ke `diagnosis.history` dengan flash `success` |

---

## 3. Master Layout & Komponen Global (`layouts/app.blade.php`)

Semua halaman aktif mewarisi kerangka utama [`resources/views/layouts/app.blade.php`](../resources/views/layouts/app.blade.php) melalui `@extends('layouts.app')` dengan dua slot utama: `@section('title')` dan `@section('content')`.

### 3.1 Strategi Pemuatan Aset (Vite + Fallback CDN)

Di dalam `<head>`, layout melakukan pengecekan runtime terhadap keberadaan hasil build atau dev server Vite:

```blade
@if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
    @vite(['resources/css/app.css', 'resources/js/app.js'])
@else
    <script src="https://cdn.tailwindcss.com"></script>
    ...
@endif
```

- **Mode Bundled / HMR**: Jika `public/build/manifest.json` (hasil `npm run build`) atau `public/hot` (saat `npm run dev` aktif) ditemukan, aset dimuat melalui Vite.
- **Mode Fallback**: Jika build belum dijalankan, halaman tetap tampil rapi karena otomatis memuat Tailwind CSS via CDN beserta konfigurasi tema custom (`wise.green`, `wise.dark`, `wise.neutral`, `wise.card`).

### 3.2 Sistem Desain & Tipografi

Tampilan antarmuka mengikuti panduan gaya minimalis bernuansa *Wise* (terdokumentasi di [`Design.md`](../Design.md) dan token `@theme` pada [`resources/css/app.css`](../resources/css/app.css)):

- **Palet Warna Utama**:
  - Aksen / CTA Utama: `#9fe870` (*Wise Green*)
  - Permukaan Gelap / Teks Utama: `#0e0f0c` (*Ink / Dark*)
  - Latar Halaman: `#e8ebe6` (*Canvas Soft / Sage*)
  - Latar Kartu Sekunder: `#f5f7f3` / `#ffffff`
  - Warna Semantik Gejala: `gray` (Tidak Ada), `amber` (Ringan), `orange` (Sedang), `red` (Berat)
- **Tipografi**:
  - Display / Heading (`h1`–`h4`, `.font-display`): `Outfit`
  - Body teks: `Plus Jakarta Sans`
- **Bentuk Elemen**: Sudut membulat besar (`rounded-[24px]`, `rounded-[28px]`, `rounded-[32px]`) untuk kartu dan `rounded-full` untuk tombol/badge.

### 3.3 Sticky Navbar, Sidebar Mobile & Kontrol Tampilan RBAC

Header bersifat `sticky top-0 z-40` dengan efek `backdrop-blur-md` dan `print:hidden`:
- **Logo** (kiri): tautan menuju `route('home')`.
- **Navigasi & Aksi Desktop (`hidden md:flex`)**:
  - `Beranda` — aktif saat `request()->routeIs('home')`
  - `Diagnosis Penyakit` — aktif saat `request()->routeIs('diagnosis.form', 'diagnosis.show', 'diagnosis.details')`
  - `Riwayat & Laporan` — aktif saat `request()->routeIs('diagnosis.history')`
  - `Kelola Data` — hanya tampil saat `@auth` dan `auth()->user()->canManageKnowledgeBase()`, aktif saat `request()->routeIs('admin.knowledge-base.*')`
  - Aksi kanan: tombol `Login` saat `@guest`, atau badge peran (`Developer` / `Admin`) + form tombol `Logout` saat `@auth`, diikuti tombol CTA `Mulai Diagnosis`.
- **Sidebar Drawer Mobile (`md:hidden print:hidden`)**:
  - Di pojok kanan atas header tampil tombol *hamburger* (`#mobileMenuOpenBtn`) untuk membuka panel sidebar geser dari kanan (`#mobileSidebar`) beserta *backdrop* gelap (`#mobileSidebarBackdrop`).
  - Memuat header sidebar + tombol tutup (`✕`), kartu info akun & badge peran saat `@auth`, seluruh daftar menu navigasi (termasuk `Kelola Data` bagi `admin`/`developer`), serta tombol CTA `Mulai Diagnosis` dan `Login Pengelola` / `Logout`.
  - Dapat ditutup via tombol `✕`, klik *backdrop*, atau tombol keyboard `Escape`.

### 3.4 Sistem Notifikasi Global (Flash & Validasi Error)

Tepat di atas `<main>`, layout secara otomatis merender dua jenis banner feedback:
1. **Alert Sukses (`session('success')`)**: Kartu hitam (`#0e0f0c`) dengan garis kiri hijau (`#9fe870`) dan ikon `✓`. Muncul setelah diagnosis berhasil disimpan, login/logout, menambah data basis pengetahuan, atau menghapus riwayat.
2. **Alert Validasi Error (`$errors->any()`)**: Kartu merah (`bg-red-600`) berisi daftar pesan kesalahan (`$errors->all()`). Muncul saat input form tidak valid, kredensial login gagal, atau kombinasi gejala tidak cocok dengan penyakit mana pun.

### 3.5 Footer

Berisi ringkasan sistem pakar, tautan navigasi cepat (Beranda, Diagnosis Baru, Riwayat Diagnosis), ringkasan metode AI, dan copyright dinamis `{{ date('Y') }}`.

---

## 4. Rincian Alur Per Halaman

### 4.1 Halaman Beranda (`resources/views/home.blade.php`)

- **Route**: `GET /` (`home`) → `DiagnosisController@index`
- **Data dari Controller**: Tidak ada (konten statis informatif).
- **Struktur & Alur Interaksi**:
  1. **Hero Section**: Judul utama, deskripsi singkat, dan dua tombol aksi (`Mulai Diagnosis` → `diagnosis.form` serta `Lihat Riwayat & Laporan` → `diagnosis.history`).
  2. **Cara Kerja (Logika Fuzzy Mamdani)**: 3 kartu edukatif menjelaskan tahapan **01 Fuzzifikasi Gejala**, **02 18 Rule Base & Agregasi**, dan **03 Defuzzifikasi COG**.
  3. **Banner CTA Bawah**: Kartu aksen `#9fe870` yang mengarahkan pengguna langsung ke `route('diagnosis.form')`.

---

### 4.2 Halaman Form Diagnosis (`resources/views/diagnosis/form.blade.php`)

- **Route**:
  - Tampil form: `GET /diagnosis/form` (`diagnosis.form`) → `DiagnosisController@create`
  - Proses submit: `POST /diagnosis/proses` (`diagnosis.store`) → `DiagnosisController@store`
- **Data yang Digunakan View**:
  - `$gejalas`: Koleksi `Gejala` dari controller yang diurutkan berdasarkan `kode` (otomatis mencakup gejala baru yang ditambahkan oleh `admin`/`developer`).
  - `$previousFarmers`: Diambil langsung melalui blok `@php` di dalam Blade (`\App\Models\User::where('role', 'petani')->orderBy('nama')->pluck('nama')->unique()`) sehingga hanya menampilkan nama petani (tidak menyertakan akun `admin` maupun `developer`).

#### Alur Interaksi di Halaman Form

1. **Card 1 — Identitas Pengguna / Petani**:
   - Dua pilihan radio (`name="tipe_pengguna"`):
     - `guest` (**Petani Tamu**, terpilih secara default `checked`).
     - `petani` (**Masukkan / Pilih Nama**).
   - Perubahan pilihan memicu `onchange="toggleFarmerInput(this.value)"`:
     - Jika `petani`, kontainer `#farmerInputDiv` dihapus kelas `hidden`-nya dan kursor otomatis fokus ke input `#nama_petani`.
     - Jika `guest`, `#farmerInputDiv` kembali disembunyikan.
   - Input `#nama_petani` terhubung ke `<datalist id="daftarPetani">` untuk saran nama petani.
   - Styling pilihan aktif memanfaatkan utility CSS Tailwind `peer hidden` + `peer-checked:*`.

2. **Card 2 — Daftar Gejala Klinis**:
   - Setiap item `$gejala` dirender sebagai kartu dengan kode gejala (`{{ $gejala->kode }}`), deskripsi klinis (`{{ $gejala->deskripsi }}`), dan 4 tombol pill radio (`name="gejala[{{ $gejala->kode }}]"`):
     | Label di UI | Value yang Dikirim | Pemetaan Crisp Backend | Style Aktif (`peer-checked`) |
     | :--- | :--- | :---: | :--- |
     | `Tidak Ada (0%)` | `Tidak ada gejala` *(default)* | `0.0` | Latar gelap `bg-gray-800`, teks putih |
     | `Ringan (25%)` | `Ringan` | `25.0` | Latar `bg-amber-100`, border `amber-500` |
     | `Sedang (50%)` | `Sedang` | `50.0` | Latar `bg-orange-100`, border `orange-500` |
     | `Berat (85%)` | `Berat` | `85.0` | Latar `bg-red-100`, border `red-600` |
   - Tombol **Reset Semua Gejala** memanggil fungsi JS `resetSymptoms()` yang mencentang ulang seluruh radio dengan `value="Tidak ada gejala"`.

3. **Card 3 — Submit Form & Penanganan Respons**:
   - Form dikirim melalui HTTP `POST` ke `route('diagnosis.store')` dengan token keamanan `@csrf`.
   - Jika validasi gagal atau gejala yang dipilih tidak merujuk pada penyakit mana pun, controller mengembalikan `redirect()->back()->withInput()->withErrors(...)`.
   - Jika berhasil, controller menyimpan ke `diagnosis` dan `riwayat_diagnosis` lalu mengarahkan (`302 Redirect`) ke `route('diagnosis.show', $diagnosis->id)` beserta `session('success')`.

---

### 4.3 Halaman Hasil Diagnosis (`resources/views/diagnosis/result.blade.php`)

- **Route**: `GET /diagnosis/hasil/{id}` (`diagnosis.show`) → `DiagnosisController@show`
- **Data dari Controller**: `$diagnosis` dengan relasi eager-loaded `penyakit.obats` dan `riwayat.petani`. Jika ID tidak ditemukan, Laravel mengembalikan `404`.
- **Struktur & Alur Interaksi**:
  1. **Top Action Bar (`print:hidden`)**: `Kembali ke Form Diagnosis`, `Cetak / Simpan Laporan PDF` (`window.print()`), `Rincian Diagnosis` (`diagnosis.details`), dan `Lihat Semua Riwayat` (`diagnosis.history`).
  2. **Hero Result Card**: Tanggal terformat lokal (`Carbon::translatedFormat('d F Y')`), badge nama petani, judul hasil utama (`$diagnosis->hasil`), dan deskripsi penyakit (atau pesan kondisi sehat bila `$diagnosis->penyakit` null).
  3. **Kartu Rekomendasi Penanganan & Pengendalian**: Grid 2 kolom menampilkan `kode`, `nama`, dan `deskripsi` dari `$diagnosis->penyakit->obats`, atau pesan anjuran umum jika kosong.

---

### 4.4 Halaman Rincian Diagnosis (`resources/views/diagnosis/details.blade.php`)

- **Route**: `GET /diagnosis/hasil/{id}/rincian` (`diagnosis.details`) → `DiagnosisController@details`
- **Data yang Digunakan View**:
  - `$diagnosis` (dengan relasi `penyakit.obats`, `riwayat.petani`).
  - `$resultDetail` (dihitung ulang oleh `FuzzyService::diagnose($diagnosis->data_gejala ?? [])`).
  - `$gejalaModels` (`\App\Models\Gejala::all()->keyBy('kode')` di Blade).
- **Struktur & Alur Interaksi**:
  1. **Top Action Bar (`print:hidden`)**: `Kembali ke Hasil Utama` dan `Cetak / Simpan PDF` (`window.print()`).
  2. **Crisp Score Box**: Skor kepastian utama `number_format($diagnosis->nilai_crisp, 1)%` dan progress bar proporsional `width: {{ min(100, $diagnosis->nilai_crisp) }}%`.
  3. **Tabel Breakdown Perhitungan Fuzzy Mamdani**: Iterasi `$resultDetail['detail_penyakit']` menampilkan **Kode**, **Nama Penyakit**, **α Ringan**, **α Sedang**, **α Berat**, dan **Crisp COG (%)** untuk seluruh kelas penyakit, dengan penyorotan hijau (`bg-[#9fe870]/15`) dan simbol `★` pada penyakit terpilih.
  4. **Log Input Gejala (`print:break-inside-avoid`)**: Grid 3 kolom dari `$diagnosis->data_gejala` dengan badge warna dinamis (`gray` untuk Tidak ada gejala dengan `opacity-60`, `amber` untuk Ringan, `orange` untuk Sedang, `red` tebal untuk Berat).

---

### 4.5 Halaman Riwayat Diagnosis (`resources/views/diagnosis/history.blade.php`)

- **Route**:
  - Tampil daftar: `GET /riwayat` (`diagnosis.history`) → `DiagnosisController@history` (Publik)
  - Hapus satuan: `DELETE /riwayat/{id}` (`diagnosis.destroy`) → `DiagnosisController@destroy` (Khusus `developer`)
  - Hapus semua: `DELETE /riwayat` (`diagnosis.destroyAll`) → `DiagnosisController@destroyAll` (Khusus `developer`)
- **Data dari Controller**: `$riwayats` (`LengthAwarePaginator`, 15 item per halaman, urut `tanggal` desc lalu `id` desc).
- **Struktur & Alur Interaksi**:
  1. **Header Section**: Judul halaman dan tombol `+ Diagnosis Baru`.
  2. **Kondisi Ada Data (`$riwayats->count() > 0`)**:
     - Ringkasan jumlah tampil terhadap total data.
     - **Aksi Hapus Semua** *(hanya dirender bila `auth()->user()?->canDeleteHistory()`)*: Form `POST` + `@method('DELETE')` + `@csrf` dengan konfirmasi `window.confirm(...)`.
     - **Tabel Riwayat**: Nomor urut lintas halaman (`$riwayats->firstItem() + $index`), tanggal (`d M Y`), nama petani, badge hasil (hijau emerald jika mengandung `'Sehat'`, gelap `#0e0f0c` teks `#9fe870` jika penyakit terdeteksi), tombol `Lihat →`, serta **tombol ikon hapus satuan** yang hanya tampil bila `auth()->user()?->canDeleteHistory()`.
     - **Paginasi**: `{{ $riwayats->links() }}`.
  3. **Kondisi Kosong (`@else`)**: Empty state dengan tombol `Mulai Diagnosis Pertama`.

---

### 4.6 Halaman Login Pengelola (`resources/views/auth/login.blade.php`)

- **Route**:
  - Tampil form: `GET /login` (`login`, middleware `guest`) → `AuthController@showLoginForm`
  - Proses login: `POST /login` (`login.submit`, middleware `guest`) → `AuthController@login`
- **Struktur & Alur Interaksi**:
  - Kartu terpusat (`max-w-md`) dengan keterangan bahwa login diperuntukkan khusus **Admin (Pakar)** dan **Developer**, sedangkan petani tidak perlu login.
  - Form (`flex flex-col gap-6`) berisi input `username` (mempertahankan `old('username')` bila gagal), input `password`, token `@csrf`, dan tombol `Masuk ke Sistem`.
  - Tautan bawah `← Lanjutkan sebagai Petani tanpa login` mengarah ke `route('diagnosis.form')`.

---

### 4.7 Halaman Kelola Basis Pengetahuan (`resources/views/admin/knowledge-base.blade.php`)

- **Route**: `GET /admin/basis-pengetahuan` (`admin.knowledge-base.index`, middleware `auth`, `role:admin,developer`) → `KnowledgeBaseController@index`
- **Data dari Controller**: `$gejalas`, `$penyakits` (dengan eager load `gejalas` & `obats`), dan `$obats` yang seluruhnya terurut berdasarkan `kode`.
- **Struktur & Alur Interaksi**:
  1. **Header Panel**: Badge peran (`Panel Developer` atau `Panel Admin / Pakar`) dan tautan lompat cepat (*anchor links*) dengan penghitung dinamis jumlah Gejala, Penyakit, dan Obat.
  2. **Seksi 1 — Data Gejala Klinis**: Form `POST` ke `admin.knowledge-base.gejala.store` (`kode`, `deskripsi`) diikuti tabel daftar seluruh gejala.
  3. **Seksi 2 — Data Obat & Rekomendasi Penanganan**: Form `POST` ke `admin.knowledge-base.obat.store` (`kode`, `nama`, `deskripsi`) diikuti tabel daftar seluruh obat.
  4. **Seksi 3 — Data Penyakit & Pemetaan Aturan**: Form `POST` ke `admin.knowledge-base.penyakit.store` (`kode`, `nama`, `deskripsi`, daftar *checkbox* `gejala_ids[]` minimal 1, dan *checkbox* `obat_ids[]` opsional) diikuti tabel daftar penyakit beserta lencana kode gejala dan obat yang terhubung.

---

## 5. Ringkasan Interaktivitas Client-Side (JavaScript & Fitur Browser)

Aplikasi tidak memuat library JS eksternal (seperti jQuery, Alpine.js, atau Axios). Seluruh interaktivitas dijalankan ringan secara native di browser:

| Fitur / Fungsi | Lokasi | Pemicu | Perilaku |
| :--- | :--- | :--- | :--- |
| `openMobileSidebar()` / `closeMobileSidebar()` | `layouts/app.blade.php` | Klik `#mobileMenuOpenBtn`, `#mobileMenuCloseBtn`, `#mobileSidebarBackdrop`, atau tombol `Escape` | Membuka/menutup sidebar drawer mobile dari sisi kanan (`translate-x-full`), mengatur `aria-expanded`, dan mengunci scroll `body` (`overflow-hidden`). |
| `toggleFarmerInput(value)` | `diagnosis/form.blade.php` | `onchange` radio `tipe_pengguna` | Menampilkan `#farmerInputDiv` & memfokuskan `#nama_petani` saat `value === 'petani'`; menyembunyikan saat `guest`. |
| `resetSymptoms()` | `diagnosis/form.blade.php` | `onclick` tombol `Reset Semua Gejala` | Mengatur ulang seluruh input radio dengan `value="Tidak ada gejala"` menjadi `checked = true`. |
| Autocomplete Petani (`<datalist>`) | `diagnosis/form.blade.php` | Mengetik pada `#nama_petani` | Menampilkan saran nama petani (`role = 'petani'`) yang pernah tersimpan secara native oleh browser. |
| Cetak / Export PDF (`window.print()`) | `diagnosis/result.blade.php`, `diagnosis/details.blade.php` | `onclick` tombol `Cetak / Simpan PDF` | Membuka dialog cetak browser. Elemen navigasi disembunyikan oleh `print:hidden`, jarak dirapikan (`print:space-y-6`), dan kartu log gejala dijaga dengan `print:break-inside-avoid`. |
| Konfirmasi Hapus (`confirm()`) | `diagnosis/history.blade.php` | `onsubmit` form hapus satuan & hapus semua *(Developer)* | Menampilkan dialog konfirmasi native browser sebelum request `DELETE` dikirim ke server. |

---

## 6. Alur Build & Pengembangan Aset (Vite + Tailwind CSS v4)

Konfigurasi build diatur melalui [`vite.config.js`](../vite.config.js), [`package.json`](../package.json), dan [`resources/css/app.css`](../resources/css/app.css):

- **Entry Point Vite**: `resources/css/app.css` dan `resources/js/app.js` dengan `refresh: true` (auto-reload saat file Blade berubah).
- **Tailwind CSS v4**: Diintegrasikan langsung melalui plugin `@tailwindcss/vite` dan direktif `@import 'tailwindcss';` di `resources/css/app.css`, tanpa memerlukan berkas `tailwind.config.js` terpisah.
- **Perintah Pengembangan**:
  - `npm run dev` — Menjalankan dev server Vite dengan HMR (membuat file penanda `public/hot`).
  - `npm run build` — Mengompilasi aset produksi ke `public/build/` beserta `manifest.json`.
  - `composer dev` — Menjalankan server Laravel (`php artisan serve`), queue listener, log Pail, dan `npm run dev` secara bersamaan via `concurrently`.

---

## 7. Catatan Teknis Implementasi Saat Ini

Beberapa hal teknis pada kode frontend saat ini yang perlu diketahui saat pemeliharaan atau pengembangan lanjutan:

1. **State Input Form Diagnosis Saat Error Validasi**: Controller mengirimkan `withInput()` ketika validasi gagal pada `DiagnosisController@store`, namun elemen radio `tipe_pengguna`, input `nama_petani`, dan radio `gejala[...]` di `diagnosis/form.blade.php` belum menggunakan helper `old(...)`. *(Pada `auth/login.blade.php`, input `username` sudah menggunakan `old('username')`.)*
2. **Query Database di Dalam View Blade**: Terdapat dua query Eloquent yang dijalankan langsung dari file Blade, yakni `User::where('role', 'petani')->orderBy('nama')` pada `diagnosis/form.blade.php` dan `Gejala::all()->keyBy('kode')` pada `diagnosis/details.blade.php`.
3. **Berkas Tidak Terpakai**: `resources/views/welcome.blade.php` masih tersimpan sebagai template bawaan instalasi Laravel dan tidak dipanggil oleh route mana pun. `resources/js/app.js` juga masih kosong karena seluruh skrip kecil ditulis inline di masing-masing Blade view.
