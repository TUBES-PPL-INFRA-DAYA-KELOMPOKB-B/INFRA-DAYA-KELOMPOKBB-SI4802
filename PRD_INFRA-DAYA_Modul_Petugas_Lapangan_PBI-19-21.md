# Product Requirements Document (PRD)

## INFRA-DAYA: Modul Pengerjaan Petugas Lapangan

| Atribut | Keterangan |
|---|---|
| **Produk** | INFRA-DAYA: Infrastruktur dan Daya Tanggap Kota Bandung |
| **Modul** | Disposisi Digital: Pengerjaan Petugas |
| **PBI Dicakup** | PBI-19, PBI-20, PBI-21 |
| **PIC** | Baso Aditya Riski (102022400282) |
| **Sprint** | Sprint 1: Fondasi Sistem, Data Master, dan Pengerjaan Laporan |
| **Kelompok** | Kelompok E |
| **Sumber** | Proposal Pengembangan Produk INFRA-DAYA (5 Oktober 2026) |
| **Versi / Status** | v0.1 / Draft |

---

## 1. Ringkasan

### 1.1 Latar Belakang

Pada proses existing, tim operasional DSDABM Kota Bandung menjalankan perbaikan di lapangan **tanpa panduan navigasi koordinat yang efisien** dan **tanpa standar waktu tanggap (SLA) yang terukur**. Hasil pekerjaan juga tidak terdokumentasi secara terstandar, sehingga warga pelapor tidak mendapat kepastian status penanganan.

Modul ini menutup celah tersebut di sisi **Petugas Lapangan (Eksekutor)**. Petugas menerima tugas dari disposisi digital, menuju lokasi dengan bantuan peta, memperbarui progres, mengunggah foto hasil perbaikan, lalu menutup tugas. Seluruh perubahan tercatat sebagai riwayat yang kelak menjadi dasar linimasa warga dan dashboard SLA.

### 1.2 Tujuan Modul

1. Memberi Petugas Lapangan satu tempat untuk melihat semua tugas yang ditujukan kepadanya, lengkap dengan rute ke lokasi kerusakan (PBI-19).
2. Memastikan setiap tahap pengerjaan terekam dan ditunjang bukti foto kondisi sesudah perbaikan (PBI-20).
3. Menutup tugas secara resmi sehingga status laporan menjadi **Selesai** dan siap dinilai warga (PBI-21).

### 1.3 Pemetaan ke Kebutuhan Proposal

| Referensi | Keterkaitan |
|---|---|
| SKF-08 | Pembaruan Progres dan Bukti Perbaikan (kebutuhan utama modul ini) |
| SKF-03, SKF-09 | Koordinat lokasi dan audit log riwayat status |
| UC-06 | Update Progres & Status Perbaikan (`<<include>>` Unggah Foto Bukti Hasil Perbaikan) |
| NFR-01 sampai NFR-05 | Kinerja, keamanan, usability mobile, pengujian Dusk, ketersediaan |
| TEK-01 sampai TEK-08 | Stack teknis (PHP 8.2+, Laravel, MySQL, Leaflet.js/OSM, Dusk) |

---

## 2. Ruang Lingkup

### 2.1 In Scope

| PBI | Fitur | Ringkasan |
|---|---|---|
| **PBI-19** | Daftar tugas + navigasi peta | Daftar penugasan milik petugas, halaman detail tugas, peta lokasi, dan akses rute |
| **PBI-20** | Update progres + foto hasil | Pembaruan status pengerjaan, catatan, dan unggah foto sesudah perbaikan |
| **PBI-21** | Aksi tutup tugas (selesai) | Penutupan tugas dengan validasi bukti dan pembaruan status laporan |

### 2.2 Out of Scope (ditangani PBI atau modul lain)

