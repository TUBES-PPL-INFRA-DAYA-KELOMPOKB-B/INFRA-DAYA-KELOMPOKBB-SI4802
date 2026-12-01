# PRD — Tracking & Riwayat Laporan (PBI-25, PBI-26, PBI-27)

| Item | Keterangan |
|---|---|
| Produk | INFRA-DAYA: Infrastruktur dan Daya Tanggap Kota Bandung |
| Sprint | Sprint 2, fitur Tracking & Riwayat (Minggu 4 / Minggu 14) |
| PIC | Muhammad Daffa Fachrurozi (102022400151) |
| Sumber | Proposal INFRA-DAYA Kelompok E (5 Oktober 2026), dokumen Jira IFD-26 (PBI-25), IFD-27 (PBI-26), IFD-28 (PBI-27) |
| Status | Draft v0.1 |

| PBI | Jira | Nama | Ringkasan |
|---|---|---|---|
| PBI-25 | IFD-26 | Linimasa (Timeline) status | Warga melihat perkembangan penanganan laporan secara kronologis |
| PBI-26 | IFD-27 | Riwayat laporan | Warga melihat daftar seluruh laporan miliknya, dengan filter status |
| PBI-27 | IFD-28 | Cari laporan via kode unik | Pengguna mencari dan melacak laporan dengan memasukkan kode tiket |

---

## 1. Dasar dari Proposal dan Dokumen PBI

| Sumber | Isi yang Menjadi Dasar |
|---|---|
| Proposal 1.2 (poin 4) | Transparansi penanganan lewat pelacakan riwayat status (*tracking timeline*) dan umpan balik pelapor |
| Proposal 2.1 / 2.2 | Warga dapat memantau setiap fase penanganan: Menunggu Verifikasi, Disetujui/Diproses, Selesai |
| Proposal SKF-09 | Sistem mencatat riwayat perubahan status secara kronologis (*audit log*) dan menyajikannya sebagai linimasa interaktif yang dapat dipantau warga pelapor |
| Proposal UC-07 | Melacak Linimasa Status (aktor: Warga dan Admin DSDABM) |
| Proposal 4.2 | *Audit Log & Tracking Timeline Engine* pada Base Services Tier |
| Proposal 4.3 (ERD) | Tabel `laporan_kerusakan`, `disposisi_penugasan`, `hasil_perbaikan`, `kategori_infrastruktur`, `kecamatan`, `kelurahan` |
| Proposal NFR-01 s.d. NFR-04 | Kinerja ≤ 3 detik, keamanan (CSRF, sanitasi, anti SQL Injection), responsif, Laravel Dusk 100% lulus |
| Proposal 4.5 (Mockup) | PBI 25 "Linimasa status laporan", PBI 26 "Riwayat laporan warga", PBI 27 "Cari laporan via kode unik" |
| Dokumen PBI (Jira) | User story, flow proses bisnis, use case (UC-07.1, UC-07.2, UC-07.3), kriteria penerimaan, design tabel, test case, rencana pengujian otomatis |

> **Catatan:** dokumen Jira memakai label internal yang berbeda dari nomor PBI (mis. use case UC-07.x, kriteria AC04/AC05/AC06, test case TC04/TC05/TC06, dan judul bagian "PBI-04/05/06"). PRD ini memakai nomor PBI resmi 25, 26, 27 dan mencantumkan label asli Jira agar mudah ditelusuri.

---

## 2. Latar Belakang & Tujuan

Pada proses existing, warga tidak punya akses untuk memantau status laporannya dan tidak tahu apakah aduan sedang diverifikasi, dijadwalkan, atau ditolak. INFRA-DAYA menutup celah ini dengan tiga kemampuan yang saling melengkapi: **melihat linimasa satu laporan (PBI-25)**, **melihat seluruh laporan milik sendiri (PBI-26)**, dan **menemukan laporan lewat kode tiket (PBI-27)**.

**Tujuan:**

