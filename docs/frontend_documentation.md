# Dokumentasi Alur Frontend — Sistem Pakar Deteksi Penyakit Padi (PadiCheck AI)

Dokumen ini menjelaskan secara lengkap arsitektur, alur navigasi, siklus data antara Blade dan Controller, interaktivitas client-side, sistem desain, serta mekanisme build aset yang berjalan pada sisi **frontend** aplikasi `deteksi-penyakit-padi`.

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
│   └── app.css                      # Entry Tailwind CSS v4 & token warna (@theme)
├── js/
│   └── app.js                       # Entry JS Vite (saat ini masih kosong)
└── views/
    ├── layouts/
    │   └── app.blade.php            # Master layout global (head, navbar, alert, footer)
    ├── home.blade.php               # Halaman Beranda / Landing Page
    ├── welcome.blade.php            # Template bawaan Laravel (tidak digunakan di routing)
    └── diagnosis/
        ├── form.blade.php           # Halaman Form Konsultasi (identitas + 13 gejala)
        ├── result.blade.php         # Halaman Hasil Diagnosis Utama & Rekomendasi Obat
        ├── details.blade.php        # Halaman Rincian Skor COG, Tabel Fuzzy & Log Gejala
        └── history.blade.php        # Halaman Daftar Riwayat Diagnosis & Aksi Hapus
```

---

## 2. Peta Routing & Alur Navigasi Pengguna (User Flow)

Seluruh rute frontend didefinisikan di [`routes/web.php`](../routes/web.php) dan ditangani oleh [`App\Http\Controllers\DiagnosisController`](../app/Http/Controllers/DiagnosisController.php).

### Diagram Alur Lengkap Frontend

```mermaid
flowchart TD
    A["Beranda - GET / (home.blade.php)"] -->|Klik Mulai Diagnosis| B["Form Diagnosis - GET /diagnosis/form (diagnosis/form.blade.php)"]
    A -->|Klik Lihat Riwayat| F["Riwayat Diagnosis - GET /riwayat (diagnosis/history.blade.php)"]

    B -->|Pilih Guest atau Petani| B1["JS: toggleFarmerInput"]
    B -->|Pilih 13 Gejala atau Reset| B2["JS: resetSymptoms"]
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
    F -->|Hapus Satuan + confirm| H1["DELETE /riwayat/id"]
    F -->|Hapus Semua + confirm| H2["DELETE /riwayat"]
    H1 -->|Redirect + Alert Sukses| F
    H2 -->|Redirect + Alert Sukses| F
```

### Tabel Pemetaan Route ke View

| Metode | URL | Nama Route | Controller Action | View / Respons |
| :---: | :--- | :--- | :--- | :--- |
| `GET` | `/` | `home` | `DiagnosisController@index` | `home.blade.php` |
| `GET` | `/diagnosis/form` | `diagnosis.form` | `DiagnosisController@create` | `diagnosis.form` |
| `POST` | `/diagnosis/proses` | `diagnosis.store` | `DiagnosisController@store` | Redirect ke `diagnosis.show` atau `back()` dengan error |
| `GET` | `/diagnosis/hasil/{id}` | `diagnosis.show` | `DiagnosisController@show` | `diagnosis.result` |
| `GET` | `/diagnosis/hasil/{id}/rincian` | `diagnosis.details` | `DiagnosisController@details` | `diagnosis.details` |
| `GET` | `/riwayat` | `diagnosis.history` | `DiagnosisController@history` | `diagnosis.history` |
| `DELETE` | `/riwayat/{id}` | `diagnosis.destroy` | `DiagnosisController@destroy` | Redirect ke `diagnosis.history` dengan flash `success` |
| `DELETE` | `/riwayat` | `diagnosis.destroyAll` | `DiagnosisController@destroyAll` | Redirect ke `diagnosis.history` dengan flash `success` |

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

### 3.3 Sticky Navbar & Indikator Rute Aktif

Header bersifat `sticky top-0 z-50` dengan efek `backdrop-blur-md`:
- **Logo** (kiri): tautan menuju `route('home')`.
- **Menu Navigasi** (tengah, tampil pada `md:flex`):
  - `Beranda` — aktif saat `request()->routeIs('home')`
  - `Diagnosis Penyakit` — aktif saat `request()->routeIs('diagnosis.*')`
  - `Riwayat & Laporan` — aktif saat `request()->routeIs('diagnosis.history')`
- **Tombol CTA** (kanan): `Mulai Diagnosis` menuju `route('diagnosis.form')`.

### 3.4 Sistem Notifikasi Global (Flash & Validasi Error)

Tepat di atas `<main>`, layout secara otomatis merender dua jenis banner feedback:
1. **Alert Sukses (`session('success')`)**: Kartu hitam (`#0e0f0c`) dengan garis kiri hijau (`#9fe870`) dan ikon `✓`. Muncul setelah diagnosis berhasil disimpan atau setelah menghapus riwayat.
2. **Alert Validasi Error (`$errors->any()`)**: Kartu merah (`bg-red-600`) berisi daftar pesan kesalahan (`$errors->all()`). Muncul saat input form tidak valid atau kombinasi gejala tidak cocok dengan penyakit mana pun.

