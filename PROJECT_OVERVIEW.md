# INFRA-DAYA KOTA BANDUNG — PROJECT & TECHNICAL OVERVIEW

Dokumen ini disusun sebagai **Single Source of Truth (SSOT)** dan panduan referensi arsitektur, alur kerja, infrastruktur kode, penanganan error/eksepsi, serta konteks teknis sistem bagi pengembang manusia maupun agen AI (Antigravity/LLM) yang akan melanjutkan pengembangan atau pengujian sistem **INFRA-DAYA**.

---

## 1. Ringkasan Eksekutif & Domain Sistem

* **Nama Proyek**: INFRA-DAYA (Sistem Informasi Pelaporan Kerusakan Infrastruktur Terintegrasi Kota Bandung)
* **Repositori / Kelompok**: `INFRA-DAYA-KELOMPOK BB-SI4802`
* **Instansi Terkait**: Dinas Sumber Daya Air dan Bina Marga (DSDABM) Pemerintah Kota Bandung
* **Fokus Pembangunan**: Sustainable Development Goals (SDG) 9 — *Industri, Inovasi, dan Infrastruktur*
* **Tujuan Utama**: Memangkas birokrasi penanganan infrastruktur publik sipil (jalan, jembatan, trotoar, drainase, PJU) melalui otomatisasi alur dari laporan warga, verifikasi admin, penerbitan Surat Perintah Tugas (SPT) digital ke teknisi lapangan, hingga evaluasi SLA di dashboard eksekutif.

---

## 2. Struktur Pengguna & Model Hak Akses (RBAC)

Sistem membagi pengguna ke dalam 4 peran (*Role*) terautentikasi dan 1 peran publik:

| Peran (Role) | Ruang Lingkup & Tanggung Jawab Utama | Prefix URL | Model & Proteksi Middleware |
| :--- | :--- | :--- | :--- |
| **Warga** (`warga`) | Membuat pengaduan kerusakan infrastruktur dengan pinpoint peta Leaflet dan foto sebelum; memantau status laporan pribadi; membatalkan/mengubah laporan sebelum diverifikasi; memberikan rating & umpan balik setelah selesai. | `/warga/*` | `auth`, `role:warga`, `throttle:10,1` |
| **Admin DSDABM** (`admin`) | Mengelola master wilayah (Kecamatan & Kelurahan); mengelola master kategori infrastruktur & user; memverifikasi kelayakan laporan masuk; menentukan skala prioritas; menerbitkan disposisi penugasan (SPT); mengunduh rekapitulasi data (PDF/Excel). | `/admin/*` | `auth`, `role:admin` |
| **Petugas Lapangan** (`petugas`) | Menerima disposisi penugasan; memanfaatkan navigasi GPS langsung (Google Maps/Waze) ke titik kerusakan; memperbarui progres lapangan; mengunggah foto bukti fisik sesudah pengerjaan dan menyelesaikan tugas. | `/petugas/*` | `auth`, `role:petugas` |
| **Pimpinan Eksekutif** (`pimpinan`) | Memantau KPI kinerja operasional (durasi respon verifikasi, durasi pengerjaan lapangan, tingkat kepatuhan SLA on-time); melihat grafik tren & sebaran spasial; mengunduh dokumen laporan rekapitulasi resmi. | `/pimpinan/*` | `auth`, `role:pimpinan,admin` |
| **Publik / Tamu (Guest)** | Menelusuri peta publik sebaran titik kerusakan se-Kota Bandung (`/peta-publik`); melacak kronologi status tiket laporan secara transparan (`/lacak-tiket/{nomor_tiket}`) tanpa harus registrasi/login. | `/`, `/peta-publik`, `/lacak-tiket` | Terbuka (No auth) |

---

## 3. Alur Kinerja Sistem (Workflows & Lifecycle)

### 3.1 Diagram Siklus Hidup Status Laporan (State Machine)

```mermaid
stateDiagram-v2
    [*] --> menunggu_verifikasi: Warga Mengajukan Laporan
    
    menunggu_verifikasi --> dibatalkan: Warga Membatalkan Laporan
    menunggu_verifikasi --> menunggu_verifikasi: Warga Mengedit Laporan
    menunggu_verifikasi --> ditolak: Admin Menolak (Wajib Alasan)
    menunggu_verifikasi --> diproses: Admin Menyetujui (Tetapkan Prioritas)
    
    diproses --> diproses: Admin Terbitkan Disposisi (Nomor SPT)
    diproses --> sedang_dikerjakan: Petugas Lapangan Mulai Pengerjaan
    
    sedang_dikerjakan --> sedang_dikerjakan: Petugas Update Catatan Progres
    sedang_dikerjakan --> selesai: Petugas Unggah Foto Bukti Sesudah & Selesai
    
    selesai --> [*]: Warga Memberi Umpan Balik (Rating & Komentar)
    ditolak --> [*]
    dibatalkan --> [*]
```

