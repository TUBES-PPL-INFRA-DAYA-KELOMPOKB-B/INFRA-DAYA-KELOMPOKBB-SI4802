# Product Requirements Document (PRD) — Sprint 2
## `[IFD-35]` PBI-34: Grafik Tren per Periode
### Sistem Pelaporan Kerusakan Infrastruktur Kota Bandung (INFRA-DAYA)

---

## 1. Informasi Dokumen

| Atribut | Detail |
| :--- | :--- |
| **Nama Proyek** | INFRA-DAYA (`PPL-Tubes-InfraDaya`) — Sistem Pelaporan Kerusakan Infrastruktur Kota Bandung (SDG 9) |
| **Dokumen** | Product Requirements Document (PRD) — SCRUM Sprint 2 |
| **Issue Key / ID PBI** | `[IFD-35]` **PBI-34 — Grafik tren per periode** |
| **Use Case Induk** | `UC-09` (bagian dari Dashboard Analitik & SLA) |
| **Assignee / PIC** | **Wahyu Wijaya** (NIM: `102022400125`) |
| **Reporter (Jira)** | Maurellio Christopher Yonathan |
| **Tipe & Prioritas** | Task — Medium |
| **Status Awal Jira** | To Do (Created: 27/Oct/2026, Updated: 07/Nov/2026) |
| **Stack Teknologi** | Laravel 11.x, PHP 8.2+, MySQL/MariaDB, Blade + Tailwind CSS, Chart.js 4.x, PHPUnit, Laravel Dusk |

---

## 2. Ringkasan Produk & User Story

### 2.1 User Story
> **Sebagai** Pimpinan Dinas Sumber Daya Air dan Bina Marga (DSDABM) Kota Bandung atau Wali Kota Bandung,  
> **saya bisa** melihat grafik tren laporan kerusakan infrastruktur berdasarkan periode tertentu, seperti harian, mingguan, bulanan, atau tahunan,  
> **sehingga** saya dapat mengetahui perkembangan jumlah laporan kerusakan dari waktu ke waktu, melihat pola peningkatan atau penurunan aduan, serta membantu proses evaluasi dan pengambilan keputusan terkait penanganan infrastruktur di Kota Bandung.

### 2.2 Tujuan & Batasan Ruang Lingkup
- **Tujuan**: Menyediakan visualisasi grafik tren jumlah aduan kerusakan infrastruktur yang dinamis berdasarkan pilihan jenis periode (**Harian, Mingguan, Bulanan, Tahunan**) serta filter rentang tanggal kustom pada halaman Dashboard Analitik.
- **Aktor Terotorisasi (RBAC)**:
  - **Pimpinan DSDABM / Wali Kota (`role = pimpinan`)**: Dapat mengakses halaman Dashboard Analitik dan berinteraksi penuh dengan Grafik Tren Laporan.
  - **Admin DSDABM (`role = admin`)**: Dapat melihat Grafik Tren Laporan melalui dashboard sesuai hak akses Admin.
  - **Warga / Petugas / Guest**: Tidak memiliki hak akses ke fitur ini; pengguna yang belum login (`guest`) otomatis diarahkan ke halaman `/login`.
- **Jaminan Integritas Data (*Read-Only*)**: Seluruh proses pada PBI-34 hanya melakukan operasi pembacaan (`READ`) dan tidak boleh mengubah atau menghapus data laporan yang tersimpan di database (`AC04-15`).

---

## 3. Flow Proses Bisnis

