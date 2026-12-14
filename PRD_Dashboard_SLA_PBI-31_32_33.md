# PRD: Dashboard SLA — INFRA-DAYA

| Atribut | Keterangan |
|---|---|
| **Produk** | INFRA-DAYA: Infrastruktur dan Daya Tanggap Kota Bandung |
| **Fitur** | Dashboard SLA |
| **Cakupan PBI** | PBI-31 Grafik Capaian SLA · PBI-32 Tabel Tugas Terlambat · PBI-33 Atur Standar Target Waktu |
| **Sprint** | Sprint 2: Pemantauan, Visualisasi, dan Interaksi Publik (minggu pengerjaan tidak dinyatakan eksplisit pada tabel jadwal proposal) |
| **PIC** | I Nyoman Aditya Wahyu Nughraha (102022400202) |
| **Kelompok** | Kelompok E |
| **Sumber** | Proposal Pengembangan Produk INFRA-DAYA V01 (5 Oktober 2026) |
| **Status** | Draft v0.1 |

---

## 1. Ringkasan

Fitur **Dashboard SLA** memungkinkan Admin DSDABM dan Pimpinan memantau kecepatan penanganan laporan kerusakan terhadap standar waktu yang ditetapkan. Fitur ini terdiri dari tiga PBI:

| PBI | Nama | Ringkasan |
|---|---|---|
| PBI-31 | Grafik Capaian SLA | Visualisasi persentase laporan yang ditangani sesuai target waktu. |
| PBI-32 | Tabel Tugas Terlambat | Daftar laporan yang melewati target waktu dan belum selesai. |
| PBI-33 | Atur Standar Target Waktu | Admin menetapkan target waktu respons dan penyelesaian per kategori. |

## 2. Latar Belakang dan Masalah

Pada proses existing, tim operasional DSDABM menangani perbaikan tanpa acuan standar waktu tanggap (SLA) yang terukur, dan rekapitulasi dilakukan manual lewat spreadsheet. Pimpinan tidak memiliki dasar objektif untuk menilai kinerja dinas. INFRA-DAYA perlu:

1. Menyediakan standar target waktu yang dapat diatur tanpa mengubah kode.
2. Menghitung capaian SLA secara otomatis dari data laporan dan disposisi.
3. Menandai laporan yang terlambat agar dapat ditindaklanjuti.

Fitur ini mendukung SKF-11 (Dashboard Analitik Eksekutif dan SLA), UC-09 (Akses Dashboard Analitik & SLA), dan SDGs 9 Target 9.1.

## 3. Tujuan dan Metrik Keberhasilan

### 3.1 Tujuan
- Admin dapat menetapkan dan mengubah standar target waktu per kategori.
- Admin dan Pimpinan dapat melihat capaian SLA dalam bentuk grafik untuk periode tertentu.
- Admin dan Pimpinan dapat mengidentifikasi laporan terlambat beserta lama keterlambatannya.

### 3.2 Metrik Keberhasilan

| Metrik | Target |
|---|---|
| Seluruh skenario Laravel Dusk PBI-31, 32, 33 lulus | 100% (NFR-04) |
| Waktu muat halaman dashboard SLA | ≤ 3 detik pada koneksi ≥ 10 Mbps (NFR-01) |
| Akurasi perhitungan capaian SLA terhadap data uji | 100% sesuai perhitungan manual |
| Akses fungsi ubah target oleh peran selain Admin | Ditolak 100% (HTTP 403) |

## 4. Ruang Lingkup

### 4.1 In Scope
- Halaman pengaturan standar target waktu per kategori (Admin).
- Perhitungan capaian SLA respons dan penyelesaian.
- Grafik capaian SLA dengan filter periode.
- Tabel laporan terlambat dengan pengurutan dan paginasi.
- Data awal target waktu (seeder).
- Pengujian otomatis Laravel Dusk.

### 4.2 Out of Scope
- Dashboard Pimpinan: grafik tren, ranking kecamatan, KPI (PBI-34, 35, 36).
- Heatmap kepadatan kerusakan dan peta sebaran (PBI-22 sampai 24).
- Ekspor PDF/Excel dan rekapitulasi periodik (PBI-37, 38, 39).
- Perhitungan skor prioritas dan deteksi duplikat (PBI-41, 42).
- Notifikasi otomatis keterlambatan (tidak disebut pada proposal).
- Pembuatan data laporan, verifikasi, dan disposisi (PBI-7, 13 sampai 21).

## 5. Pengguna dan Hak Akses