### 3.2 Detail Alur Per Aktor

1. **Alur Pelaporan Warga**:
   * Akses form lapor (`/warga/lapor`).
   * Pilih wilayah secara berjenjang via **Chained Dropdown**: memilih Kecamatan memicu request AJAX ke `/api/wilayah/kecamatan/{id}/kelurahan` untuk mengaktifkan dropdown Kelurahan.
   * Tandai titik kerusakan pada peta interaktif Leaflet.js (menghasilkan `latitude` dan `longitude`).
   * Unggah foto fisik kerusakan sebelum perbaikan (dikonversi dan disimpan ke direktori `storage/app/public/laporan/sebelum`).
   * Sistem meng-generate **Nomor Tiket Unik** dengan format `INFRA-YYYYMMDD-XXXX` (menggunakan database locking untuk mencegah race condition).
   * Status awal: `menunggu_verifikasi`. Record awal dibuat pada tabel `riwayat_status`.

2. **Alur Verifikasi Admin DSDABM**:
   * Meninjau antrean aduan masuk di `/admin/verifikasi`.
   * Jika laporan tidak valid: Admin menolak laporan disertai alasan penolakan wajib. Status berubah ke `ditolak`.
   * Jika laporan valid: Admin menyetujui laporan. Status berubah ke `diproses`. Admin dapat menyesuaikan skala prioritas (`rendah`, `sedang`, `tinggi`).

3. **Alur Disposisi & Surat Perintah Tugas (SPT)**:
   * Admin membuka menu `/admin/disposisi/create` untuk laporan yang berstatus `diproses` dan belum memiliki disposisi.
   * Admin memilih Petugas Lapangan yang berstatus aktif, mengisi instruksi teknis, dan menentukan tenggat waktu (*due date*).
   * Sistem menerbitkan record `disposisi_penugasan` dengan **Nomor SPT Unik** berformat `SPT-YYYYMMDD-XXXX`.
   * Admin dapat mencetak lembar disposisi / Surat Tugas dalam format PDF resmi ber-kop dinas Pemkot Bandung (`/admin/disposisi/{id}/pdf`).

4. **Alur Pengerjaan Petugas Lapangan**:
   * Petugas masuk ke mobile dashboard (`/petugas/tugas`).
   * Membuka detail tugas dan melihat panduan rute navigasi ke koordinat lokasi via Google Maps / Waze.
   * Menekan tombol **Terima Tugas** (`status_penugasan = 'diterima'`).
   * Menekan tombol **Mulai Pengerjaan** (`status_penugasan = 'sedang_dikerjakan'`, status laporan utama ikut sinkron ke `sedang_dikerjakan`).
   * Memperbarui log progres berkala jika perbaikan memerlukan beberapa tahapan.
   * Menyelesaikan perbaikan: Petugas wajib mengunggah **Foto Bukti Sesudah Perbaikan** dan mengisi deskripsi hasil pengerjaan.
   * Status penugasan dan status laporan berubah menjadi `selesai`. Field `selesai_at` dicatat secara otomatis.

5. **Alur Umpan Balik Warga**:
   * Warga menerima notifikasi/pembaruan bahwa laporan telah selesai.
   * Warga dapat melihat foto komparasi *Before vs After* di `/warga/laporan/{id}` atau `/lacak-tiket/{nomor_tiket}`.
   * Warga memberikan rating kepuasan (1 sampai 5 bintang) beserta ulasan tekstual (`umpan_balik`).

6. **Alur Monitoring Pimpinan Eksekutif**:
   * Pimpinan memantau metrik SLA di `/pimpinan/dashboard`:
     * Waktu Respon Verifikasi (jam)
     * Rata-rata Durasi Perbaikan (hari)
     * Rasio Kepatuhan SLA On-Time (%)
     * Skor Rata-rata Kepuasan Publik
   * Mengamati grafik tren bulanan dan sebaran per kecamatan.
   * Mengunduh Rekapitulasi Eksekutif (Excel tabular atau PDF Landscape formal bertanda tangan Kepala Dinas).

---

## 4. Infrastruktur & Arsitektur Kode