| Hal | Ditangani oleh |
|---|---|
| Pembuatan lembar disposisi dan penetapan petugas | PBI-16 (Muhammad Daffa Reifansya) |
| CRUD dan pengelolaan akun petugas lapangan | PBI-18 (Muhammad Daffa Reifansya), PBI-4 |
| Pencetakan surat tugas | PBI-18 / PBI-19 pada daftar PBI proposal (Muhammad Daffa Reifansya) |
| Verifikasi aduan, penetapan prioritas | PBI-13 sampai PBI-15 (Wahyu Wijaya) |
| Tampilan linimasa status untuk warga | PBI-25 (Sprint 2) |
| Notifikasi dan rating warga | PBI-28 sampai PBI-30 (Sprint 2) |
| Dashboard SLA dan hitungan keterlambatan | PBI-31 sampai PBI-33 (Sprint 2) |

> **Catatan:** Modul ini hanya **menghasilkan data** (status, waktu, foto) yang dibutuhkan fitur Sprint 2. Tampilannya bukan bagian PRD ini.

---

## 3. Persona Pengguna

### Petugas Lapangan (Eksekutor)

- **Siapa:** Tim teknis operasional DSDABM Kota Bandung yang melakukan perbaikan fisik.
- **Konteks:** Bekerja di luar ruangan, kemungkinan besar memakai ponsel, koneksi tidak selalu stabil, perlu cepat menuju lokasi.
- **Kebutuhan:** Tahu tugasnya apa dan di mana, tahu cara ke sana, mudah melaporkan progres, dan mudah membuktikan pekerjaan sudah selesai.
- **Hak akses (sesuai proposal):**
  - Melihat daftar penugasan disposisi yang diarahkan kepadanya.
  - Mengakses rute dan koordinat lokasi penanganan.
  - Memperbarui status pelaksanaan pekerjaan.
  - Mengunggah bukti foto hasil perbaikan.

### Aktor Pendukung (tidak berinteraksi langsung dengan modul ini)

| Aktor | Hubungan |
|---|---|
| Admin DSDABM | Menerbitkan disposisi yang menjadi input modul ini |
| Warga | Menerima dampak: status berubah dan bukti perbaikan dapat dilihat |

---

## 4. User Stories dan Kebutuhan Fungsional

### 4.1 PBI-19: Daftar Tugas + Navigasi Peta

**User story**
> Sebagai **Petugas Lapangan**, saya ingin melihat daftar tugas yang ditujukan kepada saya dan membuka lokasinya di peta, agar saya dapat menuju titik kerusakan dengan cepat dan tepat.

**Kebutuhan fungsional**

| ID | Kebutuhan | Prioritas |
|---|---|---|
| FR-19.1 | Sistem menampilkan daftar disposisi/tugas **hanya milik petugas yang sedang login** (`petugas_id` = id pengguna). | Must |
| FR-19.2 | Setiap item daftar menampilkan: nomor tiket, judul laporan, kategori, kelurahan/kecamatan, prioritas, tanggal disposisi, dan status penugasan. | Must |
| FR-19.3 | Daftar dapat difilter berdasarkan status penugasan dan diurutkan (default: prioritas tertinggi lalu tanggal disposisi terlama). | Should |
| FR-19.4 | Daftar dapat dicari berdasarkan nomor tiket atau judul. | Could |
| FR-19.5 | Halaman detail tugas menampilkan: deskripsi kondisi, catatan instruksi dari admin, foto bukti awal dari warga, wilayah, serta koordinat (latitude, longitude). | Must |
| FR-19.6 | Halaman detail menampilkan **peta Leaflet.js/OpenStreetMap** dengan marker pada koordinat kerusakan. | Must |
| FR-19.7 | Tersedia tombol **"Navigasi / Buka Rute"** yang membuka aplikasi atau layanan peta eksternal dengan koordinat tujuan terisi otomatis. | Must |
| FR-19.8 | Petugas dapat **menerima tugas** (aksi `acceptTask`) sehingga status penugasan berubah dari *Ditugaskan* menjadi *Diterima*. | Must |
| FR-19.9 | Petugas tidak dapat melihat atau mengakses tugas milik petugas lain (akses via URL langsung ditolak). | Must |
| FR-19.10 | Tampilan kosong yang informatif ditampilkan bila belum ada tugas. | Should |

**Kriteria penerimaan**