| Peran | PBI-31 Grafik | PBI-32 Tabel | PBI-33 Atur Target |
|---|---|---|---|
| **Admin DSDABM** | Lihat | Lihat | Lihat dan ubah |
| **Pimpinan** | Lihat | Lihat | Lihat (hanya baca) |
| **Warga** | Tidak ada akses | Tidak ada akses | Tidak ada akses |
| **Petugas Lapangan** | Tidak ada akses | Tidak ada akses | Tidak ada akses |

Pembatasan akses menggunakan Role-Based Access Control (SKF-01). Pimpinan hanya membaca pengaturan target karena proposal memberi hak mengelola master data kepada Admin.

## 6. Definisi Perhitungan SLA *(asumsi, lihat bagian 11)*

| Istilah | Definisi |
|---|---|
| **Waktu respons** | `disposisi_penugasan.tanggal_disposisi` dikurangi `laporan_kerusakan.created_at`. |
| **Waktu penyelesaian** | `hasil_perbaikan.tanggal_selesai` dikurangi `laporan_kerusakan.created_at`. |
| **Satuan** | Jam kalender (bukan jam kerja). |
| **Laporan terukur** | Laporan berstatus Diproses atau Selesai. Laporan Menunggu Verifikasi dan Ditolak tidak dihitung. |
| **Memenuhi SLA** | Waktu aktual ≤ target kategori yang berlaku. |
| **Capaian SLA (%)** | Jumlah laporan memenuhi SLA ÷ jumlah laporan terukur × 100. Jika jumlah terukur 0, ditampilkan "Tidak ada data". |
| **Terlambat** | Laporan yang belum selesai dan waktu berjalan sejak `created_at` telah melewati target penyelesaian kategorinya. |

## 7. Rincian Kebutuhan per PBI

### 7.1 PBI-33: Atur Standar Target Waktu

*(Dikerjakan pertama karena PBI-31 dan PBI-32 bergantung pada data target.)*

**User story**
> Sebagai Admin DSDABM, saya ingin menetapkan standar target waktu respons dan penyelesaian untuk tiap kategori agar kinerja penanganan dapat diukur secara konsisten.

**Kebutuhan fungsional**

| ID | Kebutuhan |
|---|---|
| KF-33.1 | Sistem menampilkan tabel target waktu: kategori, target respons (jam), target penyelesaian (jam), terakhir diubah. |
| KF-33.2 | Admin dapat mengubah target respons dan target penyelesaian setiap kategori. |
| KF-33.3 | Setiap kategori aktif selalu memiliki satu pasang target. Target awal diisi otomatis dari seeder, dan kategori baru memperoleh nilai default sistem. |
| KF-33.4 | Perubahan target berlaku untuk perhitungan selanjutnya dan tercatat (waktu ubah dan pengguna pengubah). |
| KF-33.5 | Pimpinan dapat melihat halaman ini tanpa tombol ubah. |

**Aturan validasi**

| Field | Aturan |
|---|---|
| `target_respon_jam` | Wajib, bilangan bulat, minimal 1, maksimal 720. |
| `target_selesai_jam` | Wajib, bilangan bulat, minimal 1, maksimal 8760, dan harus ≥ `target_respon_jam`. |

**Kriteria penerimaan**

- **Given** Admin membuka halaman target, **when** halaman dimuat, **then** seluruh kategori tampil beserta targetnya.
- **Given** Admin mengisi target valid, **when** menyimpan, **then** nilai tersimpan dan pesan sukses ditampilkan.
- **Given** target penyelesaian lebih kecil dari target respons, **when** disimpan, **then** sistem menolak dengan pesan validasi.
- **Given** nilai kosong, nol, negatif, atau bukan angka, **when** disimpan, **then** sistem menolak dengan pesan validasi.
- **Given** pengguna Pimpinan membuka halaman, **then** data tampil tanpa aksi ubah, dan permintaan ubah ditolak HTTP 403.
- **Given** pengguna Warga atau Petugas mengakses halaman, **then** sistem mengembalikan HTTP 403.

### 7.2 PBI-31: Grafik Capaian SLA

**User story**
> Sebagai Admin DSDABM atau Pimpinan, saya ingin melihat grafik capaian SLA agar saya dapat menilai seberapa cepat dinas menangani laporan.

**Kebutuhan fungsional**