1. Warga mengetahui progres tindak lanjut aduan secara transparan dan berurutan waktu.
2. Warga dapat memantau kumpulan aduan miliknya tanpa tercampur laporan pribadi warga lain.
3. Pengguna dapat memeriksa status laporan dengan cepat memakai nomor tiket.

**Indikator keberhasilan:**

- Seluruh skenario Dusk dan Feature test PBI-25/26/27 lulus 100% (NFR-04).
- Setiap tahap linimasa menampilkan stempel waktu yang akurat dari server.
- Warga tidak dapat melihat atau mengakses laporan pribadi warga lain (403).
- Pencarian kode tidak pernah menimbulkan error 500, termasuk untuk input kosong dan payload berbahaya.

---

## 3. Aktor & Hak Akses

| Aktor | PBI-25 Linimasa | PBI-26 Riwayat | PBI-27 Cari Kode |
|---|:---:|:---:|:---:|
| Warga (Pelapor) | ✔ | ✔ (hanya laporan miliknya) | ✔ |
| Admin DSDABM | ✔ | | ✔ |
| Pimpinan | ✔ | | ✔ |
| Petugas Lapangan | | | |
| Pengguna publik / belum login | | ✘ (redirect ke login) | ✔ (data pribadi pelapor disamarkan) |

Sumber: bagian "Aktor" pada use case UC-07.1, UC-07.2, UC-07.3 dan user story PBI-27 ("Warga atau Pengguna Publik").

---

## 4. Ruang Lingkup

**Termasuk:**

- Komponen linimasa status (*timeline stepper*) pada halaman detail laporan, termasuk bukti penyelesaian pada tahap akhir (PBI-25).
- Halaman "Riwayat Laporan Saya" dengan filter status, pengurutan terbaru, pagination, dan *empty state* (PBI-26).
- Kolom pencarian kode tiket, hasil pencarian ringkas, dan pesan tidak ditemukan (PBI-27).

**Tidak termasuk:**

- Pembuatan laporan, ubah/batal laporan, dan penerbitan kode tiket (PBI-7 s.d. 9; PBI-27 hanya mensyaratkan kode itu unik dan terstandarisasi).
- Notifikasi status (PBI-28), komentar (PBI-29), rating (PBI-30; PBI-25 hanya menyediakan tombol menuju penilaian pada mockup).
- Verifikasi, disposisi, dan pembaruan progres oleh Admin/Petugas (PBI-13 s.d. 21); PBI ini hanya **membaca** hasilnya.
- Peta publik sebaran (PBI-22 s.d. 24).

---

## 5. Kebutuhan Fungsional

### 5.1 PBI-25 — Linimasa (Timeline) Status

*User story: Sebagai Warga, saya bisa melihat linimasa perkembangan status penanganan laporan kerusakan secara kronologis (Menunggu Verifikasi, Diproses beserta penugasan petugas, hingga Selesai atau Ditolak) agar saya mengetahui progres tindak lanjut aduan secara transparan dan real-time.*

**Flow bisnis:** Warga membuka detail laporan → sistem mengambil status saat ini dan riwayat tahapan dari `laporan_kerusakan`, `disposisi_penugasan`, dan `hasil_perbaikan` → sistem merender linimasa secara berurutan → tiap tahap yang dilalui menampilkan indikator aktif/selesai, waktu kejadian, catatan progres, dan bukti foto perbaikan (jika sudah selesai).