- **Given** petugas A login dan memiliki 3 disposisi, **When** membuka menu Tugas Saya, **Then** hanya 3 tugas tersebut yang tampil.
- **Given** petugas membuka detail tugas, **When** halaman dimuat, **Then** marker peta berada pada koordinat laporan yang tersimpan.
- **Given** petugas menekan "Navigasi", **When** tombol diklik, **Then** layanan peta eksternal terbuka dengan titik tujuan sama dengan koordinat laporan.
- **Given** petugas A mengakses URL tugas milik petugas B, **When** halaman diminta, **Then** sistem menolak (403/404) dan tidak menampilkan data.
- **Given** tugas berstatus *Ditugaskan*, **When** petugas menekan "Terima Tugas", **Then** status menjadi *Diterima* dan perubahan tercatat di log.

---

### 4.2 PBI-20: Update Progres + Foto Hasil

**User story**
> Sebagai **Petugas Lapangan**, saya ingin memperbarui progres pengerjaan dan mengunggah foto hasil perbaikan, agar kemajuan pekerjaan terdokumentasi dan dapat dipantau.

**Kebutuhan fungsional**

| ID | Kebutuhan | Prioritas |
|---|---|---|
| FR-20.1 | Petugas dapat mengubah status pengerjaan mengikuti alur yang diizinkan (lihat bagian 5.1). | Must |
| FR-20.2 | Saat memperbarui progres, petugas dapat menulis **catatan perbaikan** (teks). | Must |
| FR-20.3 | Petugas dapat mengunggah **foto hasil perbaikan (after-repair)**. Validasi: format `.jpg`, `.jpeg`, `.png` dan ukuran maksimal **5 MB** per berkas. | Must |
| FR-20.4 | Sistem menampilkan pesan kesalahan yang jelas bila berkas tidak sesuai ketentuan, dan data lain yang sudah diisi tidak hilang. | Must |
| FR-20.5 | Foto diunggah dengan nama berkas unik dan disimpan di *Local Asset Storage*, path-nya disimpan pada `hasil_perbaikan.foto_bukti_sesudah`. | Must |
| FR-20.6 | Setiap pembaruan status mencatat waktu dan pelaku ke audit log (`updated_at`, riwayat status). | Must |
| FR-20.7 | Status **laporan** (`laporan_kerusakan.status`) ikut diperbarui sesuai progres penugasan, mengacu pada status yang dikenal proposal (Menunggu Verifikasi, Diproses, Selesai). | Must |
| FR-20.8 | Pembaruan progres hanya dapat dilakukan oleh petugas pemilik tugas, dan tidak dapat dilakukan pada tugas yang sudah ditutup. | Must |
| FR-20.9 | Petugas dapat mengganti atau menambah foto selama tugas belum ditutup. | Could |
| FR-20.10 | Antarmuka unggah foto ramah ponsel (dapat memilih dari galeri atau kamera). | Should |

**Kriteria penerimaan**

- **Given** tugas berstatus *Diterima*, **When** petugas memilih "Mulai Pengerjaan", **Then** status penugasan menjadi *Dalam Pengerjaan* dan laporan berstatus *Diproses*.
- **Given** petugas mengunggah berkas `.pdf` atau berkas > 5 MB, **When** formulir dikirim, **Then** sistem menolak dan menampilkan alasan, tanpa menyimpan berkas.
- **Given** foto valid dan catatan terisi, **When** disimpan, **Then** record `hasil_perbaikan` tersimpan dan foto dapat ditampilkan kembali pada detail tugas.
- **Given** tugas sudah *Selesai*, **When** petugas mencoba mengubah progres, **Then** aksi ditolak.

---

### 4.3 PBI-21: Aksi Tutup Tugas (Selesai)

**User story**
> Sebagai **Petugas Lapangan**, saya ingin menutup tugas yang sudah selesai dikerjakan, agar status laporan menjadi *Selesai* dan warga dapat melihat hasilnya.

**Kebutuhan fungsional**