### 4.1 Tumpukan Teknologi (Tech Stack)

* **Backend**: Laravel 11.x (PHP 8.2+)
* **Database**: SQLite (Local Dev, Testing & Dusk), MySQL / MariaDB (Production Staging)
* **Frontend**: Laravel Blade Engine, Tailwind CSS 3.x, Alpine.js
* **Pemetaan & Geospasial**: Leaflet.js, OpenStreetMap Tiles
* **Visualisasi Grafik**: Chart.js 4.x
* **Generator Dokumen**: `barryvdh/laravel-dompdf` (PDF Engine), `maatwebsite/excel` (Excel Engine)
* **Pengujian Otomatis**: PHPUnit 10.x, Laravel Dusk (Chromium Driver)

### 4.2 Pola Desain (Service-Layer Architecture)

Sistem menerapkan prinsip pemisahan tanggung jawab (*Separation of Concerns*) dengan menempatkan seluruh *business rules* pada lapisan **Service**, menjaga *Controller* tetap ramping (*skinny controllers*):

```
HTTP Request
     │
     ▼
[Route Middleware: auth, role, throttle]
     │
     ▼
[FormRequest Validation: rules, sanitize, custom messages]
     │
     ▼
[Controller: HTTP Orchestration]
     │
     ▼
[Service Layer: Business Logic, DB Transactions, Model Mutex]
     │
     ▼
[Eloquent Models & Query Builder]
     │
     ▼
[Database / Storage Disk]
```

Daftar Service Inti (`app/Services/`):
* `WilayahService.php`: Logika CRUD kecamatan & kelurahan, paginasi, pencarian, dan penegakan integritas relasi wilayah.
* `LaporanService.php`: Siklus lengkap laporan kerusakan, generator nomor tiket atomic, komparasi status, pembatalan, dan verifikasi admin.
* `DisposisiService.php`: Logika pembagian tugas, penomoran SPT unik, relasi laporan-petugas, dan generator PDF.
* `PetugasService.php`: Manajemen akun teknisi, pencegahan IDOR, state machine penugasan lapangan (`ditugaskan` -> `diterima` -> `sedang_dikerjakan` -> `selesai`).
* `DashboardSlaService.php`: Agregasi statistik, perhitungan durasi jam/hari, rasio SLA on-time, dan data agregat untuk Chart.js.
* `RekapService.php`: Filter multi-dimensi untuk ekspor laporan berkala.
* `FileUploadService.php`: Sanitasi ekstensi file, validasi MIME type, dan penyimpanan gambar ke disk `public`.
* `UserLogService.php`: Pencatatan jejak audit (aktivasi/nonaktivasi user, perubahan role, verifikasi).

### 4.3 Struktur Direktori Kunci

```
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/         # KecamatanController, KelurahanController, VerifikasiController, dll.
│   │   │   ├── Api/           # WilayahController (Chained dropdown endpoint)
│   │   │   ├── Auth/          # Breeze Authentication Controllers
│   │   │   ├── Petugas/       # TugasController (Alur kerja lapangan)
│   │   │   ├── Publik/        # PetaPublikController, TrackingController
│   │   │   └── Warga/         # LaporanController, UmpanBalikController
│   │   ├── Middleware/        # EnsureUserRole, EnsureUserActive
│   │   └── Requests/          # FormRequest terisolasi (KecamatanRequest, KelurahanRequest, LaporanKerusakanRequest, dll.)
│   ├── Models/                # Kecamatan, Kelurahan, LaporanKerusakan, DisposisiPenugasan, User, UserLog, dll.
│   └── Services/              # Lapisan logika bisnis independen
├── database/
│   ├── migrations/            # Migrasi skema database terurut kronologis
│   └── seeders/               # WilayahSeeder (30 Kec, 151 Kel), UserSeeder, DemoLaporanSeeder, dll.
├── resources/
│   ├── views/                 # Blade templates dikelompokkan berdasarkan peran aktor
│   │   ├── admin/             # Kelola wilayah, user, verifikasi, disposisi, rekap
│   │   ├── components/        # Blade layout components (admin-layout, warga-layout, dll.)
│   │   ├── petugas/           # Antarmuka lapangan mobile-friendly
│   │   ├── publik/            # Peta publik Leaflet & pelacakan nomor tiket
│   │   └── warga/             # Form lapor, chained dropdown wilayah, riwayat
├── routes/
│   ├── web.php                # Rute web terproteksi grup role
│   └── auth.php               # Rute autentikasi Laravel Breeze
└── tests/
    ├── Browser/               # Laravel Dusk E2E Tests (PBI01, PBI02, PBI03)
    └── Feature/               # PHPUnit Feature Tests (111+ test cases)
```