| ID | Kebutuhan | Acceptance Criteria (kriteria asli Jira) |
|---|---|---|
| FR-25.1 | Tahapan kronologis | Linimasa menampilkan tahap: (1) Laporan Diajukan / Menunggu Verifikasi, (2) Diverifikasi & Diproses Petugas, (3) Selesai Diperbaiki atau Ditolak. *(AC04-01)* |
| FR-25.2 | Stempel waktu | Setiap tahap yang tercapai menampilkan tanggal dan jam yang akurat dari server. *(AC04-02)* |
| FR-25.3 | Alasan penolakan | Bila status Ditolak, linimasa menampilkan alasan penolakan yang diinput Admin DSDABM. *(AC04-03)* |
| FR-25.4 | Bukti penyelesaian | Bila status Selesai, linimasa menampilkan catatan penyelesaian dan foto bukti hasil perbaikan dari petugas. *(AC04-04)* |
| FR-25.5 | Sinkron dengan pembaruan | Pembaruan status oleh Admin atau Petugas tercermin pada linimasa saat halaman dimuat ulang. *(AC04-05)* |
| FR-25.6 | Kondisi alternatif | Status Menunggu Verifikasi: tahap pertama aktif, tahap Diproses dan Selesai berstatus menunggu (abu-abu). Status Ditolak: tahap akhir berwarna merah dengan alasan penolakan. |
| FR-25.7 | Laporan tidak ditemukan | ID atau kode laporan tidak valid menampilkan halaman 404 atau pesan laporan tidak ditemukan. |
| FR-25.8 | Modal bukti penyelesaian | Komponen "Modal Bukti Penyelesaian pada Linimasa" menampilkan foto bukti perbaikan dan catatan penyelesaian pada tahap akhir (sesuai tabel mockup Jira). |

**Rujukan mockup (proposal 4.5):** linimasa 5 langkah bernomor (Laporan diterima, Diverifikasi admin, Disposisi diterbitkan, Sedang dikerjakan, Selesai) dengan waktu dan keterangan singkat; panel "Detail tiket" berisi kode tiket, lencana status, judul laporan, foto sebelum dan sesudah, tombol "Beri penilaian", serta catatan "jika status tertunda, tampilkan waktu pembaruan terakhir dan alasan dari petugas".

### 5.2 PBI-26 — Riwayat Laporan

*User story: Sebagai Warga yang telah login, saya bisa melihat daftar seluruh riwayat laporan kerusakan yang pernah saya ajukan beserta filter statusnya agar saya dapat memantau aduan milik saya sendiri tanpa tercampur dengan laporan pribadi warga lain.*

**Flow bisnis:** Warga membuka menu "Riwayat Laporan Saya" → sistem memeriksa sesi autentikasi → sistem mengambil laporan dari `laporan_kerusakan` yang `user_id`-nya sama dengan warga yang login → sistem menampilkan daftar (terbaru di atas) dengan kode tiket, judul, kategori, tanggal lapor, dan *badge* status → warga memfilter status (Semua, Menunggu Verifikasi, Diproses, Selesai, Ditolak) atau memilih satu laporan untuk melihat linimasanya.

| ID | Kebutuhan | Acceptance Criteria (kriteria asli Jira) |
|---|---|---|
| FR-26.1 | Wajib login | Halaman hanya dapat diakses pengguna yang telah login. *(AC05-01)* |
| FR-26.2 | Isolasi data | Daftar hanya memuat laporan milik akun yang sedang login (`user_id` sesuai sesi) dan diurutkan dari waktu pengajuan terbaru. *(AC05-02)* |
| FR-26.3 | Informasi minimal tiap item | Kode Unik Laporan, Judul, Kategori Infrastruktur, Wilayah (Kecamatan/Kelurahan), Tanggal Pengajuan, dan Status terkini. *(AC05-03)* |
| FR-26.4 | Filter status | Filter berdasarkan Menunggu Verifikasi, Diproses, Selesai, Ditolak; pengosongan filter mengembalikan seluruh riwayat. *(AC05-04)* |
| FR-26.5 | Proteksi URL | Warga tidak dapat melihat atau mengubah laporan pribadi warga lain lewat manipulasi URL/parameter; akses ditolak 403. *(AC05-05)* |
| FR-26.6 | Empty state | Warga belum punya laporan: tampil pesan "Anda belum memiliki riwayat laporan" dan tombol pintasan Buat Laporan Baru. Filter tanpa hasil menampilkan keadaan kosong sesuai filter. |
| FR-26.7 | Belum login | Pengguna belum login yang membuka URL Riwayat Laporan diarahkan ke halaman Login. |
| FR-26.8 | Navigasi ke detail | Memilih satu item membuka detail laporan beserta linimasanya (PBI-25). |