### 3.1 Alur Proses Bisnis Detail
1. Pimpinan DSDABM atau Wali Kota Bandung membuka halaman Dashboard Analitik melalui sistem INFRA-DAYA.
2. Sistem memeriksa sesi autentikasi dan memastikan pengguna memiliki hak akses sebagai Pimpinan atau Admin DSDABM.
3. Sistem mengambil data laporan kerusakan dari tabel `laporan_kerusakan`, terutama informasi tanggal laporan dibuat (`created_at`).
4. Sistem menampilkan grafik tren laporan kerusakan berdasarkan data yang tersedia (periode bawaan dashboard).
5. Pimpinan memilih jenis periode yang ingin ditampilkan, yaitu **harian**, **mingguan**, **bulanan**, atau **tahunan**.
6. Pimpinan memilih rentang tanggal (`tanggal_mulai` s/d `tanggal_akhir`) untuk menentukan data yang ingin dianalisis.
7. Sistem memproses dan memvalidasi kriteria periode serta rentang tanggal yang dipilih.
8. Sistem mengelompokkan jumlah laporan berdasarkan tanggal, minggu, bulan, atau tahun.
9. Sistem menghitung jumlah laporan yang masuk pada setiap kelompok periode.
10. Sistem menampilkan hasil pengolahan dalam bentuk grafik tren laporan kerusakan.
11. Pimpinan dapat melihat perubahan jumlah laporan dari satu periode ke periode lainnya (beserta *tooltip* pada tiap titik grafik).
12. Jika data tersedia, sistem menampilkan grafik sesuai periode yang dipilih.
13. Jika tidak terdapat data laporan, sistem menampilkan informasi bahwa belum ada data pada periode tersebut.

### 3.2 Diagram Alur Proses Sederhana

```mermaid
flowchart TD
    A[Pimpinan / Admin buka menu Dashboard Analitik] --> B{Sesi Login & Hak Akses Valid?}
    B -- Belum Login --> C[Redirect ke Halaman Login]
    B -- Role Tidak Berwenang --> D[Tolak Akses / 403]
    B -- Valid --> E[Ambil Data Laporan dari DB]
    E --> F{Koneksi DB Normal?}
    F -- Gagal --> G[Tampilkan Pesan Gagal Memuat Grafik]
    F -- Normal --> H[Tampilkan Grafik Tren Periode Default]
    H --> I[Pengguna Pilih Jenis Periode & Rentang Tanggal]
    I --> J{Format & Rentang Tanggal Valid?}
    J -- Tidak Valid / Awal > Akhir --> K[Tolak Filter & Tampilkan Pesan Kesalahan]
    J -- Valid --> L[Kelompokkan & Hitung Laporan per Periode]
    L --> M{Data Tersedia?}
    M -- Ya --> N[Render Grafik Tren + Tooltip + Info Jumlah Aduan]
    M -- Tidak --> O[Tampilkan Informasi Data Belum Tersedia]
```

---

## 4. Spesifikasi Antarmuka & Komponen UI (Mockup)

| Halaman / Komponen | Fungsi |
| :--- | :--- |
| **Halaman Dashboard Analitik** | Menampilkan informasi statistik dan grafik tren kerusakan infrastruktur di Kota Bandung. |
| **Grafik Tren Laporan** | Menampilkan perubahan jumlah laporan kerusakan berdasarkan periode waktu tertentu (Chart.js Line/Bar Chart). |
| **Filter Jenis Periode** | Memungkinkan pengguna memilih tampilan **Harian**, **Mingguan**, **Bulanan**, atau **Tahunan**. |
| **Filter Rentang Tanggal** | Memungkinkan pengguna menentukan rentang waktu (`tanggal_mulai` & `tanggal_akhir`) laporan yang ingin dianalisis. |
| **Sumbu Waktu (X)** | Menampilkan label tanggal, minggu, bulan, atau tahun sesuai jenis periode yang dipilih. |
| **Sumbu Jumlah Laporan (Y)** | Menampilkan jumlah laporan kerusakan yang masuk pada setiap titik periode. |
| **Informasi Jumlah Aduan** | Menampilkan ringkasan total jumlah laporan yang masuk pada periode yang sedang dipilih. |
| **Tooltip Grafik** | Menampilkan informasi detail jumlah laporan ketika pengguna memilih atau mengarahkan kursor pada titik grafik. |
| **Notifikasi Sistem** | Memberikan informasi apabila grafik berhasil ditampilkan, data tidak tersedia (*empty state*), tanggal tidak valid, atau terjadi kesalahan sistem. |