| ID | Kebutuhan |
|---|---|
| KF-31.1 | Dashboard menampilkan kartu ringkasan: total laporan terukur, jumlah memenuhi SLA, jumlah melewati SLA, dan persentase capaian SLA keseluruhan. |
| KF-31.2 | Sistem menampilkan grafik batang capaian SLA (%) per kategori, dengan dua seri: SLA respons dan SLA penyelesaian. |
| KF-31.3 | Sistem menampilkan grafik donat proporsi laporan memenuhi dan melewati SLA penyelesaian. |
| KF-31.4 | Filter periode berdasarkan tanggal laporan dibuat: 7 hari terakhir, 30 hari terakhir (default), bulan ini, atau rentang tanggal kustom. |
| KF-31.5 | Setiap batang menampilkan nilai persentase dan jumlah laporan saat kursor diarahkan (tooltip). |
| KF-31.6 | Jika tidak ada data pada periode terpilih, sistem menampilkan pesan "Tidak ada data pada periode ini" sebagai pengganti grafik. |
| KF-31.7 | Grafik dirender di sisi klien menggunakan pustaka grafik JavaScript. Data dikirim dalam format JSON dari server. |
| KF-31.8 | Tampilan responsif pada ponsel dan desktop. |

**Kriteria penerimaan**

- **Given** terdapat 10 laporan terukur dan 8 memenuhi target, **when** Admin membuka dashboard, **then** capaian keseluruhan tampil 80%.
- **Given** laporan memiliki waktu aktual tepat sama dengan target, **then** dihitung memenuhi SLA.
- **Given** Admin memilih periode berbeda, **when** filter diterapkan, **then** kartu dan grafik diperbarui sesuai periode.
- **Given** tidak ada laporan terukur pada periode, **then** pesan "Tidak ada data pada periode ini" tampil.
- **Given** laporan berstatus Menunggu Verifikasi atau Ditolak, **then** laporan tidak dihitung.
- **Given** pengguna Pimpinan membuka dashboard, **then** grafik tampil sama seperti Admin.
- **Given** pengguna Warga atau Petugas membuka dashboard, **then** HTTP 403.

### 7.3 PBI-32: Tabel Tugas Terlambat

**User story**
> Sebagai Admin DSDABM atau Pimpinan, saya ingin melihat daftar laporan yang terlambat ditangani agar dapat segera menindaklanjutinya.

**Kebutuhan fungsional**

| ID | Kebutuhan |
|---|---|
| KF-32.1 | Sistem menampilkan tabel laporan terlambat dengan kolom: nomor tiket, judul, kategori, kecamatan/kelurahan, petugas, tanggal laporan, target selesai, lama keterlambatan, dan status. |
| KF-32.2 | Lama keterlambatan ditampilkan dalam format hari dan jam, dihitung dari target selesai sampai waktu sekarang. |
| KF-32.3 | Default pengurutan berdasarkan keterlambatan terlama. Pengguna dapat mengurutkan berdasarkan tanggal laporan atau kategori. |
| KF-32.4 | Tabel dipaginasi (10 data per halaman). |
| KF-32.5 | Nomor tiket menjadi tautan ke halaman detail laporan. Jika halaman detail belum tersedia, nomor tiket ditampilkan sebagai teks. |
| KF-32.6 | Laporan selesai, ditolak, atau menunggu verifikasi tidak masuk tabel. |
| KF-32.7 | Jika tidak ada laporan terlambat, sistem menampilkan pesan "Tidak ada laporan terlambat". |
| KF-32.8 | Jumlah laporan terlambat juga ditampilkan sebagai angka pada kartu ringkasan dashboard. |

**Kriteria penerimaan**

- **Given** laporan berstatus Diproses telah melewati target penyelesaian, **when** halaman dimuat, **then** laporan tampil dengan lama keterlambatan yang benar.
- **Given** laporan berstatus Diproses belum melewati target, **then** laporan tidak tampil.
- **Given** laporan sudah Selesai (meski melewati target), **then** laporan tidak tampil pada tabel ini.
- **Given** terdapat lebih dari 10 laporan terlambat, **then** tabel menampilkan 10 per halaman dan urutan keterlambatan terlama di atas.
- **Given** Admin mengubah target di PBI-33 sehingga laporan tidak lagi terlambat, **when** halaman dimuat ulang, **then** laporan hilang dari tabel.
- **Given** tidak ada laporan terlambat, **then** pesan "Tidak ada laporan terlambat" tampil.
- **Given** Warga atau Petugas mengakses halaman, **then** HTTP 403.

## 8. Rancangan Data

Fitur ini membaca tabel `laporan_kerusakan`, `disposisi_penugasan`, `hasil_perbaikan`, `kategori_infrastruktur`, `kelurahan`, `kecamatan`, dan `users` dari ERD proposal. Satu tabel baru ditambahkan.