**Rujukan mockup:** filter Status, Kategori, dan Urutkan (Terbaru); tabel kolom Tiket, Judul, Kategori, Status, Aksi "Lihat"; tombol "+ Buat laporan baru"; pesan ajakan "Buat laporan pertama" saat kosong. Catatan: mockup memuat filter kategori dan opsi urutan, sedangkan kriteria penerimaan Jira hanya mensyaratkan filter status (lihat bagian 12).

### 5.3 PBI-27 — Cari Laporan via Kode Unik

*User story: Sebagai Warga atau Pengguna Publik, saya bisa mencari dan melacak laporan kerusakan secara langsung dengan memasukkan nomor tiket/kode unik laporan pada kolom pencarian agar dapat memeriksa status penanganan aduan dengan cepat.*

**Flow bisnis:** Pengguna membuka Beranda / Pelacakan Tiket / Riwayat Laporan → memasukkan `kode_laporan` pada kolom "Cari Nomor Tiket / Kode Laporan" → menekan Cari → sistem menyanitasi input (menghapus spasi berlebih di awal/akhir) dan mencari kecocokan pada `laporan_kerusakan` → bila ditemukan, tampil kartu ringkasan dan linimasa status; bila tidak, tampil pemberitahuan nomor tiket tidak terdaftar.

| ID | Kebutuhan | Acceptance Criteria (kriteria asli Jira) |
|---|---|---|
| FR-27.1 | Kode unik standar | Setiap laporan yang berhasil dibuat memiliki kode unik terstandarisasi dan tidak pernah duplikat. *(AC06-01)* |
| FR-27.2 | Pencarian valid | Kode yang valid langsung menampilkan informasi laporan beserta status dan linimasanya. *(AC06-02)* |
| FR-27.3 | Normalisasi input | Pencarian *case-insensitive* dan mengabaikan spasi berlebih di awal/akhir. *(AC06-03)* |
| FR-27.4 | Tidak ditemukan | Kode tidak terdaftar menampilkan pesan informatif ("Laporan dengan kode unik tersebut tidak ditemukan. Periksa kembali nomor tiket Anda"), tanpa error 500. *(AC06-04)* |
| FR-27.5 | Validasi kosong | Input kosong atau hanya spasi ditolak sebelum query dijalankan, dengan pesan bahwa kode wajib diisi. *(AC06-05)* |
| FR-27.6 | Privasi publik | Bila diakses lewat halaman publik (tanpa login sebagai pemilik tiket), identitas sensitif pelapor (nomor telepon, email) disamarkan. *(AC06-06)* |
| FR-27.7 | Keamanan input | Input berisi karakter berbahaya (XSS/SQL Injection) disanitasi dan skrip tidak dieksekusi; diperlakukan sebagai teks biasa. |
| FR-27.8 | Hasil ringkas | Hasil memuat detail ringkas laporan, lokasi, dan linimasa status; tersedia tombol "Lihat linimasa" (mockup). |

**Rujukan mockup:** kartu "Cari tiket" dengan kolom "Kode unik laporan" dan tombol "Cari laporan"; hasil bertanda "Ditemukan" berisi ringkasan "judul • kelurahan • status"; panel "Petunjuk" ("Masukkan kode tiket lengkap yang diterima saat laporan dikirim") dengan pesan galat "Tiket tidak ditemukan: periksa penulisan kode. Informasi pribadi hanya terlihat setelah masuk sebagai pemilik tiket."

---

## 6. Alur Pengguna Ringkas

**Melihat linimasa (PBI-25)**

1. Warga membuka detail laporan miliknya (dari Riwayat atau hasil pencarian).
2. Sistem memuat status terkini dan data tahap dari tiga tabel.
3. Sistem menyusun urutan kronologis dan menampilkan stepper dengan stempel waktu.
4. Pada tahap akhir, sistem menampilkan foto bukti dan catatan (Selesai) atau alasan penolakan (Ditolak).