---

## 5. Spesifikasi Use Case (`UC-09`)

| Komponen | Deskripsi |
| :--- | :--- |
| **ID** | UC-09 (bagian dari Dashboard Analitik & SLA) |
| **Nama** | Menampilkan Grafik Tren Laporan Kerusakan per Periode |
| **Aktor** | Pimpinan DSDABM / Wali Kota Bandung dan Admin DSDABM |
| **Tujuan** | Memudahkan pengguna melihat perkembangan jumlah laporan kerusakan infrastruktur dari waktu ke waktu berdasarkan periode tertentu. |
| **Trigger** | Pengguna membuka menu Dashboard Analitik dan memilih fitur Grafik Tren Laporan. |
| **Prasyarat** | Pengguna telah login ke sistem INFRA-DAYA dan memiliki hak akses untuk melihat dashboard analitik. Data laporan telah tersedia di database. |
| **Input** | Jenis periode (`harian`, `mingguan`, `bulanan`, `tahunan`) dan rentang tanggal (`tanggal_mulai`, `tanggal_akhir`) yang dipilih pengguna. |
| **Output** | Grafik tren jumlah laporan kerusakan berdasarkan periode yang dipilih. |
| **Kondisi Akhir Berhasil** | Sistem berhasil mengolah dan menampilkan grafik tren laporan sesuai periode yang dipilih. |
| **Kondisi Akhir Gagal** | Sistem gagal mengambil atau mengolah data sehingga grafik tidak dapat ditampilkan dengan benar. |

### Alur Alternatif & Penanganan Exception

| Kondisi | Respons Sistem |
| :--- | :--- |
| **Pengguna belum login** | Mengarahkan pengguna ke halaman login karena dashboard hanya dapat diakses oleh pengguna yang memiliki hak akses. |
| **Pengguna tidak memiliki hak akses** | Sistem menolak akses ke halaman Dashboard Analitik. |
| **Tidak ada data laporan** | Sistem menampilkan informasi bahwa belum terdapat data laporan untuk ditampilkan. |
| **Pengguna tidak memilih jenis periode** | Sistem menggunakan periode bawaan (*default*, misal: bulanan) yang telah ditentukan pada dashboard. |
| **Format periode tanggal tidak valid** | Sistem menolak kriteria tanggal dan menampilkan pesan bahwa rentang tanggal tidak valid. |
| **Tanggal awal lebih besar dari tanggal akhir** | Sistem menampilkan pesan kesalahan dan meminta pengguna memperbaiki rentang tanggal. |
| **Pengguna mengubah jenis periode** | Sistem memperbarui pengelompokan data dan menampilkan grafik sesuai periode terbaru. |
| **Data laporan tidak ditemukan pada periode tertentu** | Sistem menampilkan grafik/area grafik dengan informasi bahwa tidak ada laporan pada periode tersebut. |
| **Koneksi database mengalami gangguan** | Sistem menampilkan pesan bahwa data grafik gagal dimuat dan meminta pengguna mencoba kembali. |

---

## 6. Kriteria Penerimaan (Acceptance Criteria)