---

## 5. Penanganan Error & Eksepsi (Exception Handling & Integrity)

Sistem menerapkan pertahanan berlapis untuk menjamin konsistensi data dan integritas keamanan:

### 5.1 Integritas Relasional & Penolakan Hapus (Foreign Key Protection)
* **Kecamatan dengan Kelurahan Terikat**:
  * Implementasi pada `WilayahService::deleteKecamatan()`.
  * Jika kecamatan masih memiliki relasi kelurahan (`$kecamatan->kelurahan()->exists()`), sistem melempar `RuntimeException('Kecamatan tidak dapat dihapus karena masih memiliki data kelurahan.')`.
  * Controller menangkap eksepsi ini dan mengembalikan redirect flash session `error` dengan status HTTP yang aman tanpa membocorkan stack trace database.
* **Kelurahan dengan Laporan Terikat**:
  * Implementasi pada `WilayahService::deleteKelurahan()`.
  * Jika kelurahan masih digunakan dalam tabel `laporan_kerusakan`, sistem melempar `RuntimeException('Kelurahan tidak dapat dihapus karena masih digunakan dalam laporan kerusakan.')`.
* **Proteksi Admin & Petugas Aktif**:
  * `User::isLastActiveAdmin()` mencegah penghapusan atau penonaktifan admin jika sistem hanya menyisakan 1 admin aktif.
  * `PetugasService::toggleStatus()` memblokir penonaktifan akun petugas yang masih memiliki penugasan aktif (`status_penugasan != 'selesai'`).

### 5.2 Validasi Cross-Field & Sanitasi Request
* **Sinkronisasi Wilayah Hierarkis (Chained Dropdown Validation)**:
  * Pada `LaporanKerusakanRequest::withValidator()`, sistem memeriksa apakah `kelurahan_id` yang dikirimkan benar-benar terdaftar di bawah `kecamatan_id` yang dipilih.
  * Mencegah eksploitasi manipulasi parameter (*Parameter Tampering*), misalnya memilih Kecamatan Coblong namun menyuntikkan ID Kelurahan Malabar (Kecamatan Lengkong).
* **Batasan Ukuran & Tipe Kolom**:
  * `kode_kecamatan` dan `kode_kelurahan` bertipe `varchar(10)` (`max:10`). Input kode dibatasi ketat dan divalidasi keunikan formatnya.
  * Nilai kolom `prioritas` dibatasi oleh enum `['rendah', 'sedang', 'tinggi']`. Setiap input di luar ini dinormalisasi oleh `LaporanService` guna mencegah kegagalan *Check Constraint* SQLite.

### 5.3 Transaksi Database Atomik & Concurrency Locking
* Seluruh operasi multi-tabel dibungkus di dalam `DB::transaction(function () { ... })`.
* Pembuatan nomor urut tiket (`generateNomorTiket`) dan surat tugas (`generateNomorSuratTugas`) menggunakan `->lockForUpdate()` untuk mencegah duplikasi nomor tiket saat diakses bersamaan oleh ribuan warga (*race condition*).
* Jika terjadi galat di tengah alur (misalnya penyimpanan fisik foto gagal), transaksi database di-*rollback* otomatis secara utuh.

### 5.4 Proteksi Keamanan Web (Security Hardening)
* **Pencegahan IDOR (Insecure Direct Object Reference)**:
  * Pada `PetugasService::getTugasDetail()`, sistem memvalidasi `$disposisi->petugas_id === $petugasId`. Upaya petugas mengakses ID penugasan milik orang lain langsung ditolak dengan `HttpException(403)`.
  * Warga hanya diizinkan mengedit atau membatalkan laporannya sendiri yang masih berstatus `menunggu_verifikasi`.
* **Pencegahan XSS (Cross-Site Scripting)**:
  * Seluruh input teks (nama, judul, deskripsi patokan, catatan verifikator) disanitasi.
  * Label popup Leaflet.js di-*escape* secara eksplisit untuk mencegah injeksi script jahat via geolokasi.
* **Rate Limiting Anti-Spam**:
  * Endpoint POST `/warga/lapor` dilindungi middleware `throttle:10,1` (maksimal 10 request per menit per alamat IP).