| ID | Kebutuhan | Prioritas |
|---|---|---|
| FR-21.1 | Tombol **"Tandai Selesai"** (aksi `completeTask`) tersedia pada tugas yang sedang dikerjakan. | Must |
| FR-21.2 | Sistem **mewajibkan minimal satu foto hasil perbaikan** sebelum tugas boleh ditutup (sesuai UC-06 yang mewajibkan unggah foto). | Must |
| FR-21.3 | Sistem menampilkan dialog konfirmasi sebelum penutupan karena aksi bersifat final. | Must |
| FR-21.4 | Saat ditutup, sistem mengisi `hasil_perbaikan.tanggal_selesai`, mengubah `status_penugasan` menjadi *Selesai*, dan mengubah `laporan_kerusakan.status` menjadi *Selesai*. Ketiganya dilakukan dalam satu transaksi basis data. | Must |
| FR-21.5 | Penutupan tugas tercatat pada audit log dengan waktu dan pelaku. | Must |
| FR-21.6 | Tugas yang sudah ditutup bersifat **hanya-baca** bagi petugas. | Must |
| FR-21.7 | Satu disposisi menghasilkan maksimal satu `hasil_perbaikan` (relasi 1:1 sesuai ERD); penutupan ganda ditolak. | Must |
| FR-21.8 | Tugas yang sudah selesai tetap muncul di daftar (filter status "Selesai") sebagai riwayat pekerjaan petugas. | Should |

**Kriteria penerimaan**

- **Given** tugas *Dalam Pengerjaan* tanpa foto hasil, **When** petugas menekan "Tandai Selesai", **Then** sistem menolak dan meminta unggah foto.
- **Given** foto sudah ada, **When** petugas mengonfirmasi dialog, **Then** status penugasan dan status laporan keduanya menjadi *Selesai* serta `tanggal_selesai` terisi.
- **Given** salah satu pembaruan gagal di tengah proses, **When** terjadi error, **Then** tidak ada perubahan parsial (rollback).
- **Given** tugas sudah *Selesai*, **When** tombol selesai ditekan lagi (mis. klik ganda atau request ulang), **Then** tidak terbentuk data ganda.

---

## 5. Alur dan Aturan Bisnis

### 5.1 Status Penugasan (usulan)

Proposal hanya mendefinisikan `status_penugasan` sebagai `varchar(50)` dan status laporan *Menunggu Verifikasi / Diproses / Selesai*. Alur berikut adalah **usulan turunan** yang perlu disepakati dengan PIC PBI-16.

```
[Ditugaskan] --Terima Tugas--> [Diterima] --Mulai Pengerjaan--> [Dalam Pengerjaan] --Tandai Selesai--> [Selesai]
```

| Status Penugasan | Dibuat oleh | Status Laporan Terkait |
|---|---|---|
| Ditugaskan | Admin (PBI-16) | Diproses |
| Diterima | Petugas (PBI-19) | Diproses |
| Dalam Pengerjaan | Petugas (PBI-20) | Diproses |
| Selesai | Petugas (PBI-21) | Selesai |

### 5.2 Aturan Bisnis

| ID | Aturan |
|---|---|
| BR-01 | Hanya pengguna ber-role `petugas` yang dapat mengakses modul ini (RBAC, SKF-01). |
| BR-02 | Petugas hanya dapat bertindak atas disposisi yang `petugas_id`-nya adalah dirinya. |
| BR-03 | Status hanya boleh maju sesuai urutan pada bagian 5.1; lompat status ditolak. |
| BR-04 | Tugas tidak dapat ditutup tanpa foto hasil perbaikan. |
| BR-05 | Tugas yang sudah *Selesai* tidak dapat diubah oleh petugas. |
| BR-06 | Setiap perubahan status wajib tercatat (waktu, pelaku, status lama, status baru). |
| BR-07 | Berkas foto: `.jpg`/`.jpeg`/`.png`, maksimal 5 MB (NFR-02). |

### 5.3 Alur Utama (Main Flow)