**Melihat riwayat (PBI-26)**

1. Warga memilih menu Riwayat Laporan; sistem memeriksa sesi.
2. Sistem menampilkan laporan `user_id` = pengguna login, terbaru di atas.
3. Warga memilih filter status; daftar diperbarui.
4. Warga membuka satu item untuk melihat linimasanya.

**Mencari kode (PBI-27)**

1. Pengguna mengetik kode tiket dan menekan Cari.
2. Sistem memvalidasi (tidak kosong), *trim*, dan mencocokkan tanpa membedakan huruf.
3. Ditemukan: tampil ringkasan dan linimasa. Tidak ditemukan: tampil pesan informatif.

---

## 7. Kebutuhan Data

### 7.1 Tabel yang Dibaca (semua operasi **Read**)

| Tabel | Dipakai untuk |
|---|---|
| `laporan_kerusakan` | Waktu pengajuan (`created_at`), status terkini (`status`), alasan penolakan, kode tiket, `user_id`/`warga_id`, judul, kategori, wilayah |
| `disposisi_penugasan` | Waktu disposisi (`tanggal_disposisi`), instruksi admin, petugas yang ditugaskan (tahap Diproses) |
| `hasil_perbaikan` | Waktu selesai (`tanggal_selesai`), catatan petugas, foto bukti perbaikan (tahap Selesai) |
| `kategori_infrastruktur` | Nama kategori pada riwayat dan hasil pencarian |
| `kecamatan`, `kelurahan` | Wilayah administratif pada riwayat dan hasil pencarian |

### 7.2 Kolom Kunci (menurut design tabel Jira)

| Tabel | Kolom | Tipe | Keterangan |
|---|---|---|---|
| `laporan_kerusakan` | `kode_laporan` | VARCHAR(30), UNIQUE, INDEX | Nomor tiket unik; diindeks untuk pencarian cepat |
| | `status` | ENUM('Menunggu Verifikasi', 'Diproses', 'Ditolak', 'Selesai') | Status utama saat ini |
| | `alasan_penolakan` | TEXT NULL | Ditampilkan bila Ditolak |
| | `user_id` | BIGINT, FK → users.id | Kunci penyaringan riwayat warga |
| | `kategori_id`, `kecamatan_id`, `kelurahan_id` | BIGINT, FK | Untuk tampilan riwayat dan hasil cari |
| | `judul_laporan` | VARCHAR(150) | |
| | `created_at`, `updated_at` | TIMESTAMP | Waktu tahap 1 dan pembaruan terakhir |
| `disposisi_penugasan` | `tanggal_disposisi` | DATETIME | Waktu tahap 2 |
| `hasil_perbaikan` | `tanggal_selesai` | DATETIME | Waktu tahap 3 |
| | `foto_perbaikan` | VARCHAR(255) | Path foto bukti penyelesaian |

### 7.3 Selisih dengan ERD Proposal (perlu disepakati tim)

| Hal | ERD proposal (4.3) | Dokumen PBI (Jira) |
|---|---|---|
| Kode tiket | `nomor_tiket` | `kode_laporan` |
| Pemilik laporan | `warga_id` | `user_id` |
| Foto setelah perbaikan | `foto_bukti_sesudah` | `foto_perbaikan` |
| Judul laporan | `judul` (varchar 255) | `judul_laporan` (varchar 150) |
| Lokasi | hanya `kelurahan_id` | `kecamatan_id` dan `kelurahan_id` |
| Alasan di linimasa | `alasan_penolakan` | `alasan_penolakan` (sama) |

PRD ini memakai istilah **kode laporan / kode tiket** secara netral. Penamaan kolom final harus diseragamkan dengan PIC PBI-7 (pembuat laporan) dan PIC PBI-13 s.d. 15 (verifikasi).

### 7.4 Format Kode Tiket (inkonsisten di sumber)