* **Keamanan Unggah File**:
  * File wajib berupa gambar asli (`mimes:jpg,jpeg,png,webp`, ukuran maksimal 5MB).
  * Nama file di-hash acak (`Str::random(40)`) untuk mencegah *Directory Traversal Attack*.

---

## 6. Arsitektur & Pelaksanaan Pengujian Otomatis

Sistem INFRA-DAYA memiliki cakupan pengujian ganda yang komprehensif:

### 6.1 Unit & Feature Testing (PHPUnit)
* **Total**: 111+ Feature Tests aktif di direktori `tests/Feature/`.
* Menguji fungsionalitas backend, aturan validasi, penolakan akses tidak sah, integritas model, proteksi XSS, dan generator dokumen.
* Seluruh test case Feature terverifikasi **100% PASS**.

### 6.2 End-to-End Browser Testing (Laravel Dusk)
Pengujian Dusk mengemulasikan interaksi nyata di browser Chrome dengan dukungan observasi kasat mata:
* **Fitur Visual**:
  * Seluruh test case menggunakan `$browser->maximize()`.
  * Menggunakan `$browser->typeSlowly($selector, $text, 120)` sehingga efek pengetikan karakter tampak menyerupai manusia.
  * Dilengkapi `$browser->pause(...)` setelah aksi klik modal, dropdown, dan submit agar penguji dapat mengamati transisi UI secara langsung.

* **Daftar Modul Dusk**:
  * **PBI-01 (Master Kecamatan)**: 14 Test Cases (`TC01_01` s/d `TC01_14`) di `tests/Browser/PBI01/`.
  * **PBI-02 (Master Kelurahan)**: 17 Test Cases (`TC02_01` s/d `TC02_17`) di `tests/Browser/PBI02/`.
  * **PBI-03 (Chained Dropdown Wilayah Form Lapor Warga)**: 10 Test Cases (`TC03_01` s/d `TC03_10`) di `tests/Browser/PBI03/`.

---

## 7. Catatan Teknis, Environment & Panduan Eksekusi

### 7.1 Kredensial Akun Seeder Bawaan (Default Demo)

| Role | Email Login | Password | Keterangan |
| :--- | :--- | :--- | :--- |
| **Admin** | `admin@infradaya.bandung.go.id` | `password` | Administrator Utama DSDABM Kota Bandung |
| **Pimpinan** | `pimpinan@infradaya.bandung.go.id` | `password` | Kepala Dinas / Eksekutif DSDABM |
| **Petugas** | `petugas@infradaya.bandung.go.id` | `password` | Petugas Lapangan Tim Reaksi Cepat |
| **Warga** | `warga@infradaya.bandung.go.id` | `password` | Akun Warga Terverifikasi |

### 7.2 Menjalankan Aplikasi Secara Lokal
1. Pastikan server web lokal aktif:
   ```powershell
   php artisan serve --host=127.0.0.1 --port=8000
   ```
2. Reset dan isi database jika diperlukan:
   ```powershell
   php artisan migrate:fresh --seed
   ```
3. Membuat symbolic link storage (jika belum ada):
   ```powershell
   php artisan storage:link
   ```

### 7.3 Menjalankan Pengujian Dusk
1. Pastikan server lokal `127.0.0.1:8000` sedang berjalan di terminal latar belakang.
2. Jalankan test case Dusk spesifik dengan mode browser visual:
   ```powershell
   # Contoh menjalankan PBI-01
   php artisan dusk --browse tests/Browser/PBI01/TC01_01_BukaMenuKelolaKecamatanTest.php

   # Contoh menjalankan suite PBI-02
   php artisan dusk --browse tests/Browser/PBI02

   # Contoh menjalankan suite PBI-03
   php artisan dusk --browse tests/Browser/PBI03
   ```
> [!IMPORTANT]
> Karena test case Dusk memanfaatkan `DatabaseMigrations`, database akan di-reset saat eksekusi test selesai. Untuk kembali mengeksplorasi aplikasi secara manual di browser setelah test Dusk dijalankan, jalankan kembali perintah `php artisan migrate --seed`.

### 7.4 Batasan & Aturan Khusus Repositori (AI Guardrails)
* **JANGAN** pernah melakukan `git commit`, `git push`, atau `git merge` secara otomatis tanpa persetujuan eksplisit dari pengguna.
* Saat menambahkan migration baru, selalu pastikan tipe data kompatibel dengan SQLite dan MySQL/MariaDB.
* Hindari penggunaan raw SQL yang bergantung pada dialek khusus database tertentu agar pengujian in-memory/SQLite tetap berjalan mulus.