### 3.5 Footer

Berisi ringkasan sistem pakar, tautan navigasi cepat (Beranda, Diagnosis Baru, Riwayat Diagnosis), ringkasan metode AI (18 Rule Base, agregasi MAX, defuzzifikasi COG, 6 kelas penyakit), dan copyright dinamis `{{ date('Y') }}`.

---

## 4. Rincian Alur Per Halaman

### 4.1 Halaman Beranda (`resources/views/home.blade.php`)

- **Route**: `GET /` (`home`) → `DiagnosisController@index`
- **Data dari Controller**: Tidak ada (konten statis informatif).
- **Struktur & Alur Interaksi**:
  1. **Hero Section**: Judul utama, deskripsi singkat, dua tombol aksi (`Mulai Diagnosis` → `diagnosis.form` dan `Lihat Riwayat & Laporan` → `diagnosis.history`), serta 3 badge metrik sistem (`6` Kelas Penyakit Utama, `13` Indikator Gejala Klinis, `18` Rule Base Mamdani).
  2. **Cara Kerja (Logika Fuzzy Mamdani)**: 3 kartu edukatif menjelaskan tahapan **01 Fuzzifikasi Gejala**, **02 18 Rule Base & Agregasi**, dan **03 Defuzzifikasi COG**.
  3. **Katalog 6 Target Penyakit**: Grid kartu statis untuk kode `P01` (Hawar Daun Bakteri / Kresek), `P02` (Blas), `P03` (Bercak Daun Coklat / Brown Spot), `P04` (Tungro), `P05` (Hawar Pelepah Daun / Sheath Blight), dan `P06` (Fusarium / Bakanae).
  4. **Banner CTA Bawah**: Kartu aksen `#9fe870` yang mengarahkan pengguna langsung ke `route('diagnosis.form')`.

---

### 4.2 Halaman Form Diagnosis (`resources/views/diagnosis/form.blade.php`)

- **Route**:
  - Tampil form: `GET /diagnosis/form` (`diagnosis.form`) → `DiagnosisController@create`
  - Proses submit: `POST /diagnosis/proses` (`diagnosis.store`) → `DiagnosisController@store`
- **Data yang Digunakan View**:
  - `$gejalas`: Koleksi `Gejala` dari controller yang diurutkan berdasarkan `kode` (`G01` s.d. `G13`).
  - `$previousFarmers`: Diambil langsung melalui blok `@php` di dalam Blade (`\App\Models\User::orderBy('nama')->pluck('nama')->unique()`) untuk mengisi saran autocomplete nama petani.

#### Alur Interaksi di Halaman Form