| Sumber | Contoh |
|---|---|
| User story PBI-27 | `INFRA-20261102-001` |
| Use case dan test case PBI-27 | `INFRA-2026-0001` |
| Mockup | `INFRA-CONTOH-001` |

Format final perlu ditetapkan oleh PIC pembuat laporan (PBI-7). Pencarian PBI-27 hanya mengandalkan keunikan dan normalisasi (trim, case-insensitive), bukan format tertentu.

---

## 8. Kebutuhan Non-Fungsional (dari Proposal)

| ID | Penerapan |
|---|---|
| NFR-01 Kinerja | Halaman linimasa, riwayat, dan hasil cari termuat ≤ 3 detik; pagination pada riwayat; indeks pada `kode_laporan`, `user_id`, `status`, `created_at`; *eager loading* relasi kategori dan wilayah |
| NFR-02 Keamanan | Middleware `auth` pada riwayat; pengecekan kepemilikan laporan di sisi server; CSRF; sanitasi input dan query berparameter (anti SQLi/XSS); penyamaran data pribadi pada akses publik |
| NFR-03 Usability | Linimasa dan tabel riwayat responsif di ponsel (stepper dapat menyesuaikan vertikal/horizontal) |
| NFR-04 Keandalan | Seluruh skenario Laravel Dusk PBI-25/26/27 lulus 100% |
| NFR-05 Ketersediaan | Data linimasa konsisten antartabel (status, disposisi, hasil perbaikan) |

**Teknologi (bagian 3.3 proposal):** PHP 8.2+, Laravel 10.x/11.x (MVC), MySQL 8.0, Blade + Tailwind CSS, Eloquent ORM, Laravel Dusk.

---

## 9. Rencana Pengujian

### 9.1 Data Uji dan Test Case dari Dokumen PBI

**PBI-25 (label Jira TC04, TS04)**

| ID | Kondisi/Input | Expected Output |
|---|---|---|
| TC25-01 (TC04-01) | Laporan L1 status Menunggu Verifikasi | Tahap "Menunggu Verifikasi" aktif beserta waktu pengajuan; tahap berikutnya belum aktif |
| TC25-02 (TC04-02) | Laporan L2 status Diproses (sudah ada disposisi) | Tahap "Diproses" aktif beserta waktu disposisi penugasan |
| TC25-03 (TC04-03) | Laporan L3 status Selesai (ada disposisi dan foto hasil) | Seluruh tahap selesai; tampil waktu selesai dan foto bukti perbaikan |
| TC25-04 (TC04-04) | Laporan L4 status Ditolak, alasan "Lokasi berada di luar wilayah Kota Bandung" | Status "Ditolak" beserta teks alasan penolakan |
| Skenario TS04-01 | Normal | Linimasa sesuai status (Menunggu Verifikasi, Diproses, Selesai, Ditolak) |

**PBI-26 (label Jira TC05, TS05)**

Data uji: W1 (login, LP-01 Diproses dan LP-02 Selesai), W2 (login, LP-03 Menunggu Verifikasi), W3 (baru daftar, tanpa laporan).

| ID | Jenis | Skenario | Expected Output |
|---|---|---|---|
| TC26-01 (TC05-01) | Normal | W1 membuka Riwayat Laporan Saya | LP-01 dan LP-02 tampil; LP-03 milik W2 tidak tampil |
| TC26-02 (TC05-02) | Normal | W1 memfilter status Selesai | Hanya LP-02 |
| TC26-03 (TC05-03) | Normal | W3 membuka riwayat | Pesan belum ada riwayat, tanpa error |
| TC26-04 (TC05-04) | Exception | W1 membuka URL detail LP-03 milik W2 | 403 Forbidden, data pribadi W2 tidak tampil |
| TC26-05 (TC05-05) | Exception | Akses `/riwayat-laporan` tanpa sesi | Diarahkan ke Login |
| Skenario | TS05-01 (Normal), TS05-02 (Exception) | Riwayat sendiri, filter, empty state; isolasi privasi dan proteksi autentikasi | |

**PBI-27 (label Jira TC06, TS06)**