1. Petugas login dan membuka **Tugas Saya**.
2. Sistem menampilkan daftar disposisi milik petugas.
3. Petugas membuka detail tugas, melihat deskripsi, instruksi, dan peta lokasi.
4. Petugas menerima tugas, lalu menekan **Navigasi** dan berangkat ke lokasi.
5. Setelah tiba, petugas memulai pengerjaan dan memperbarui progres dengan catatan.
6. Petugas mengunggah foto hasil perbaikan.
7. Petugas menekan **Tandai Selesai** dan mengonfirmasi.
8. Sistem menyimpan hasil, mengubah status penugasan dan laporan menjadi *Selesai*, dan mencatat log.

### 5.4 Alur Alternatif

| Kondisi | Respons Sistem |
|---|---|
| Foto > 5 MB atau format salah | Tampilkan pesan kesalahan, minta unggah ulang |
| Tutup tugas tanpa foto | Tolak dan minta unggah foto lebih dulu |
| Akses tugas petugas lain | Tolak akses (403/404) |
| Sesi habis saat mengisi | Arahkan ke login, data formulir tidak boleh menyebabkan penyimpanan ganda |
| Koneksi terputus saat unggah | Tampilkan pesan gagal dengan opsi coba lagi |

---

## 6. Kebutuhan Data

Memakai skema ERD proposal tanpa mengubah struktur dasar. Atribut yang dipakai modul ini:

| Tabel | Atribut Relevan | Penggunaan |
|---|---|---|
| `disposisi_penugasan` | `id`, `laporan_id`, `admin_id`, `petugas_id`, `tanggal_disposisi`, `catatan_instruksi`, `status_penugasan` | Sumber daftar tugas, perubahan status penugasan |
| `laporan_kerusakan` | `nomor_tiket`, `judul`, `deskripsi_kondisi`, `latitude`, `longitude`, `foto_bukti_sebelum`, `status`, `prioritas`, `kelurahan_id`, `kategori_id` | Detail tugas, peta, dan pembaruan status laporan |
| `hasil_perbaikan` | `disposisi_id`, `petugas_id`, `foto_bukti_sesudah`, `catatan_perbaikan`, `tanggal_selesai` | Bukti dan penutupan tugas |
| `kelurahan`, `kecamatan` | nama wilayah | Tampilan lokasi |
| `kategori_infrastruktur` | `nama_kategori` | Tampilan kategori |
| `users` | `id`, `role` | Kepemilikan tugas dan otorisasi |

**Kebutuhan yang belum tercakup ERD (perlu keputusan tim):**

1. **Riwayat status.** Proposal menyebut audit log (SKF-09, Base Services) tetapi ERD tidak memiliki tabel khususnya. Usulan: tabel `riwayat_status` (`id`, `laporan_id`, `status_lama`, `status_baru`, `diubah_oleh`, `catatan`, `created_at`). Perlu dikoordinasikan dengan PIC PBI-25 dan PBI-6.
2. **Banyak foto.** `foto_bukti_sesudah` hanya satu kolom `varchar(255)`. Bila ingin banyak foto per tugas, diperlukan tabel `foto_hasil_perbaikan`; bila tidak, cukup satu foto utama.
3. **Waktu mulai pengerjaan.** Untuk analisis durasi (SLA), disarankan kolom `tanggal_mulai` pada `disposisi_penugasan` atau dicatat via riwayat status.

---

## 7. Kebutuhan Non-Fungsional

| ID | Kebutuhan | Penerapan pada Modul |
|---|---|---|
| NFR-01 | Kinerja | Halaman daftar dan detail dimuat ≤ 3 detik; marker peta ≤ 2 detik. Gunakan paginasi pada daftar tugas. |
| NFR-02 | Keamanan | Proteksi CSRF pada semua form, validasi dan sanitasi input, validasi tipe dan ukuran berkas (jpg/jpeg/png, ≤ 5 MB), otorisasi berbasis role dan kepemilikan tugas. |
| NFR-03 | Usability | **Mobile-first**: tombol cukup besar untuk dipakai di lapangan, peta responsif, unggah foto dari kamera atau galeri. |
| NFR-04 | Keandalan dan pengujian | Skenario utama modul lolos Laravel Dusk (E2E) dengan kelulusan 100%. |
| NFR-05 | Ketersediaan | Dapat diakses 24/7; transaksi penutupan tugas bersifat atomik. |