1. **Card 1 — Identitas Pengguna / Petani**:
   - Dua pilihan radio (`name="tipe_pengguna"`):
     - `guest` (**Petani Tamu**, terpilih secara default `checked`).
     - `petani` (**Masukkan / Pilih Nama**).
   - Perubahan pilihan memicu `onchange="toggleFarmerInput(this.value)"`:
     - Jika `petani`, kontainer `#farmerInputDiv` dihapus kelas `hidden`-nya dan kursor otomatis fokus ke input `#nama_petani`.
     - Jika `guest`, `#farmerInputDiv` kembali disembunyikan.
   - Input `#nama_petani` terhubung ke `<datalist id="daftarPetani">` sehingga pengguna bisa mengetik nama baru atau memilih nama petani yang pernah tersimpan sebelumnya.
   - Styling pilihan aktif memanfaatkan utility CSS Tailwind `peer hidden` + `peer-checked:*` tanpa membutuhkan manipulasi DOM tambahan.

2. **Card 2 — Daftar 13 Gejala Klinis**:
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
   - **Skenario Validasi Gagal**:
     - Validasi field Laravel (`tipe_pengguna`, `nama_petani`, `gejala`) gagal, **atau**
     - Pengguna memilih minimal satu gejala (`> 0`), tetapi hasil inferensi `FuzzyService` menghasilkan `penyakit_id === null`.
     - Controller mengembalikan `redirect()->back()->withInput()->withErrors(...)`. Halaman form dimuat ulang dan menampilkan banner merah error dari `layouts/app.blade.php`.
   - **Skenario Berhasil**:
     - Controller menyimpan entri baru ke tabel `diagnosis` dan `riwayat_diagnosis` (membuat/mengambil `User` bila mode `petani` diisi nama).
     - Browser diarahkan (`302 Redirect`) ke `route('diagnosis.show', $diagnosis->id)` beserta flash message `session('success')`.

---

### 4.3 Halaman Hasil Diagnosis (`resources/views/diagnosis/result.blade.php`)

- **Route**: `GET /diagnosis/hasil/{id}` (`diagnosis.show`) → `DiagnosisController@show`
- **Data dari Controller**: `$diagnosis` dengan relasi eager-loaded `penyakit.obats` dan `riwayat.petani`. Jika ID tidak ditemukan, Laravel mengembalikan halaman `404`.
- **Struktur & Alur Interaksi**:
  1. **Top Action Bar (`print:hidden`)**:
     - `Kembali ke Form Diagnosis` → `route('diagnosis.form')`
     - `Cetak / Simpan Laporan PDF` → memanggil `window.print()`
     - `Rincian Diagnosis` → `route('diagnosis.details', $diagnosis->id)`
     - `Lihat Semua Riwayat` → `route('diagnosis.history')`
  2. **Hero Result Card**:
     - Menampilkan tanggal diagnosis terformat lokal (`Carbon::parse($diagnosis->tanggal)->translatedFormat('d F Y')`).
     - Menampilkan badge nama petani bila `$diagnosis->riwayat->nama_petani` tersedia.
     - Menampilkan judul hasil utama (`{{ $diagnosis->hasil }}`).
     - Menampilkan deskripsi penyakit (`$diagnosis->penyakit->deskripsi`) bila terdeteksi penyakit, atau pesan kondisi tanaman sehat/normal bila `$diagnosis->penyakit` bernilai `null`.
  3. **Kartu Rekomendasi Penanganan & Pengendalian**:
     - Mengambil koleksi `$obats = $diagnosis->penyakit ? $diagnosis->penyakit->obats : collect([])`.
     - Jika ada obat (`count() > 0`): dirender dalam grid 2 kolom menampilkan `kode`, `nama`, dan `deskripsi` masing-masing rekomendasi penanganan.
     - Jika kosong: menampilkan pesan anjuran umum perawatan drainase dan pemupukan berimbang.

---

### 4.4 Halaman Rincian Diagnosis (`resources/views/diagnosis/details.blade.php`)

- **Route**: `GET /diagnosis/hasil/{id}/rincian` (`diagnosis.details`) → `DiagnosisController@details`
- **Data yang Digunakan View**:
  - `$diagnosis`: Model diagnosis beserta relasi `penyakit.obats` dan `riwayat.petani`.
  - `$resultDetail`: Hasil kalkulasi ulang `FuzzyService::diagnose($diagnosis->data_gejala ?? [])` di controller untuk memperoleh nilai `α` dan `Crisp COG` seluruh 6 kelas penyakit.
  - `$gejalaModels`: Diambil langsung di Blade via `\App\Models\Gejala::all()->keyBy('kode')` guna memetakan kode gejala (`G01`–`G13`) ke deskripsi teksnya.