| ID | Kriteria Penerimaan |
| :--- | :--- |
| **AC04-01** | Grafik tren hanya dapat diakses oleh pengguna yang telah login dan memiliki hak akses Dashboard Analitik. |
| **AC04-02** | Sistem dapat mengambil data laporan dari tabel `laporan_kerusakan`. |
| **AC04-03** | Sistem menggunakan informasi tanggal laporan (`created_at`) untuk menghasilkan grafik tren. |
| **AC04-04** | Sistem menyediakan pilihan periode **harian**, **mingguan**, **bulanan**, dan **tahunan**. |
| **AC04-05** | Sistem menyediakan filter rentang tanggal untuk menentukan data yang ingin ditampilkan. |
| **AC04-06** | Sistem dapat mengelompokkan jumlah laporan berdasarkan jenis periode yang dipilih. |
| **AC04-07** | Sistem dapat menghitung jumlah laporan yang masuk pada setiap periode. |
| **AC04-08** | Sistem menampilkan grafik tren dengan sumbu waktu (X) dan jumlah laporan (Y). |
| **AC04-09** | Sistem memperbarui grafik apabila pengguna mengubah jenis periode. |
| **AC04-10** | Sistem memperbarui grafik apabila pengguna mengubah rentang tanggal. |
| **AC04-11** | Sistem menampilkan informasi jumlah laporan berdasarkan periode yang dipilih. |
| **AC04-12** | Sistem menampilkan informasi apabila tidak terdapat laporan pada periode yang dipilih. |
| **AC04-13** | Sistem menolak rentang tanggal yang tidak valid. |
| **AC04-14** | Sistem menampilkan pesan kesalahan apabila terjadi kegagalan saat mengambil data dari database. |
| **AC04-15** | Sistem tidak mengubah atau menghapus data laporan ketika pengguna melihat grafik tren. |

---

## 7. Desain Database & Aturan Pengolahan Data

### 7.1 Tabel yang Berkaitan (Seluruhnya Operasi `Read`)

| Tabel | Keterkaitan dengan PBI-34 | Operasi |
| :--- | :--- | :---: |
| `laporan_kerusakan` | Menyediakan data utama laporan kerusakan, terutama tanggal laporan dibuat (`created_at`) untuk menghitung tren aduan berdasarkan periode. | Read |
| `users` | Mengambil informasi pengguna yang melakukan login untuk memastikan hak akses dashboard. | Read |
| `kategori_infrastruktur` | Menyediakan informasi kategori infrastruktur untuk kebutuhan pengelompokan laporan apabila diperlukan. | Read |
| `kelurahan` | Mengambil informasi kelurahan tempat laporan kerusakan dibuat. | Read |
| `kecamatan` | Menyediakan informasi wilayah kecamatan yang terhubung dengan laporan melalui tabel `kelurahan`. | Read |

### 7.2 Struktur Tabel Utama: `laporan_kerusakan`

| Kolom | Tipe | Keterangan |
| :--- | :--- | :--- |
| `id` | `BIGINT, PK, Auto Increment` | Identitas utama laporan kerusakan. |
| `nomor_tiket` | `VARCHAR(50), UNIQUE` | Nomor tiket unik untuk mengidentifikasi laporan. |
| `warga_id` | `BIGINT, FK (users.id)` | Identitas warga yang membuat laporan. |
| `kelurahan_id` | `BIGINT, FK (kelurahan.id)` | Identitas kelurahan lokasi kerusakan. |
| `kategori_id` | `BIGINT, FK (kategori_infrastruktur.id)` | Identitas kategori infrastruktur yang mengalami kerusakan. |
| `judul` | `VARCHAR(255)` | Judul laporan kerusakan. |
| `status` | `ENUM` | Status laporan (`menunggu_verifikasi`, `diproses`, `selesai`, `ditolak`). |
| `created_at` | `TIMESTAMP` | Waktu laporan dibuat — **dasar utama pengelompokan tren berdasarkan periode**. |
| `updated_at` | `TIMESTAMP` | Waktu terakhir data laporan diperbarui. |

### 7.3 Tabel Referensi (Foreign Keys) & Relasi

| Tabel | Kolom | Tipe | Keterangan |
| :--- | :--- | :--- | :--- |
| `users` | `id` | `BIGINT, PK` | Identitas pengguna sistem. |
| `users` | `role` | `ENUM` | Menentukan peran pengguna yang dapat mengakses dashboard. |
| `kategori_infrastruktur` | `id` | `BIGINT, PK` | Identitas master kategori infrastruktur. |
| `kelurahan` | `id` | `BIGINT, PK` | Identitas kelurahan tempat laporan dibuat. |
| `kelurahan` | `kecamatan_id` | `BIGINT, FK` | Relasi kelurahan terhadap kecamatan induknya. |
| `kecamatan` | `id` | `BIGINT, PK` | Identitas kecamatan di Kota Bandung. |