---

## 8. Kebutuhan Teknis dan Desain Solusi

| Aspek | Keputusan |
|---|---|
| Backend | PHP 8.2+, Laravel 10.x/11.x (MVC) |
| Basis data | MySQL 8.0 via Eloquent ORM; gunakan `DB::transaction` saat penutupan tugas |
| Frontend | Blade + Tailwind CSS 3.x + JavaScript ES6 |
| Peta | Leaflet.js dengan tile OpenStreetMap (marker pada koordinat laporan) |
| Navigasi | Tautan ke layanan peta eksternal berbasis koordinat (deep link). Leaflet sendiri tidak menyediakan routing, sehingga rute turn-by-turn dilakukan oleh aplikasi peta eksternal. *(Asumsi, perlu persetujuan tim)* |
| Penyimpanan foto | Local Asset Storage; nama berkas dibuat unik; validasi lewat Media Upload & Validation Handler |
| Otorisasi | Middleware role `petugas` + Laravel Policy untuk kepemilikan disposisi |
| Pengujian | Laravel Dusk + ChromeDriver |

**Usulan rute (indikatif):**

| Method | Path | Fungsi |
|---|---|---|
| GET | `/petugas/tugas` | Daftar tugas (PBI-19) |
| GET | `/petugas/tugas/{id}` | Detail tugas + peta (PBI-19) |
| POST | `/petugas/tugas/{id}/terima` | Terima tugas (PBI-19) |
| POST | `/petugas/tugas/{id}/progres` | Update progres + catatan + foto (PBI-20) |
| POST | `/petugas/tugas/{id}/selesai` | Tutup tugas (PBI-21) |

---

## 9. Kebutuhan UI/UX

Mockup final belum tersedia dalam proposal (bagian 4.5 hanya berisi dashboard, form lapor, dashboard operasional, dan kelola wilayah). Panduan minimum:

1. **Halaman Tugas Saya:** kartu atau tabel tugas dengan lencana status dan prioritas berwarna, filter status di bagian atas.
2. **Halaman Detail Tugas:** foto awal, deskripsi, instruksi admin, peta, tombol *Navigasi*, dan tombol aksi yang berubah sesuai status (Terima, Mulai, Tandai Selesai).
3. **Form Update Progres:** pilihan status, kolom catatan, area unggah foto dengan pratinjau.
4. **Dialog Konfirmasi Selesai:** ringkasan singkat dan peringatan bahwa aksi tidak dapat dibatalkan.
5. Gunakan umpan balik jelas (toast atau alert) untuk sukses dan gagal.

---

## 10. Ketergantungan, Asumsi, dan Risiko

### 10.1 Ketergantungan

| Dependensi | Pemilik | Dampak bila terlambat |
|---|---|---|
| Disposisi dan penetapan petugas (PBI-16) | Muhammad Daffa Reifansya | Daftar tugas tidak memiliki data nyata, gunakan seeder sebagai pengganti sementara |
| Akun dan role petugas (PBI-4, PBI-5, PBI-17/18) | Muhammad Daffa Fachrurozi / Muhammad Daffa Reifansya | Login petugas dan RBAC tidak dapat diuji |
| Laporan yang sudah disetujui dan berprioritas (PBI-14, PBI-15) | Wahyu Wijaya | Status dan prioritas laporan tidak tersedia |
| Master wilayah dan kategori (PBI-1 sampai PBI-3, PBI-10) | Rakean Ahmad Zayyid Ardhi / I Nyoman Aditya Wahyu Nughraha | Nama wilayah dan kategori tidak tampil |

### 10.2 Asumsi

1. Petugas mengakses sistem melalui peramban ponsel maupun desktop.
2. Satu disposisi ditujukan kepada satu petugas (sesuai ERD: `petugas_id` tunggal).
3. Alur status penugasan pada 5.1 disepakati dengan PIC disposisi.
4. Navigasi rute memanfaatkan aplikasi peta eksternal.