Data uji: T1 (laporan valid dengan kode unik `INFRA-2026-0001`), TX (kode yang tidak pernah terdaftar `INFRA-9999-XXXX`).

| ID | Jenis | Skenario | Expected Output |
|---|---|---|---|
| TC27-01 (TC06-01) | Normal | Cari `INFRA-2026-0001` | Detail laporan T1, status, dan linimasa |
| TC27-02 (TC06-02) | Normal | Cari `infra-2026-0001` dengan spasi di ujung | *trim* dan *case-insensitive*; T1 tetap ditemukan |
| TC27-03 (TC06-03) | Exception | Cari `INFRA-9999-XXXX` | Pesan tidak ditemukan, tidak ada error |
| TC27-04 (TC06-04) | Exception | Kolom kosong / hanya spasi | Pencarian ditolak, validasi kode wajib diisi |
| TC27-05 (TC06-05) | Exception | Payload `' OR 1=1 --` atau `<script>alert(1)</script>` | Disanitasi sebagai teks; aman; pesan tidak ditemukan |
| Skenario | TS06-01 (Normal: TC06-01, TC06-02), TS06-02 (Exception: TC06-03, 04, 05) | | |

### 9.2 Rencana Otomatisasi (dari dokumen PBI)

| Jenis | PBI-25 | PBI-26 | PBI-27 |
|---|---|---|---|
| Browser test (Laravel Dusk) | Elemen visual stepper, stempel waktu, alasan penolakan, foto perbaikan | Navigasi ke Riwayat, dropdown filter status, tampilan *empty state* | Input kode di search bar, tampilan hasil, pesan *not found* |
| Feature test (PHPUnit/Pest) | Respons view detail untuk status Menunggu Verifikasi, Diproses, Selesai, Ditolak | Isolasi query `WHERE user_id = auth()->id()`, middleware `auth`, penolakan akses tiket warga lain | Pencarian tepat dan *case-insensitive* pada `kode_laporan`, validasi kosong, penyamaran data pelapor pada akses publik, keamanan SQLi/XSS |
| Integration test | Sinkronisasi waktu dan data dari `laporan_kerusakan`, `disposisi_penugasan`, `hasil_perbaikan` | *Eager loading* relasi kategori dan wilayah | Pembuatan kode unik otomatis saat laporan disimpan dan pemanggilan relasi linimasa saat kode dicari |

---

## 10. Dependensi & Urutan Pengerjaan

| Dependensi | Keterangan |
|---|---|
| PBI-4/5 (Manajemen user & role) | Autentikasi, sesi login, dan middleware role untuk pembatasan akses |
| PBI-7 (Form isian laporan) | Pembuatan laporan dan penerbitan `kode_laporan` unik; PBI-27 bergantung pada ini |
| PBI-13 s.d. 15 (Verifikasi) | Mengisi status, penolakan beserta alasan |
| PBI-16 s.d. 18 (Disposisi) | Mengisi `disposisi_penugasan` |
| PBI-19 s.d. 21 (Pengerjaan petugas) | Mengisi `hasil_perbaikan` dan status Selesai |
| Data wilayah dan kategori (PBI-1 s.d. 3, 10) | Tampilan wilayah dan kategori di riwayat dan hasil cari |

**Urutan yang disarankan:** PBI-25 (linimasa dipakai ulang oleh dua PBI lain) → PBI-26 (daftar menuju detail linimasa) → PBI-27 (hasil cari menampilkan linimasa).

**Fitur yang bergantung pada PBI ini:** PBI-30 (penilaian, tombol "Beri penilaian" ada di panel linimasa), PBI-28 (notifikasi menuju detail tiket).

---