**Relasi Antar Tabel:**
- `laporan_kerusakan.warga_id` → `users.id`
- `laporan_kerusakan.kategori_id` → `kategori_infrastruktur.id`
- `laporan_kerusakan.kelurahan_id` → `kelurahan.id`
- `kelurahan.kecamatan_id` → `kecamatan.id`

### 7.4 Aturan Pengolahan Data Grafik Tren

| Jenis Periode | Dasar Pengelompokan Data | Contoh Tampilan Label Sumbu X |
| :--- | :--- | :--- |
| **Harian** (`harian`) | Berdasarkan tanggal laporan dibuat (`DATE(created_at)`). | `1 November`, `2 November`, `3 November` |
| **Mingguan** (`mingguan`) | Berdasarkan minggu laporan dibuat. | `Minggu ke-1`, `Minggu ke-2`, `Minggu ke-3` |
| **Bulanan** (`bulanan`) | Berdasarkan bulan laporan dibuat. | `Januari`, `Februari`, `Maret` |
| **Tahunan** (`tahunan`) | Berdasarkan tahun laporan dibuat. | `2024`, `2025`, `2026` |

---

## 8. Rencana Pengujian, Test Case, & Automatic Testing

### 8.1 Data Uji (Fixtures)

| Alias | Kondisi Awal |
| :--- | :--- |
| `PIM1` | Akun Pimpinan DSDABM atau Wali Kota yang telah login dan memiliki hak akses dashboard. |
| `ADM1` | Akun Admin DSDABM yang telah login dan memiliki hak akses dashboard. |
| `GUEST` | Pengguna anonim yang belum login ke sistem. |
| `LAP1` | Laporan dengan nomor tiket `INFRA-001` yang dibuat pada `1 November 2026`. |
| `LAP2` | Laporan dengan nomor tiket `INFRA-002` yang dibuat pada `2 November 2026`. |
| `LAP3` | Laporan dengan nomor tiket `INFRA-003` yang dibuat pada `3 November 2026`. |
| `LAP4` | Laporan dengan nomor tiket `INFRA-004` yang dibuat pada `5 November 2026`. |
| `PERIODE_HARIAN` | Periode tanggal `1–5 November 2026`. |
| `PERIODE_MINGGUAN` | Periode minggu pertama `November 2026`. |
| `PERIODE_BULANAN` | Periode `November 2026`. |
| `PERIODE_TAHUNAN` | Periode tahun `2026`. |
| `PERIODE_KOSONG` | Rentang tanggal yang tidak memiliki data laporan. |
| `PERIODE_INVALID` | Rentang tanggal dengan tanggal awal lebih besar daripada tanggal akhir. |

### 8.2 Tabel Kasus Pengujian (Test Cases — 13 TC)