### 10.3 Risiko dan Mitigasi

| Risiko | Mitigasi |
|---|---|
| Sinyal buruk di lapangan menyebabkan unggah foto gagal | Pesan gagal yang jelas, opsi coba lagi, batas 5 MB menjaga ukuran tetap ringan |
| Data disposisi dari PBI-16 belum siap | Siapkan seeder data uji |
| Perbedaan definisi status antarmodul | Sepakati daftar status bersama sebelum implementasi |
| Ketiadaan tabel riwayat status di ERD | Putuskan lebih awal pada sprint planning |
| Penutupan ganda akibat klik berulang | Validasi status di sisi server dan transaksi atomik |

---

## 11. Rencana Pengujian

### 11.1 Skenario Laravel Dusk (E2E)

| ID | Skenario | Hasil Diharapkan |
|---|---|---|
| TC-19-01 | Petugas login dan membuka Tugas Saya | Hanya tugas miliknya yang tampil |
| TC-19-02 | Petugas membuka detail tugas | Peta tampil, marker sesuai koordinat |
| TC-19-03 | Petugas menekan Navigasi | Tautan menuju koordinat yang benar |
| TC-19-04 | Petugas mengakses tugas milik petugas lain | Akses ditolak |
| TC-19-05 | Petugas menerima tugas | Status menjadi *Diterima* |
| TC-20-01 | Mulai pengerjaan dan simpan catatan | Status menjadi *Dalam Pengerjaan*, catatan tersimpan |
| TC-20-02 | Unggah foto `.jpg` valid (< 5 MB) | Foto tersimpan dan tampil |
| TC-20-03 | Unggah berkas `.pdf` atau > 5 MB | Ditolak dengan pesan kesalahan |
| TC-20-04 | Ubah progres pada tugas yang sudah selesai | Ditolak |
| TC-21-01 | Tutup tugas tanpa foto | Ditolak, diminta unggah foto |
| TC-21-02 | Tutup tugas dengan foto dan konfirmasi | Status penugasan dan laporan = *Selesai*, `tanggal_selesai` terisi |
| TC-21-03 | Klik tutup dua kali | Tidak ada data ganda |
| TC-21-04 | Pengguna ber-role non-petugas membuka halaman modul | Akses ditolak |

### 11.2 Pengujian Pendukung

- Unit/feature test untuk Policy kepemilikan tugas dan validasi transisi status.
- Uji responsivitas pada layar ponsel.
- Uji performa waktu muat halaman daftar dan detail.

---

## 12. Definition of Done

- [ ] Seluruh kebutuhan *Must* pada PBI-19, PBI-20, dan PBI-21 terimplementasi.
- [ ] Semua kriteria penerimaan terpenuhi.
- [ ] Skenario Laravel Dusk pada bagian 11.1 lolos 100%.
- [ ] Validasi berkas, CSRF, dan otorisasi kepemilikan tugas teruji.
- [ ] Tampilan berfungsi baik pada ponsel dan desktop.
- [ ] Perubahan status tercatat pada log/riwayat.
- [ ] Kode di-merge ke branch utama melalui Git dan lolos review rekan.
- [ ] Demo kepada tim pada akhir Sprint 1.

---

## 13. Pertanyaan Terbuka

1. Apakah nama status penugasan pada bagian 5.1 sudah sesuai dengan yang dipakai PBI-16?
2. Apakah tabel riwayat status akan ditambahkan ke ERD, dan siapa pemiliknya?
3. Apakah satu tugas boleh memiliki lebih dari satu foto hasil?
4. Apakah petugas boleh menolak tugas? (Proposal hanya menyebut aksi menerima, `acceptTask`.)
5. Apakah ada pembatasan teknis untuk deep link navigasi (aplikasi peta yang dituju)?

---

## 14. Riwayat Revisi

| Versi | Tanggal | Penulis | Perubahan |
|---|---|---|---|
| 0.1 | 7 November 2026 | Baso Aditya Riski | Draft awal berdasarkan proposal INFRA-DAYA |