## 11. Risiko

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Penamaan kolom berbeda antara ERD dan dokumen PBI | Query gagal, konflik migrasi | Seragamkan skema dengan PIC PBI-7 dan 13 s.d. 15 sebelum coding |
| Waktu tiap tahap tidak tersimpan per kejadian | Linimasa tidak lengkap | Lihat pertanyaan terbuka 1 (tabel riwayat status) |
| Kebocoran data pribadi lewat pencarian publik | Pelanggaran privasi | Penyamaran data dan pengecekan kepemilikan di sisi server |
| Penebakan kode tiket (*enumeration*) | Pihak lain melacak tiket orang lain | Batasi data publik pada ringkasan; pertimbangkan *rate limiting* |
| Query riwayat lambat saat laporan banyak | Melanggar NFR-01 | Pagination, indeks, *eager loading* |

---

## 12. Pertanyaan Terbuka (dari selisih antar-dokumen)

1. **Sumber waktu tiap tahap linimasa.** Dokumen PBI menurunkan waktu dari `created_at`, `tanggal_disposisi`, dan `tanggal_selesai`, sedangkan mockup menampilkan lima langkah (termasuk "Diverifikasi admin" dan "Sedang dikerjakan") dengan waktu masing-masing. Dua langkah itu belum punya kolom waktu khusus. SKF-09 menyebut *audit log*. Apakah perlu tabel riwayat status (mis. `status_history` berisi laporan, status, waktu, aktor, catatan), atau cukup tiga tahap sesuai kriteria penerimaan?
2. **Jumlah tahap:** kriteria penerimaan menyebut 3 tahap, mockup menampilkan 5 langkah. Mana yang menjadi acuan?
3. **Hak akses linimasa:** apakah Warga hanya boleh melihat linimasa laporan miliknya, sementara siapa pun yang mengetahui kode tiket dapat melihat ringkasan lewat PBI-27? Seberapa banyak yang ditampilkan ke pengguna publik?
4. **Pencarian publik tanpa login:** apakah halaman cari kode terbuka untuk pengunjung yang belum login, atau hanya untuk pengguna login? Dokumen PBI menyebut "Pengguna Publik" dan penyamaran data, sedangkan mockup memakai menu Warga.
5. **Filter pada riwayat:** mockup menampilkan filter Kategori dan opsi Urutkan selain Status; kriteria penerimaan hanya mensyaratkan filter status. Apakah keduanya masuk lingkup?
6. **Format kode tiket final** (lihat bagian 7.4) dan siapa yang menetapkannya.
7. **Penamaan kolom final** (lihat bagian 7.3), terutama `kode_laporan` vs `nomor_tiket` dan `user_id` vs `warga_id`.
8. **Status "Dibatalkan":** mockup PBI-9 menyebut laporan dapat dibatalkan warga ("tersedia dengan status Dibatalkan"), tetapi enum status di PBI-25 hanya memuat empat nilai. Apakah status Dibatalkan perlu tampil di linimasa dan filter riwayat?
9. **Admin dan Pimpinan melihat linimasa:** use case PBI-25 menyebut keduanya sebagai aktor. Apakah mereka melihat dari mana (detail di dashboard verifikasi atau lewat pencarian kode)?

---

## 13. Definition of Done

- [ ] Seluruh acceptance criteria FR-25.x, FR-26.x, dan FR-27.x terpenuhi.
- [ ] Test case TC25-01 s.d. TC27-05 (label asli Jira TC04-xx, TC05-xx, TC06-xx) lulus pada Laravel Dusk dan Feature test.
- [ ] Integration test sinkronisasi data linimasa dan pembuatan kode unik lulus.
- [ ] Isolasi data antar-warga terbukti (403 untuk akses laporan warga lain) dan data pribadi disamarkan pada akses publik.
- [ ] Pencarian aman terhadap input kosong, huruf kecil, spasi, serta payload SQLi/XSS, dan tidak pernah menghasilkan error 500.
- [ ] Waktu muat halaman ≤ 3 detik pada data uji realistis.
- [ ] Tampilan responsif di desktop dan ponsel.
- [ ] Penamaan kolom dan format kode tiket sudah disepakati dan didokumentasikan.
- [ ] Kode di-merge ke Git lewat pull request yang direview, dan demo Sprint 2 berhasil.