| ID | Jenis | Prasyarat | Langkah Pengujian | Input Data | Expected Output |
| :--- | :---: | :--- | :--- | :--- | :--- |
| **TC04-01** | Normal | `PIM1` telah login | Buka halaman Dashboard Analitik. | `PIM1` | Sistem menampilkan halaman dashboard dan grafik tren laporan. |
| **TC04-02** | Normal | `PIM1` login dan data tersedia | Pilih periode harian. | `PERIODE_HARIAN` | Sistem menampilkan jumlah laporan berdasarkan tanggal. |
| **TC04-03** | Normal | `PIM1` login dan data tersedia | Pilih periode mingguan. | `PERIODE_MINGGUAN` | Sistem mengelompokkan laporan berdasarkan minggu. |
| **TC04-04** | Normal | `PIM1` login dan data tersedia | Pilih periode bulanan. | `PERIODE_BULANAN` | Sistem menampilkan jumlah laporan berdasarkan bulan. |
| **TC04-05** | Normal | `PIM1` login dan data tersedia | Pilih periode tahunan. | `PERIODE_TAHUNAN` | Sistem menampilkan jumlah laporan berdasarkan tahun. |
| **TC04-06** | Normal | `PIM1` login dan data tersedia | Pilih rentang tanggal tertentu. | `PERIODE_HARIAN` | Sistem menampilkan grafik sesuai rentang tanggal yang dipilih. |
| **TC04-07** | Normal | `PIM1` login dan data tersedia | Periksa jumlah laporan pada setiap periode. | `LAP1`, `LAP2`, `LAP3`, `LAP4` | Sistem menampilkan total 4 laporan dengan pengelompokan tanggal yang sesuai. |
| **TC04-08** | Normal | `PIM1` login dan grafik telah ditampilkan | Ubah jenis periode grafik. | Harian menjadi bulanan | Sistem memperbarui grafik sesuai jenis periode terbaru. |
| **TC04-09** | Exception | `PIM1` login | Pilih rentang tanggal tanpa laporan. | `PERIODE_KOSONG` | Sistem menampilkan informasi bahwa data laporan tidak ditemukan. |
| **TC04-10** | Exception | `PIM1` login | Masukkan rentang tanggal tidak valid. | `PERIODE_INVALID` | Sistem menolak periode dan menampilkan pesan kesalahan. |
| **TC04-11** | Exception | `GUEST` belum login | Akses halaman grafik tren secara langsung. | Request tanpa sesi login | Sistem mengarahkan pengguna ke halaman login atau menolak akses. |
| **TC04-12** | Exception | `PIM1` login; database tidak tersedia | Buka grafik ketika koneksi database mengalami gangguan. | Simulasi database error | Sistem menampilkan pesan kegagalan pemuatan grafik. |
| **TC04-13** | Normal | `ADM1` telah login | Buka grafik tren melalui dashboard. | `ADM1` | Sistem menampilkan grafik sesuai hak akses Admin. |

### 8.3 Pemetaan Skenario Test (9 Skenario)

| ID Scenario | Jenis | Skenario | Test Case yang Dicakup |
| :--- | :---: | :--- | :--- |
| **TS04-01** | Normal | Pengguna berhasil membuka Dashboard Analitik dan melihat grafik tren laporan. | `TC04-01` |
| **TS04-02** | Normal | Sistem berhasil menampilkan tren laporan berdasarkan periode harian, mingguan, bulanan, dan tahunan. | `TC04-02`, `TC04-03`, `TC04-04`, `TC04-05` |
| **TS04-03** | Normal | Sistem berhasil menyaring dan mengelompokkan data laporan berdasarkan rentang tanggal yang dipilih. | `TC04-06` |
| **TS04-04** | Normal | Sistem berhasil menghitung jumlah laporan dan menampilkan data pada grafik sesuai periode. | `TC04-07` |
| **TS04-05** | Normal | Sistem memperbarui grafik ketika pengguna mengubah jenis periode. | `TC04-08` |
| **TS04-06** | Exception | Sistem menampilkan informasi yang sesuai ketika tidak terdapat data atau periode yang dipilih tidak valid. | `TC04-09`, `TC04-10` |
| **TS04-07** | Exception | Sistem membatasi akses grafik tren bagi pengguna yang belum login. | `TC04-11` |
| **TS04-08** | Exception | Sistem menangani kegagalan pengambilan data ketika database mengalami gangguan. | `TC04-12` |
| **TS04-09** | Normal | Admin DSDABM berhasil melihat grafik tren melalui dashboard. | `TC04-13` |

### 8.4 Rencana Cakupan Automatic Testing