- **Struktur & Alur Interaksi**:
  1. **Top Action Bar (`print:hidden`)**:
     - `Kembali ke Hasil Utama` → `route('diagnosis.show', $diagnosis->id)`
     - `Cetak / Simpan PDF` → `window.print()`
  2. **Crisp Score Box**:
     - Menampilkan skor kepastian utama `number_format($diagnosis->nilai_crisp, 1)%`.
     - Visualisasi progress bar horizontal dengan lebar dinamis `width: {{ min(100, $diagnosis->nilai_crisp) }}%`.
  3. **Tabel Breakdown Perhitungan Fuzzy Mamdani**:
     - Iterasi `$resultDetail['detail_penyakit']` untuk 6 kelas penyakit (`P01`–`P06`) dengan kolom: **Kode**, **Nama Penyakit**, **α Ringan**, **α Sedang**, **α Berat**, dan **Crisp COG (%)**.
     - Baris penyakit yang menjadi hasil akhir (`$diagnosis->penyakit->kode === $pKode`) ditandai dengan latar hijau transparan (`bg-[#9fe870]/15`), teks tebal, dan ikon bintang (`★`).
  4. **Log Input Gejala (`print:break-inside-avoid`)**:
     - Iterasi `$diagnosis->data_gejala` (cast array dari JSON) menjadi grid 3 kolom.
     - Setiap kartu menampilkan kode, deskripsi (maksimal 2 baris dengan `line-clamp-2`), dan badge intensitas dengan warna dinamis (`match($val)`):
       - `Tidak ada gejala`: kartu diredupkan (`opacity-60`), badge abu-abu.
       - `Ringan`: badge amber.
       - `Sedang`: badge orange.
       - `Berat`: badge merah tebal.

---

### 4.5 Halaman Riwayat Diagnosis (`resources/views/diagnosis/history.blade.php`)

- **Route**:
  - Tampil daftar: `GET /riwayat` (`diagnosis.history`) → `DiagnosisController@history`
  - Hapus satuan: `DELETE /riwayat/{id}` (`diagnosis.destroy`) → `DiagnosisController@destroy`
  - Hapus semua: `DELETE /riwayat` (`diagnosis.destroyAll`) → `DiagnosisController@destroyAll`
- **Data dari Controller**: `$riwayats` berupa `LengthAwarePaginator` (15 item per halaman), diurutkan dari `tanggal` terbaru lalu `id` terbaru, dengan relasi `petani` dan `diagnosis.penyakit`.
- **Struktur & Alur Interaksi**:
  1. **Header Section**: Judul halaman dan tombol aksi `+ Diagnosis Baru` menuju `route('diagnosis.form')`.
  2. **Kondisi Ada Data (`$riwayats->count() > 0`)**:
     - Menampilkan ringkasan jumlah data: `Menampilkan {{ $riwayats->count() }} dari total {{ $riwayats->total() }} catatan diagnosis terakhir`.
     - **Aksi Hapus Semua**: Form `POST` dengan method spoofing `@method('DELETE')` dan `@csrf` menuju `diagnosis.destroyAll`, dilindungi konfirmasi dialog browser `onsubmit="return confirm(...)"`.
     - **Tabel Riwayat**:
       - **No**: Nomor urut konsisten lintas halaman (`$riwayats->firstItem() + $index`).
       - **Tanggal**: Format `d M Y` via Carbon.
       - **Nama Petani / Kelompok**: `$riwayat->nama_petani ?? 'Petani Tamu (Guest)'`.
       - **Hasil Diagnosis Terdeteksi**: Badge hijau emerald (`bg-emerald-100 text-emerald-800`) apabila teks hasil mengandung kata `'Sehat'`, atau badge gelap (`bg-[#0e0f0c] text-[#9fe870]`) apabila terdeteksi penyakit.
       - **Aksi**:
         - Tombol `Lihat →` menuju `route('diagnosis.show', $riwayat->id_diagnosis)`.
         - Tombol ikon tempat sampah (`DELETE` ke `diagnosis.destroy`) dengan konfirmasi `window.confirm(...)`.
     - **Paginasi**: Dirender lewat `{{ $riwayats->links() }}` (memanfaatkan template paginasi Tailwind bawaan Laravel sebagaimana di-scan pada `@source` di `resources/css/app.css`).
  3. **Kondisi Kosong (`@else` / Empty State)**:
     - Menampilkan ilustrasi ikon, pesan `Belum Ada Riwayat Diagnosis`, dan tombol `Mulai Diagnosis Pertama` menuju `route('diagnosis.form')`.