**Tabel baru: `sla_standar`**

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint, PK | Identitas. |
| `kategori_id` | bigint, FK unique | Relasi ke `kategori_infrastruktur`. Satu kategori satu baris. |
| `target_respon_jam` | unsigned int | Batas waktu dari laporan masuk hingga disposisi. |
| `target_selesai_jam` | unsigned int | Batas waktu dari laporan masuk hingga selesai. |
| `updated_by` | bigint, FK nullable | Admin yang terakhir mengubah (`users.id`). |
| `created_at`, `updated_at` | timestamp | Waktu pencatatan. |

**Relasi:** `kategori_infrastruktur` 1 : 1 `sla_standar`.

**Kolom yang dibaca:** `laporan_kerusakan.created_at`, `status`, `kategori_id`, `kelurahan_id`; `disposisi_penugasan.tanggal_disposisi`, `petugas_id`; `hasil_perbaikan.tanggal_selesai`.

## 9. Rancangan Antarmuka dan Alur

### 9.1 Halaman dan Rute (usulan)

| Halaman | Rute | Akses |
|---|---|---|
| Dashboard SLA (kartu, grafik, tabel terlambat) | `GET /sla` | Admin, Pimpinan |
| Data grafik (JSON) | `GET /sla/data` | Admin, Pimpinan |
| Pengaturan target waktu | `GET /sla/standar` | Admin (ubah), Pimpinan (baca) |
| Simpan target waktu | `PUT /sla/standar` | Admin |

### 9.2 Alur Utama
1. Admin membuka **Pengaturan → Standar Target Waktu**, mengubah target tiap kategori, lalu menyimpan (PBI-33).
2. Admin atau Pimpinan membuka **Dashboard SLA**.
3. Sistem menampilkan kartu ringkasan, grafik capaian SLA untuk periode default 30 hari (PBI-31), dan tabel laporan terlambat (PBI-32).
4. Pengguna mengganti periode, lalu kartu dan grafik diperbarui.

### 9.3 Alur Alternatif
- Validasi target gagal: formulir ditampilkan kembali dengan pesan kesalahan dan input sebelumnya dipertahankan.
- Periode tanpa data: pesan kosong ditampilkan.

## 10. Kebutuhan Non-Fungsional

| ID | Kebutuhan | Penerapan pada Fitur Ini |
|---|---|---|
| NFR-01 | Kinerja | Dashboard dimuat ≤ 3 detik. Agregasi dilakukan di basis data (query terkelompok), memakai indeks pada `created_at`, `status`, `kategori_id`. |
| NFR-02 | Keamanan | CSRF pada formulir, query lewat Eloquent/Query Builder, akses dibatasi middleware peran. |
| NFR-03 | Usability | Grafik dan tabel responsif (Tailwind CSS); tabel lebar dapat digulir horizontal. |
| NFR-04 | Pengujian | Skenario E2E Laravel Dusk lulus 100% (bagian 11). |
| NFR-05 | Ketersediaan | Perubahan skema melalui migration yang dapat di-rollback. |

## 11. Rencana Pengujian (Laravel Dusk)

| ID | Skenario | Hasil yang Diharapkan |
|---|---|---|
| T-33.1 | Admin mengubah target kategori dengan nilai valid | Tersimpan, pesan sukses tampil. |
| T-33.2 | Target penyelesaian < target respons | Ditolak dengan pesan validasi. |
| T-33.3 | Nilai kosong, nol, atau negatif | Ditolak dengan pesan validasi. |
| T-33.4 | Pimpinan membuka halaman target | Data tampil tanpa tombol ubah; ubah ditolak 403. |
| T-33.5 | Warga/Petugas membuka halaman target | HTTP 403. |
| T-31.1 | Data uji 10 laporan terukur, 8 memenuhi | Kartu menampilkan 80%. |
| T-31.2 | Waktu aktual tepat sama dengan target | Dihitung memenuhi SLA. |
| T-31.3 | Ganti filter periode | Kartu dan grafik berubah sesuai periode. |
| T-31.4 | Periode tanpa data | Pesan "Tidak ada data pada periode ini". |
| T-31.5 | Laporan Menunggu Verifikasi/Ditolak | Tidak dihitung. |
| T-32.1 | Laporan Diproses melewati target | Tampil dengan keterlambatan yang benar. |
| T-32.2 | Laporan Diproses belum melewati target | Tidak tampil. |
| T-32.3 | Laporan Selesai | Tidak tampil. |
| T-32.4 | Lebih dari 10 laporan terlambat | Paginasi 10 per halaman, terlama di atas. |
| T-32.5 | Target diubah sehingga laporan tidak terlambat | Laporan hilang dari tabel setelah muat ulang. |
| T-32.6 | Tidak ada laporan terlambat | Pesan "Tidak ada laporan terlambat". |