| Jenis Pengujian | Kerangka Kerja / Runner | Cakupan Pengujian |
| :--- | :--- | :--- |
| **Browser Test (E2E)** | Laravel Dusk + ChromeDriver Runner | Menguji interaksi Pimpinan & Admin pada Dashboard Analitik, mulai dari membuka grafik, memilih periode harian/mingguan/bulanan/tahunan, menentukan rentang tanggal, hingga melihat perubahan grafik dan pesan validasi/error. |
| **Feature Test** | PHPUnit / Pest (Laravel Testing Suite) | Menguji endpoint grafik tren, pembatasan hak akses, validasi filter tanggal, pengelompokan data berdasarkan periode, dan akurasi perhitungan jumlah laporan. |
| **Integration Test** | Laravel Database Testing | Menguji pengambilan data dari tabel `laporan_kerusakan` serta memastikan pengelompokan laporan berdasarkan kolom `created_at` berjalan akurat. |

**Daftar Skenario Otomatisasi Utama:**
1. Test membuka grafik tren (`PIM1` & `ADM1`).
2. Test filter periode harian, mingguan, bulanan, dan tahunan.
3. Test filter rentang tanggal (`tanggal_mulai` s/d `tanggal_akhir`).
4. Test perhitungan jumlah laporan sesuai database (total 4 laporan pada `LAP1`–`LAP4`).
5. Test perubahan periode dinamis (harian → bulanan).
6. Test data tidak ditemukan (*empty state* pada `PERIODE_KOSONG`).
7. Test validasi rentang tanggal tidak valid (`PERIODE_INVALID`).
8. Test pembatasan hak akses (`GUEST` → redirect `/login`) dan simulasi gangguan koneksi database.

---

## 9. Penyelarasan Implementasi Teknis di Codebase Laravel

| Layer | File Target di Repositori | Perubahan / Penambahan yang Direncanakan |
| :--- | :--- | :--- |
| **Routing** | `routes/web.php` | Mendukung parameter query `periode` (`harian`, `mingguan`, `bulanan`, `tahunan`), `tanggal_mulai`, dan `tanggal_akhir` pada route dashboard eksekutif (`/dashboard` & `/pimpinan/sla`). |
| **Controller** | `app/Http/Controllers/DashboardController.php` | Validasi input periode & rentang tanggal (`tanggal_akhir >= tanggal_mulai`), penanganan `try/catch` (termasuk flag `simulate_db_error` untuk environment `local`/`testing`), dan meneruskan data grafik tren ke view. |
| **Service** | `app/Services/DashboardSlaService.php` | Menambahkan method agregasi fleksibel (mis. `getTrendChartData(string $periode, ?string $tanggalMulai, ?string $tanggalAkhir)`) yang mengelompokkan `laporan_kerusakan.created_at` per harian, mingguan, bulanan, atau tahunan serta mengembalikan total laporan & label sumbu X. |
| **View** | `resources/views/dashboard.blade.php` | Menambahkan dropdown filter jenis periode, input rentang tanggal (`tanggal_mulai`, `tanggal_akhir`), render Chart.js dengan tooltip interaktif, ringkasan total aduan periode terpilih, *empty state*, pesan validasi/error, serta atribut `dusk="..."` untuk Dusk E2E. |

---

## 10. Definition of Done (DoD) — PBI-34

PBI-34 (`[IFD-35] Grafik tren per periode`) dinyatakan **DONE** apabila:
- [ ] Seluruh 15 Acceptance Criteria (`AC04-01` s/d `AC04-15`) terimplementasi dan diverifikasi.
- [ ] Grafik tren mendukung keempat mode periode (**Harian, Mingguan, Bulanan, Tahunan**) serta filter rentang tanggal.
- [ ] Akses hanya diperbolehkan untuk `pimpinan` dan `admin`; `guest` diarahkan ke `/login`.
- [ ] Validasi tanggal invalid, *empty state* data kosong, dan pesan kegagalan koneksi database tampil sesuai spesifikasi.
- [ ] Operasi murni *Read-Only* (tidak mengubah/menghapus baris pada tabel `laporan_kerusakan`).
- [ ] Seluruh 13 Test Case (`TC04-01` s/d `TC04-13`) lulus 100% pada pengujian otomatis (PHPUnit & Laravel Dusk).