---

## 5. Ringkasan Interaktivitas Client-Side (JavaScript & Fitur Browser)

Aplikasi tidak memuat library JS eksternal (seperti jQuery, Alpine.js, atau Axios). Seluruh interaktivitas dijalankan ringan secara native di browser:

| Fitur / Fungsi | Lokasi | Pemicu | Perilaku |
| :--- | :--- | :--- | :--- |
| `toggleFarmerInput(value)` | `diagnosis/form.blade.php` | `onchange` radio `tipe_pengguna` | Menampilkan `#farmerInputDiv` & memfokuskan `#nama_petani` saat `value === 'petani'`; menyembunyikan saat `guest`. |
| `resetSymptoms()` | `diagnosis/form.blade.php` | `onclick` tombol `Reset Semua Gejala` | Mengatur ulang seluruh input radio dengan `value="Tidak ada gejala"` menjadi `checked = true`. |
| Autocomplete Petani (`<datalist>`) | `diagnosis/form.blade.php` | Mengetik pada `#nama_petani` | Menampilkan saran nama petani yang pernah tersimpan secara native oleh browser. |
| Cetak / Export PDF (`window.print()`) | `diagnosis/result.blade.php`, `diagnosis/details.blade.php` | `onclick` tombol `Cetak / Simpan PDF` | Membuka dialog cetak browser. Elemen navigasi disembunyikan oleh kelas Tailwind `print:hidden`, jarak dirapikan (`print:space-y-6`), dan kartu log gejala dijaga agar tidak terpotong halaman (`print:break-inside-avoid`). |
| Konfirmasi Hapus (`confirm()`) | `diagnosis/history.blade.php` | `onsubmit` form hapus satuan & hapus semua | Menampilkan dialog konfirmasi native browser sebelum request `DELETE` dikirim ke server. |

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

1. **State Input Form Saat Error Validasi**: Controller mengirimkan `withInput()` ketika validasi gagal pada `DiagnosisController@store`, namun elemen radio `tipe_pengguna`, input `nama_petani`, dan radio `gejala[...]` di `diagnosis/form.blade.php` belum menggunakan helper `old(...)`. Akibatnya, saat terjadi error validasi, form kembali ke nilai default (`guest` dan `Tidak ada gejala`).
2. **Query Database di Dalam View Blade**: Terdapat dua query Eloquent yang dijalankan langsung dari file Blade, yakni `User::orderBy('nama')` pada `diagnosis/form.blade.php` dan `Gejala::all()->keyBy('kode')` pada `diagnosis/details.blade.php`.
3. **Navigasi Mobile**: Daftar tautan menu di navbar (`layouts/app.blade.php`) menggunakan kelas `hidden md:flex` dan belum memiliki tombol menu *hamburger/drawer* untuk layar kecil; pengguna perangkat mobile tetap dapat berpindah melalui tombol CTA `Mulai Diagnosis` di navbar serta tautan navigasi pada footer dan konten halaman.
4. **Berkas Tidak Terpakai**: `resources/views/welcome.blade.php` masih tersimpan sebagai template bawaan instalasi Laravel dan tidak dipanggil oleh route mana pun. `resources/js/app.js` juga masih kosong karena seluruh skrip kecil ditulis inline di masing-masing Blade view.