## 12. Asumsi, Dependensi, dan Risiko

### 12.1 Asumsi
1. Proposal tidak mendefinisikan rumus SLA. Dokumen ini mengusulkan dua jenis target (respons dan penyelesaian) dalam jam kalender, diukur dari waktu laporan dibuat. **Perlu dikonfirmasi tim/dosen.**
2. Standar target ditetapkan **per kategori**. Alternatif per tingkat prioritas dapat dipertimbangkan setelah PBI-11 dan PBI-15 selesai.
3. Nilai target awal (usulan seeder) belum ditentukan proposal, misalnya respons 24 jam dan penyelesaian 168 jam (7 hari). **Perlu dikonfirmasi.**
4. Target yang berlaku saat ini dipakai untuk menilai seluruh laporan, termasuk laporan lama (tidak ada snapshot target per laporan).
5. Pimpinan hanya membaca pengaturan target. Proposal memberi hak CRUD master data kepada Admin saja.
6. Proposal tidak menyebut pustaka grafik. Dokumen ini mengusulkan Chart.js yang dimuat sisi klien dan perlu disepakati.
7. Tabel `sla_standar` belum ada pada ERD proposal sehingga ERD dan class diagram perlu diperbarui.
8. Jadwal minggu pengerjaan fitur Dashboard SLA tidak tertulis jelas pada tabel proposal (tabel terpotong antar halaman). Diasumsikan Sprint 2.

### 12.2 Dependensi

| Dependensi | Keterangan |
|---|---|
| Master Kategori (PBI-10) | Sumber kategori untuk tabel target. |
| Pengajuan laporan (PBI-7) | Sumber `created_at` dan kategori laporan. |
| Verifikasi dan status laporan (PBI-13 sampai 15) | Sumber status Diproses atau Ditolak. |
| Disposisi digital (PBI-16, 17) | Sumber `tanggal_disposisi` dan petugas. |
| Update progres dan tutup tugas (PBI-20, 21) | Sumber `tanggal_selesai` pada `hasil_perbaikan`. |
| Autentikasi dan role (PBI-4, 5) | Pembatasan akses Admin dan Pimpinan. |
| Data wilayah (PBI-1, 2) | Tampilan kecamatan/kelurahan pada tabel terlambat. |

### 12.3 Risiko

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Fitur bergantung pada data PBI lain yang dikerjakan PIC berbeda | Sulit diuji tanpa data | Siapkan seeder/factory data uji dan sepakati nama kolom sejak awal sprint. |
| Perubahan target mengubah hasil historis | Hasil dashboard berubah | Dokumentasikan perilaku (asumsi 4); pertimbangkan snapshot jika dibutuhkan. |
| Agregasi lambat pada data besar | Melanggar NFR-01 | Gunakan query terkelompok, indeks, dan filter periode default. |
| Definisi SLA tidak sesuai harapan dinas | Pengerjaan ulang | Konfirmasi rumus sebelum implementasi. |

## 13. Definition of Done

- [ ] Migration dan seeder `sla_standar` berjalan tanpa galat.
- [ ] Seluruh kriteria penerimaan PBI-31, 32, 33 terpenuhi.
- [ ] Akses dibatasi sesuai bagian 5.
- [ ] Semua skenario Laravel Dusk pada bagian 11 lulus.
- [ ] Dashboard dimuat ≤ 3 detik dan responsif di ponsel dan desktop.
- [ ] Perhitungan SLA diverifikasi terhadap data uji manual.
- [ ] Kode di-merge ke branch utama melalui Git setelah ditinjau anggota tim.
- [ ] ERD dan class diagram diperbarui.

## 14. Jadwal

| Item | Waktu |
|---|---|
| Sprint | Sprint 2 |
| PIC | I Nyoman Aditya Wahyu Nughraha |
| Urutan pengerjaan | PBI-33 → PBI-31 → PBI-32 |

## 15. Referensi Kebutuhan Proposal

| Referensi | Keterkaitan |
|---|---|
| SKF-05 | Pengelolaan master data oleh Admin (dasar pengaturan target). |
| SKF-11 | Dashboard analitik eksekutif dan SLA. |
| UC-03 | Kelola master data (target waktu). |
| UC-09 | Akses Dashboard Analitik dan SLA (Admin, Pimpinan). |
| NFR-01 sampai NFR-05, TEK-01 sampai TEK-06 | Batasan kualitas dan teknologi. |
