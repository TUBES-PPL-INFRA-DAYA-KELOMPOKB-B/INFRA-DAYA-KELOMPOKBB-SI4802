# PRD PBI-37 · Rekap Laporan Periodik

| Atribut | Nilai |
|---|---|
| Produk | INFRA-DAYA · Pelaporan kerusakan infrastruktur Kota Bandung |
| Modul | Laporan & Ekspor |
| Tiket | IFD-38 · SCRUM Sprint 2 · Prioritas tinggi |
| Penanggung jawab | Muhammad Daffa Reifansya (akun Jira `ryfansya`) |
| Status pada ekspor Jira | To Do · Pengujian belum dijalankan |

## 1. Masalah, tujuan, dan ruang lingkup

Dalam proses yang dijelaskan pada proposal, rekap aduan disusun secara manual melalui spreadsheet. Admin Dinas DSDABM dan Pimpinan membutuhkan satu tampilan untuk menjawab dua pertanyaan: berapa laporan yang **dibuat** selama periode pilihan, dan bagaimana **status terbaru** laporan-laporan tersebut saat rekap dibuka?

**User story.** Sebagai Admin Dinas DSDABM atau Pimpinan, saya ingin memilih periode pembuatan laporan agar dapat memantau jumlah aduan masuk, melihat perkembangan penanganannya, dan memeriksa rincian laporan yang perlu dievaluasi.

PBI-37 memenuhi bagian penyaringan tanggal dari SKF-12 pada proposal. Hasilnya berupa rekap pada layar, dengan ringkasan, tabel berpaginasi, dan detail baca-saja. Proposal menugaskan ekspor PDF/Excel pada PBI-38 dan rekap per kategori pada PBI-39. Nama kategori dan wilayah tetap ditampilkan sebagai informasi setiap laporan. Filter kategori dan kecamatan merupakan kebutuhan tingkat modul dalam SKF-12, di luar kriteria penerimaan tiket ini.

## 2. Use case dan alur bisnis

**UC-P37 — Melihat rekap laporan periodik.** Pemicu adalah pengguna membuka menu **Rekap Laporan** atau memilih **Tampilkan**. Prasyarat akses adalah sesi aktif dengan peran Admin Dinas DSDABM atau Pimpinan. Saat berhasil, pengguna melihat ringkasan dan daftar dari periode aktif yang sama. Seluruh tindakan hanya membaca data.

| Langkah pengguna | Respons sistem |
|---|---|
| Membuka menu Rekap Laporan | Periksa sesi dan peran. Gunakan tanggal 1 bulan berjalan sampai hari ini menurut WIB, hitung ringkasan, lalu tampilkan halaman pertama. |
| Mengisi tanggal mulai dan akhir, lalu memilih **Tampilkan** | Validasi kedua tanggal. Jika valid dan pemuatan berhasil, aktifkan periode dan tampilkan halaman pertama. Jika input keliru, tampilkan kesalahan dan pertahankan periode aktif sebelumnya. |
| Berpindah halaman | Ambil baris untuk halaman tujuan dengan periode aktif. Ringkasan tetap mencakup seluruh periode. |
| Memilih **Lihat Detail**, lalu **Kembali ke Rekap** | Periksa akses dan ID, buka laporan yang dipilih dalam mode baca, lalu pulihkan periode dan halaman asal saat kembali. |
| Memilih **Reset** | Hitung ulang periode awal berdasarkan waktu server saat itu, lalu tampilkan halaman pertama. |
| Menerapkan periode tanpa laporan | Tampilkan seluruh jumlah sebesar nol, tabel kosong, pesan “Tidak ada laporan pada periode ini”, dan persentase “—”. |
| Memilih **Coba Lagi** setelah gagal memuat | Ulangi permintaan untuk periode yang gagal. Tampilkan label periode dan hasil baru setelah pembacaan berhasil. |

## 3. Aturan data dan perhitungan

- **Pemilihan laporan.** Gunakan `laporan_kerusakan.created_at`. Batas awal adalah 00.00 WIB pada tanggal mulai. Batas akhir eksklusif adalah 00.00 WIB sehari setelah tanggal akhir. Gunakan kondisi `created_at >= batas_awal AND created_at < batas_akhir_eksklusif`. Jika penyimpanan menggunakan UTC, konversikan kedua batas ke UTC sebelum pencarian.
- **Status.** Kelompokkan setiap ID laporan tepat sekali berdasarkan status terbaru saat pemuatan. Laporan yang dibuat pada Oktober dan selesai pada November tetap muncul di rekap Oktober. Setelah dimuat ulang pada November, statusnya tampil sebagai Selesai.
- **Penyelesaian.** Hitung `jumlah Selesai ÷ total laporan × 100%`, termasuk laporan Ditolak dalam penyebut. Tampilkan maksimal dua angka desimal. Untuk total nol, tampilkan “—” atau “Belum ada data”.
- **Contoh penerimaan.** Jika ada 2 Menunggu Verifikasi, 3 Diproses, 4 Selesai, dan 1 Ditolak, totalnya 10 dan penyelesaiannya 40%. Jika satu laporan Diproses kemudian selesai, pemuatan ulang menghasilkan 2, 2, 5, dan 1 dengan total 10 dan penyelesaian 50%.
- **Konsistensi.** Hitung ringkasan dan isi tabel dari himpunan laporan yang sama dalam satu pemuatan. Terapkan paginasi hanya pada baris tabel. Pertahankan laporan yang kehilangan referensi wilayah atau kategori dan beri penanda pada kolom terkait. Ikuti pemetaan status baku tim jika daftar status berubah.

## 4. Rancangan tampilan, input, dan output

Berikut rancangan teks halaman **Rekap Laporan** dengan data ilustratif untuk Oktober 2026.

| Bagian layar | Isi yang terlihat atau dapat dipilih |
|---|---|
| Filter | Tanggal mulai [01/10/2026] · Tanggal akhir [31/10/2026] · **Tampilkan** · **Reset** |
| Konteks hasil | Periode aktif 1–31 Oktober 2026 · Berdasarkan tanggal pembuatan laporan · Status terbaru saat dimuat · Terakhir diperbarui [tanggal dan waktu server] WIB |
| Kartu ringkasan | Total **10** · Menunggu Verifikasi **2** · Diproses **3** · Selesai **4** · Ditolak **1** · Penyelesaian **40%** |
| Tabel laporan | Nomor tiket, tanggal laporan, judul, kategori, kelurahan/kecamatan, status, aksi **Lihat Detail** |
| Navigasi | 20 laporan per halaman. Urutan `created_at DESC, id DESC`. Pergantian halaman mempertahankan rentang tanggal. |
| Detail baca-saja | Identitas tiket, tanggal, judul, deskripsi kondisi, kategori, wilayah, status, prioritas, dan **Kembali ke Rekap**. |

**Kontrak input.** Tanggal mulai dan akhir wajib berupa tanggal kalender yang valid. Tanggal yang sama menghasilkan periode satu hari. Nomor halaman harus bilangan bulat positif. Jika melewati batas, buka halaman terakhir yang tersedia atau halaman pertama untuk hasil kosong. ID detail harus merujuk ke laporan yang tersedia. Periksa autentikasi dan otorisasi pada setiap permintaan rekap maupun detail, termasuk akses langsung.

## 5. Model data

Gunakan tabel yang tersedia. Rekap dihitung saat dibaca tanpa menyimpan tabel rekap baru. Rancangan berikut mengikuti nama dan tipe pada tiket.

| Tabel | Kolom dan tipe | Pemakaian |
|---|---|---|
| `laporan_kerusakan` | `id BIGINT PK`, `nomor_tiket VARCHAR(50)`, `judul VARCHAR(255)`, `deskripsi_kondisi TEXT` | Identifikasi, tampilan daftar dan detail, penentu urutan kedua |
| `laporan_kerusakan` | `kategori_id BIGINT FK`, `kelurahan_id BIGINT FK`, `status ENUM`, `prioritas ENUM` | Relasi kategori/wilayah, pengelompokan status, prioritas pada detail |
| `laporan_kerusakan` | `created_at TIMESTAMP`, `updated_at TIMESTAMP` | Indeks pada `created_at` mendukung filter dan urutan. `updated_at` mencatat pembaruan laporan. |
| `kategori_infrastruktur` | `id BIGINT PK`, `nama_kategori VARCHAR(100)` | Nama kategori melalui `laporan_kerusakan.kategori_id` |
| `kelurahan` | `id BIGINT PK`, `nama_kelurahan VARCHAR(100)`, `kecamatan_id BIGINT FK` | Nama kelurahan melalui `laporan_kerusakan.kelurahan_id`, serta relasi ke kecamatan |
| `kecamatan` | `id BIGINT PK`, `nama_kecamatan VARCHAR(100)` | Nama kecamatan melalui `kelurahan.kecamatan_id` |
| `users` | `id BIGINT PK`, `role ENUM` | Pemeriksaan kewenangan pengguna aktif |

## 6. Kriteria penerimaan

| ID Jira | Hasil yang harus dapat dibuktikan |
|---|---|
| AC37-01 | Hanya role admin dan pimpinan yang dapat mengakses rekap serta detail melalui fitur ini. |
| AC37-02 | Pengguna tanpa sesi autentikasi tidak dapat mengakses data rekap. |
| AC37-03 | Periode awal dimulai pada tanggal pertama bulan berjalan dan berakhir hari ini berdasarkan WIB. |
| AC37-04 | Tanggal mulai dan akhir wajib valid; tanggal mulai tidak boleh melewati tanggal akhir. |
| AC37-05 | Periode satu hari diterima dan mencakup seluruh hari tersebut dalam WIB. |
| AC37-06 | Laporan dipilih berdasarkan created_at, bukan updated_at, tanggal disposisi, atau tanggal selesai. |
| AC37-07 | Sistem mencakup laporan tepat pada awal tanggal mulai dan mengecualikan laporan mulai pukul 00.00 pada hari setelah tanggal akhir. |
| AC37-08 | Ringkasan menampilkan total serta jumlah status Menunggu Verifikasi, Diproses, Selesai, dan Ditolak sesuai data. |
| AC37-09 | Setiap laporan dihitung satu kali; total laporan sama dengan penjumlahan seluruh kelompok status yang berlaku. |
| AC37-10 | Persentase penyelesaian dihitung dari jumlah laporan berstatus Selesai dibagi total laporan dalam periode, dikalikan 100%. |
| AC37-11 | Jika total laporan nol, persentase ditampilkan sebagai “—” atau “Belum ada data”, bukan 0% atau 100%. |
| AC37-12 | Tabel menampilkan nomor tiket, tanggal laporan, judul, kategori, kelurahan/kecamatan, status, dan aksi detail. |
| AC37-13 | Tabel diurutkan dari created_at terbaru, kemudian id terbesar jika waktu pembuatan sama. |
| AC37-14 | Tabel menampilkan 20 laporan per halaman; ringkasan tetap mencakup seluruh hasil periode. |
| AC37-15 | Pergantian halaman mempertahankan periode aktif. Penerapan periode baru mengembalikan tabel ke halaman pertama. |
| AC37-16 | Detail sesuai laporan yang dipilih dan ditampilkan dalam mode baca. Kembali ke rekap mempertahankan periode dan halaman sebelumnya. |
| AC37-17 | Reset mengembalikan periode awal bulan berjalan hingga hari ini dan halaman pertama. |
| AC37-18 | Periode tanpa data ditampilkan sebagai hasil kosong yang valid, berbeda dari kegagalan mengambil data. |
| AC37-19 | Periode aktif, keterangan dasar tanggal, dan waktu pembaruan terakhir terlihat pada halaman. |
| AC37-20 | Ringkasan dan tabel menggunakan filter serta pembacaan data yang konsisten dalam satu pemuatan. |
| AC37-21 | Kegagalan pengambilan data tidak menampilkan angka nol atau label periode baru sebagai hasil yang berhasil. |
| AC37-22 | Seluruh tindakan rekap tidak mengubah data laporan atau tabel terkait. |
| AC37-23 | Setelah status laporan berubah dan rekap dimuat ulang, tabel serta ringkasan mengikuti status terbaru. |
| AC37-24 | Kata sandi, hash, dan informasi akun yang tidak diperlukan tidak dikirim pada respons rekap. |

## 7. Skenario pengujian dan test case

Setiap baris merangkum satu skenario Jira. Untuk pengujian periode awal dan Reset, tetapkan waktu server pada 2 November 2026 WIB agar hasil dapat diulang.

| Skenario | Jenis | Test case Jira | Langkah dan hasil yang diharapkan |
|---|---|---|---|
| TS37-01 · Akses awal | Normal | TC37-01, TC37-02 | Masuk sebagai Admin lalu buka rekap. Periode aktif 1–2 November 2026 dan tabel mulai di halaman 1. Ulangi sebagai Pimpinan dan pastikan detail dapat dibaca. |
| TS37-02 · Perhitungan | Normal | TC37-03, TC37-28 | Gunakan 10 laporan pada contoh Oktober. Cocokkan keempat jumlah status dan hasil 40%. Ulangi dengan 1 Selesai dari 3 laporan untuk memperoleh 33,33%. |
| TS37-03 · Batas periode | Normal | TC37-04, TC37-05, TC37-21 | Untuk 1–31 Oktober, sertakan 1 Oktober 00.00 dan 31 Oktober 23.59.59 WIB. Keluarkan 30 September 23.59.59 dan 1 November 00.00 WIB. Ulangi untuk satu hari dan untuk penyimpanan timestamp UTC. |
| TS37-04 · Validasi tanggal | Exception | TC37-06, TC37-07, TC37-08 | Uji tiap tanggal kosong secara terpisah, tanggal kalender tidak valid melalui permintaan langsung, lalu rentang terbalik. Kesalahan ditampilkan dan periode baru tidak diterapkan. |
| TS37-05 · Hasil kosong | Normal | TC37-09 | Terapkan periode valid tanpa laporan. Semua jumlah nol, tabel menampilkan pesan kosong, dan penyelesaian “—”. |
| TS37-06 · Paginasi | Normal dan exception | TC37-10, TC37-11, TC37-27 | Dengan 25 laporan, cek 20 baris lalu 5 baris, periode tetap dan total selalu 25. Ganti periode dari halaman 2 untuk kembali ke halaman 1. Minta halaman 99 untuk menuju halaman terakhir, lalu uji 0 dan teks untuk mendapat kesalahan. |
| TS37-07 · Urutan | Normal | TC37-12 | Buat dua laporan dengan waktu pembuatan sama. ID terbesar tampil lebih dulu. |
| TS37-08 · Detail | Normal dan exception | TC37-13, TC37-14 | Buka tiket dari halaman 2 dan cocokkan ID serta isinya. Kembali ke periode dan halaman asal. Untuk ID yang tidak tersedia, tampilkan kesalahan tanpa membuka tiket lain. |
| TS37-09 · Reset | Normal | TC37-15 | Dari halaman lanjutan rekap Oktober, pilih Reset. Hasil kembali ke 1–2 November 2026, halaman 1. |
| TS37-10 · Pembatasan akses | Exception | TC37-16, TC37-17 | Akses rekap, ringkasan, tabel dan detail secara langsung dengan akun Warga, Petugas, lalu tanpa sesi. Data rekap tidak terkirim. |
| TS37-11 · Dasar tanggal | Normal | TC37-18, TC37-19 | Laporan dibuat Oktober dan diperbarui November masuk rekap Oktober. Laporan dibuat September dan diperbarui Oktober tetap berada di luar rekap Oktober. |
| TS37-12 · Status terbaru | Normal | TC37-20 | Ubah satu laporan Diproses menjadi Selesai melalui data uji, lalu muat ulang. Baris dan kedua jumlah status berubah sesuai contoh pada bagian 3. Total tetap. |
| TS37-13 · Gagal dan coba lagi | Normal dan exception | TC37-22, TC37-23 | Setelah hasil awal tampil, simulasikan kegagalan pembacaan saat memilih periode lain. Pesan gagal dan Coba Lagi muncul. Pulihkan sumber data, lalu ulangi untuk menampilkan periode yang tadi diminta. |
| TS37-14 · Referensi wilayah | Normal | TC37-24 | Siapkan laporan dengan referensi wilayah yang hilang. Laporan tetap muncul, dihitung satu kali, dan kolom menampilkan penanda wilayah tidak tersedia. |
| TS37-15 · Integritas dan privasi | Normal | TC37-25, TC37-26 | Bandingkan isi serta timestamp tabel sumber sebelum dan sesudah filter, paginasi, detail, dan Reset. Keduanya tetap sama. Periksa respons rekap dan detail untuk memastikan kredensial dan data akun berlebih tidak terkirim. |
| TS37-16 · Informasi tampilan | Normal | TC37-29 | Periksa label periode aktif, dasar tanggal pembuatan, status terbaru, dan waktu pembaruan server dalam WIB. |

**Rencana otomatisasi.** Gunakan Laravel Dusk untuk alur pengguna, feature test untuk hak akses dan validasi parameter, unit test untuk batas waktu serta rumus penyelesaian, dan integration test untuk filter data, agregasi, relasi, serta kegagalan pengambilan data. Setelah eksekusi, catat perintah, SHA commit, jumlah pengujian lulus/gagal/dilewati, serta bukti hasil dan tangkapan layar.

## 8. Acuan

- [Jira IFD-38 — PBI-37 Rekap laporan periodik](https://tubes-ppl.atlassian.net/browse/IFD-38). Ekspor tiket, halaman 1–8, memuat alur, mockup, model data, AC37-01–24, TC37-01–29, TS37-01–16, dan rencana pengujian otomatis.
- **Proposal PPL_V01_KELOMPOK E**. Acuan konteks proses bisnis dan peran aktor, SKF-12 (Rekapitulasi dan Ekspor Data Laporan), UC-10 (Ekspor Laporan), kebutuhan teknis TEK-01–04 dan TEK-06, serta pembagian PBI 37–39 dalam modul Laporan & Ekspor.

# PRD PBI-38 · Ekspor Dokumen PDF/Excel

| Atribut | Nilai |
|---|---|
| Produk dan modul | INFRA-DAYA · Laporan & Ekspor |
| Tiket | IFD-39 · SCRUM Sprint 2 · Prioritas tinggi |
| Penanggung jawab | Muhammad Daffa Reifansya (akun Jira `ryfansya`) |
| Acuan proposal | SKF-12 · Rekapitulasi dan Ekspor Data Laporan; UC-10 · Ekspor Laporan; TEK-07 · Pustaka Ekspor Dokumen |
| Status pada ekspor Jira | To Do · Pengujian belum dijalankan |

## 1. Tujuan dan ruang lingkup

**User story.** Sebagai Admin Dinas DSDABM atau Pimpinan, saya ingin mengunduh rekap kerusakan berdasarkan periode, kategori infrastruktur, dan kecamatan agar saya dapat mendokumentasikan hasil evaluasi dalam PDF atau mengolah rincian laporan dalam Excel.

PBI-37 menyediakan halaman **Rekap Laporan** dan menetapkan periode aktif. PBI-38 menggunakan periode tersebut sebagai dasar unduhan, menambahkan filter kategori dan kecamatan dalam dialog ekspor, lalu membaca data terbaru saat permintaan diproses. PBI-39 menangani rekapitulasi per kategori sebagai fitur tersendiri.

## 2. Use case dan alur bisnis

**UC-10 · Ekspor Laporan PDF/Excel.** Pengguna telah masuk sebagai Admin atau Pimpinan dan telah menerapkan periode pada halaman rekap. Pemicu ekspor adalah tindakan **Unduh** di dalam dialog. Hasil berhasil berupa satu berkas yang dapat dibuka dan berisi seluruh laporan yang cocok.

| Langkah atau kondisi | Respons sistem |
|---|---|
| Pengguna membuka **Ekspor** | Tampilkan periode aktif dari PBI-37, opsi kategori dan kecamatan dengan pilihan awal Semua, serta pilihan PDF dan Excel. Perubahan tanggal di halaman yang masih menunggu tindakan Tampilkan belum menjadi periode aktif. |
| Pengguna memilih **Batal** | Tutup dialog tanpa mengirim permintaan atau mengubah filter pada halaman rekap. |
| Pengguna memilih format, mengatur filter, lalu memilih **Unduh** | Nonaktifkan tombol selama permintaan berlangsung. Server memeriksa kembali sesi, peran, dan seluruh parameter sebelum membaca data. |
| Permintaan valid | Ambil seluruh laporan yang cocok, hitung ringkasan, susun PDF atau XLSX, kemudian kirim sebagai unduhan. Tombol Unduh dapat digunakan kembali. |
| Hasil pencarian kosong | Tetap hasilkan berkas valid dengan identitas filter, total dan jumlah status nol, persentase “—”, serta pesan “Tidak ada laporan sesuai filter”. |
| Filter keliru atau sesi berakhir | Tunjukkan kesalahan pada input terkait atau minta autentikasi kembali. Tolak pengiriman dokumen. |
| Pembacaan data atau pembentukan dokumen gagal | Tampilkan pesan gagal, aktifkan kembali tombol, dan sediakan **Coba Lagi**. Gunakan filter dan format sebelumnya serta periksa kembali kewenangan. |

## 3. Rancangan dialog dan kontrak input

| Komponen dialog | Parameter | Aturan |
|---|---|---|
| Periode rekap yang diterapkan | `tanggal_mulai`, `tanggal_akhir` | Kedua tanggal wajib valid. Tanggal akhir boleh sama dengan atau setelah tanggal mulai. Untuk mengganti periode, terapkan tanggal di halaman rekap. |
| Kategori infrastruktur | `kategori_id` | Awal **Semua**. Nilai kosong mencakup semua kategori. ID yang diberikan wajib tersedia. |
| Kecamatan | `kecamatan_id` | Awal **Semua**. Nilai kosong mencakup semua kecamatan. ID yang diberikan wajib tersedia. |
| Format dokumen | `format` | Wajib memilih **PDF** (`pdf`) atau **Excel** (`xlsx`). |
| Tindakan | **Unduh** / **Batal** | Satu klik Unduh memulai satu permintaan. Selama proses, tampilkan indikator dan cegah pengiriman berulang dari dialog. |

## 4. Aturan pemilihan dan perhitungan

1. Tentukan batas waktu berdasarkan WIB. Sertakan laporan sejak pukul 00.00 pada tanggal mulai hingga sebelum pukul 00.00 sehari setelah tanggal akhir. Gunakan `created_at` dan konversikan batas ke UTC jika timestamp tersimpan dalam UTC.
2. Gabungkan periode dan setiap filter terpilih dengan **AND**. Cocokkan kategori melalui laporan dan kecamatan melalui kelurahan. Pada pilihan Semua, pertahankan laporan yang referensinya hilang dan beri penanda pada kolom terkait. Jika filter spesifik digunakan, laporan harus memiliki referensi yang cocok untuk filter itu.
3. Ambil seluruh hasil lintas halaman. Tampilkan setiap ID tepat sekali dengan urutan `created_at DESC, id DESC`. Angka ringkasan dan rincian harus berasal dari himpunan data yang sama pada saat ekspor.
4. Kelompokkan status terbaru menjadi **Menunggu Verifikasi**, **Diproses**, **Selesai**, dan **Ditolak** sesuai pemetaan PBI-37. Total adalah jumlah seluruh kelompok. Persentase penyelesaian adalah `jumlah Selesai / total × 100%` dan ditampilkan maksimal dua angka desimal.
5. Contoh: periode aktif Oktober berisi 25 laporan. Jika filter kategori dan kecamatan menyisakan 5 laporan (1 Menunggu Verifikasi, 1 Diproses, 2 Selesai, 1 Ditolak), kedua format harus memuat kelima laporan dan menunjukkan penyelesaian **40%**, meskipun pengguna memulai ekspor dari halaman kedua.

## 5. Spesifikasi keluaran

Kedua format mencantumkan periode aktif, kategori, kecamatan, waktu ekspor dalam WIB, total, jumlah per status, serta persentase penyelesaian. Jelaskan bahwa periode merujuk pada tanggal pembuatan dan status dibaca saat ekspor. Setiap baris rincian memuat nomor tiket, tanggal laporan, judul, kategori, kelurahan, kecamatan, dan status.

| Ketentuan | PDF | Excel |
|---|---|---|
| Penyusunan | DomPDF, A4 lanskap, ringkasan diikuti tabel rincian | Maatwebsite/Laravel-Excel, lembar **Ringkasan** untuk filter dan indikator serta **Data Laporan** untuk rincian |
| Keterbacaan | Ulangi kepala tabel dan beri nomor halaman pada dokumen multihalaman. Bungkus judul panjang dan pertahankan karakter khusus. | Pertahankan judul lengkap, karakter khusus dan nomor tiket, termasuk angka nol di depan. Simpan angka ringkasan sebagai nilai numerik. |
| Teks pengguna | Perlakukan markup pada judul sebagai teks biasa. | Simpan judul dan nomor tiket sebagai teks eksplisit, termasuk nilai yang menyerupai formula. |
| Tipe konten | `application/pdf` | `application/vnd.openxmlformats-officedocument.spreadsheetml.sheet` |
| Contoh nama berkas¹ | `rekap-laporan_2026-10-01_2026-10-31.pdf` | `rekap-laporan_2026-10-01_2026-10-31.xlsx` |

¹ Pola nama merupakan usulan. Tiket mensyaratkan nama, ekstensi, dan tipe konten sesuai format.

Ekspor hanya membaca data. Batasi isi dokumen pada kolom rekap. Kecualikan identitas pelapor, email, nomor telepon, kata sandi, serta hash. Jika generator menggunakan berkas sementara, simpan di lokasi nonpublik dan bersihkan ketika selesai maupun gagal.

## 6. Model data

| Tabel yang dibaca | Kolom dan tipe menurut Jira | Peran dalam ekspor |
|---|---|---|
| `laporan_kerusakan` | `id BIGINT PK`, `nomor_tiket VARCHAR(50)`, `judul VARCHAR(255)`, `kategori_id BIGINT FK`, `kelurahan_id BIGINT FK`, `status ENUM`, `created_at TIMESTAMP` | Sumber rincian, filter periode/kategori, hitungan status dan urutan laporan |
| `kategori_infrastruktur` | `id BIGINT`, `nama_kategori VARCHAR(100)` | Pilihan dan label kategori melalui `laporan_kerusakan.kategori_id` |
| `kelurahan` | `id BIGINT`, `kecamatan_id BIGINT`, `nama_kelurahan VARCHAR(100)` | Nama kelurahan laporan serta relasi ke kecamatan |
| `kecamatan` | `id BIGINT`, `nama_kecamatan VARCHAR(100)` | Pilihan, pencocokan dan label kecamatan melalui `kelurahan.kecamatan_id` |
| `users` | `id BIGINT`, `role ENUM` | Pemeriksaan kewenangan pengguna yang meminta unduhan |

Parameter ekspor berlaku untuk satu permintaan. Fitur menggunakan tabel yang sudah tersedia.

## 7. Kriteria penerimaan

| ID Jira | Kriteria penerimaan |
|---|---|
| AC38-01 | Hanya role admin dan pimpinan dapat meminta ekspor melalui UI maupun request langsung. |
| AC38-02 | Pengguna tanpa sesi atau dengan sesi yang telah berakhir tidak menerima dokumen. |
| AC38-03 | Dialog menampilkan periode yang sudah diterapkan, bukan input tanggal yang belum diterapkan. |
| AC38-04 | Dialog menyediakan pilihan kategori dan kecamatan dengan nilai awal Semua serta format PDF/Excel. |
| AC38-05 | Periode wajib valid dan menggunakan seluruh tanggal mulai–akhir dalam WIB. |
| AC38-06 | ID kategori/kecamatan yang tidak tersedia ditolak; format selain PDF/XLSX ditolak. |
| AC38-07 | Filter periode, kategori, dan kecamatan digabung dengan hubungan AND. |
| AC38-08 | Ekspor mencakup seluruh laporan sesuai filter, termasuk yang berada di halaman tabel lainnya. |
| AC38-09 | Setiap laporan muncul tepat satu kali dan diurutkan berdasarkan created_at menurun, lalu id menurun. |
| AC38-10 | Ringkasan dan rincian dibentuk dari himpunan data yang sama dalam satu proses ekspor. |
| AC38-11 | Total laporan sama dengan penjumlahan jumlah setiap status yang berlaku. |
| AC38-12 | Persentase penyelesaian mengikuti rumus PBI-37 dan ditampilkan maksimal dua angka desimal. |
| AC38-13 | PDF dapat dibuka, berisi filter dan waktu ekspor, serta menggunakan tata letak A4 landscape yang terbaca. |
| AC38-14 | PDF beberapa halaman memiliki header tabel yang berulang dan nomor halaman; teks tidak terpotong atau bertumpuk. |
| AC38-15 | XLSX dapat dibuka dan memiliki lembar Ringkasan serta Data Laporan dengan isi sesuai ketentuan. |
| AC38-16 | Angka ringkasan pada Excel disimpan sebagai nilai numerik; data teks dari pengguna disimpan sebagai teks. |
| AC38-17 | Periode tanpa data menghasilkan dokumen valid dengan total nol, keterangan kosong, dan persentase “—”. |
| AC38-18 | Nama berkas dan tipe konten sesuai format yang dipilih. |
| AC38-19 | Nomor tiket dan teks laporan tetap utuh pada Excel, termasuk teks yang diawali karakter yang dapat dianggap formula. |
| AC38-20 | HTML atau skrip pada judul diperlakukan sebagai teks dan tidak dijalankan pada proses pembentukan dokumen. |
| AC38-21 | Dokumen tidak memuat password, hash, email, nomor telepon, atau identitas pelapor. |
| AC38-22 | Tombol Unduh dinonaktifkan selama permintaan berlangsung dan kembali dapat digunakan setelah selesai atau gagal. |
| AC38-23 | Pembatalan sebelum pengiriman tidak memulai ekspor atau mengubah filter rekap. |
| AC38-24 | Kegagalan ekspor ditampilkan sebagai kegagalan, bukan unduhan berhasil atau hasil kosong. |
| AC38-25 | Coba Lagi menggunakan filter dan format yang sama serta memvalidasi ulang kewenangan. |
| AC38-26 | Ekspor tidak membuat, mengubah, atau menghapus data sumber maupun timestamp-nya. |
| AC38-27 | Dokumen menyatakan bahwa periode memakai tanggal pembuatan dan status merupakan kondisi saat data ekspor dibaca. |

## 8. Skenario pengujian dan test case

**Data uji.** Siapkan akun Admin, Pimpinan, Warga dan Petugas. Gunakan periode 1–31 Oktober 2026 dengan 25 laporan, dua kategori, dua kecamatan, dan jumlah per status yang diketahui. Siapkan pula filter valid tanpa hasil, ID referensi yang tidak tersedia, serta laporan dengan judul panjang dan karakter khusus.

| Skenario | Jenis | Test case Jira | Langkah dan hasil yang diharapkan |
|---|---|---|---|
| TS38-01 · Periode dialog | Normal | TC38-01, TC38-02 | Buka dialog sebagai Admin dan Pimpinan. Periksa kedua pilihan Semua dan format. Ubah tanggal tanpa menekan Tampilkan, lalu buka dialog kembali. Periode masih 1–31 Oktober. |
| TS38-02 · Seluruh halaman | Normal | TC38-03, TC38-04, TC38-05 | Unduh PDF sebagai Admin dan XLSX sebagai Pimpinan. Ulangi dari halaman kedua. Dengan filter Semua, setiap berkas dapat dibuka dan memuat 25 laporan. |
| TS38-03 · Filter dan batas WIB | Normal | TC38-06, TC38-07 | Uji kategori saja, kecamatan saja, lalu kombinasi keduanya. Cocokkan nomor tiket dengan data uji. Laporan 1 Oktober 00.00 WIB masuk dan 1 November 00.00 WIB berada di luar periode. |
| TS38-04 · Parameter keliru | Exception | TC38-08, TC38-09, TC38-10 | Kirim tanggal kosong, tidak valid, atau terbalik; ID kategori/kecamatan yang hilang; serta format kosong, CSV atau EXE. Setiap permintaan ditolak tanpa unduhan atau perluasan filter. |
| TS38-05 · Hasil kosong | Normal | TC38-11 | Unduh kedua format untuk kombinasi valid tanpa hasil. Periksa filter, total nol, tanda “—”, serta pesan kosong dalam dokumen. |
| TS38-06 · Rekonsiliasi | Normal | TC38-12, TC38-13 | Pada data yang tetap, unduh kedua format dengan filter sama. Cocokkan tiket dan status per baris, jumlah baris dengan total, jumlah per status dengan data uji, dan persentasenya. |
| TS38-07 · Keterbacaan | Normal | TC38-14, TC38-15 | Gunakan cukup banyak baris untuk PDF multihalaman. Periksa judul panjang, pengulangan kepala tabel, nomor halaman, aksen, simbol dan tanda baca di hasil yang relevan. |
| TS38-08 · Teks pengguna | Exception | TC38-16, TC38-17 | Periksa judul seperti `=1+1` pada XLSX. Sel bertipe teks dan menampilkan isi asli. Judul yang memuat markup pada PDF terbaca sebagai teks. |
| TS38-09 · Struktur dokumen | Normal | TC38-18, TC38-19 | Periksa nama, ekstensi dan tipe konten unduhan. Pada XLSX, buka kedua lembar, periksa tipe numerik indikator serta tipe teks tiket dan judul. |
| TS38-10 · Kontrol dialog | Normal | TC38-20, TC38-21 | Ubah pilihan lalu batalkan. Dialog tertutup dan periode rekap tetap. Saat unduhan berlangsung, klik berulang menghasilkan satu permintaan. |
| TS38-11 · Hak akses | Exception | TC38-22, TC38-23 | Akses ekspor langsung sebagai Warga dan Petugas. Ulangi tanpa sesi dan dengan sesi yang berakhir setelah dialog dibuka. Seluruh percobaan ditolak tanpa dokumen. |
| TS38-12 · Pemulihan | Normal dan exception | TC38-24, TC38-25, TC38-26 | Simulasikan kegagalan query, lalu kegagalan masing-masing generator. Periksa pesan gagal dan ketiadaan unduhan rusak. Pulihkan layanan dan pilih Coba Lagi. Filter/format dipertahankan dan akses diperiksa ulang. |
| TS38-13 · Data terbaru | Normal | TC38-27 | Ubah status melalui data uji setelah rekap tampil dan sebelum ekspor. Dokumen mencantumkan waktu ekspor dan status terbaru pada rincian serta ringkasan. |
| TS38-14 · Referensi hilang | Normal | TC38-28 | Ekspor laporan dengan referensi kategori atau wilayah yang hilang. Pada Semua, baris tetap ada dengan penanda. Filter spesifik hanya meloloskan kecocokan yang dapat dibuktikan. |
| TS38-15 · Integritas dan privasi | Normal | TC38-29, TC38-30 | Bandingkan record serta timestamp sumber sebelum dan sesudah kedua ekspor. Periksa seluruh halaman dan lembar untuk memastikan identitas pelapor serta data akun yang dikecualikan tidak tercantum. |
| TS38-16 · Urutan | Normal | TC38-31 | Siapkan dua laporan dengan waktu pembuatan sama. Pada kedua format, ID terbesar tampil lebih dahulu dan setiap laporan muncul sekali. |
| TS38-17 · Berkas sementara | Normal | TC38-32 | Jika proses memakai berkas sementara, periksa akses publik dan pembersihan pada jalur berhasil maupun gagal. Berkas bersifat privat dan dibersihkan setelah tidak diperlukan. |

**Rencana verifikasi.** Gunakan Laravel Dusk untuk alur dialog, feature test untuk akses serta respons unduhan, unit test untuk batas WIB dan perhitungan, serta integration test untuk membaca kembali isi PDF/XLSX dan memeriksa pembersihan berkas. Periksa tata letak PDF multihalaman dan lebar kolom Excel secara visual. Sesudah eksekusi, catat perintah, SHA commit, hasil lulus/gagal/dilewati, dan lampirkan contoh berkas serta tangkapan layar.

## 9. Acuan

- [Jira IFD-39 · PBI-38 Ekspor dokumen PDF/Excel](https://tubes-ppl.atlassian.net/browse/IFD-39), ekspor tiket halaman 1–8.
- **Proposal PPL_V01_KELOMPOK E**, bagian SKF-12, UC-10, TEK-07 dan pembagian tugas Sprint 2.
- [PRD PBI-37 · Rekap Laporan Periodik](https://chatgpt.com/library?file_id=libfile_745550aa9c08819187c23c1022aa8ee2&account_id=personal), bagian periode aktif, status dan perhitungan penyelesaian.

# PRD PBI-39 · Rekapitulasi per Kategori

| Atribut | Nilai |
|---|---|
| Produk dan modul | INFRA-DAYA · Laporan & Ekspor |
| Tiket | IFD-40 · SCRUM Sprint 2 · Prioritas tinggi |
| Penanggung jawab | Muhammad Daffa Reifansya (akun Jira `ryfansya`) |
| Status pada ekspor Jira | To Do · Pengujian belum dijalankan |

## 1. Tujuan dan ruang lingkup

**User story.** Sebagai Admin Dinas DSDABM atau Pimpinan, saya ingin melihat rekap laporan kerusakan per kategori infrastruktur pada periode tertentu agar dapat membandingkan jumlah aduan, memantau perkembangan penanganan, dan menelusuri laporan yang membentuk setiap angka.

PBI-39 menyajikan tabel dan grafik per kategori beserta rincian laporannya. Dasar tanggal dan status mengikuti PBI-37. Dengan periode dan kondisi data yang sama, jumlah seluruh kelompok dalam PBI-39 harus sama dengan total rekap periodik PBI-37. Proposal menempatkan pengunduhan dokumen PDF/Excel pada PBI-38.

## 2. Use case dan alur bisnis

**UC-P39 · Rekapitulasi Laporan per Kategori.** Jira menggunakan UC-P39 sebagai ID tambahan yang dapat disesuaikan dengan penomoran tim. Aktornya adalah Admin Dinas DSDABM Kota Bandung dan Pimpinan yang memiliki sesi aktif. Sistem memeriksa kewenangan saat mengakses halaman, data grafik, dan rincian, termasuk permintaan langsung.

| Tindakan atau kondisi | Respons sistem |
|---|---|
| Buka **Rekapitulasi per Kategori** | Terapkan periode tanggal pertama bulan berjalan hingga hari ini dalam WIB. Baca master kategori dan laporan, lalu tampilkan tabel dan grafik dari hasil perhitungan yang sama. |
| Pilih tanggal mulai dan akhir, lalu **Tampilkan** | Validasi dua tanggal kalender dan urutannya. Jika valid, hitung ulang tabel dan grafik serta tampilkan periode aktif. Jika salah, tandai kesalahan dan pertahankan periode yang sudah diterapkan. |
| Pilih **Lihat Laporan** | Validasi kategori atau penanda kelompok khusus. Tampilkan nama kelompok, periode aktif, ringkasan, dan daftar laporan yang membentuk total kelompok. |
| Pindah halaman rincian | Pertahankan kategori dan periode. Tampilkan 20 laporan per halaman, diurutkan berdasarkan waktu pembuatan terbaru dan ID terbesar untuk waktu yang sama. Ringkasan mencakup seluruh hasil kategori. |
| Pilih **Kembali ke Rekapitulasi** atau **Reset** | Kembali memulihkan periode sebelumnya. Reset menerapkan tanggal pertama bulan berjalan sampai hari ini dan memperbarui tabel serta grafik. |
| Pemuatan atau pengelompokan gagal | Tampilkan pesan gagal dan **Coba Lagi**. Ulangi untuk periode yang gagal. Angka nol hanya ditampilkan setelah pembacaan berhasil. |

## 3. Aturan periode, pengelompokan, dan indikator

- **Periode.** Gunakan `created_at` sejak pukul 00.00 WIB tanggal mulai hingga sebelum pukul 00.00 WIB sehari setelah tanggal akhir. Rentang satu hari sah. Jika timestamp sumber dalam UTC, konversikan kedua batas sebelum mengambil data.
- **Identitas kategori.** Hitung setiap ID laporan tepat sekali berdasarkan ID kategori yang tersimpan. Dua kategori bernama sama tetap memiliki hitungan dan rincian masing-masing. Urutkan nama secara alfabetis dengan ID sebagai penentu tambahan.
- **Status.** Gunakan status terbaru saat data dibaca. Total kategori adalah jumlah Menunggu Verifikasi, Diproses, Selesai, dan Ditolak. Total periode mencakup seluruh kelompok, termasuk laporan dengan referensi kategori yang hilang.
- **Distribusi kategori** = jumlah laporan kategori ÷ total laporan periode × 100%. Indikator ini menjawab berapa bagian aduan yang berasal dari kategori tersebut.
- **Penyelesaian kategori** = jumlah Selesai pada kategori ÷ jumlah laporan kategori × 100%. Untuk keseluruhan periode, bagi total Selesai semua kategori dengan total laporan periode. Hitung dari jumlah dasar sebelum pembulatan. Tampilkan maksimal dua angka desimal.
- **Pembaruan.** Setelah muat ulang, perubahan status memperbarui kolom status dan penyelesaian. Pemindahan kategori mengurangi kelompok asal serta menambah kelompok tujuan. Total periode tetap untuk kedua perubahan tersebut.

### Contoh tabel rekap

Contoh ilustratif mengacu pada data uji Jira berisi 20 laporan dengan jumlah per kategori 8, 6, 4, dan 2. K0 merupakan kategori master tanpa laporan.

| Kategori | Menunggu Verifikasi | Diproses | Selesai | Ditolak | Total | Distribusi | Penyelesaian |
|---|---:|---:|---:|---:|---:|---:|---:|
| K0 | 0 | 0 | 0 | 0 | 0 | 0% | — |
| K1 | 1 | 2 | 4 | 1 | 8 | 40% | 50% |
| K2 | 1 | 1 | 4 | 0 | 6 | 30% | 66,67% |
| K3 | 1 | 2 | 1 | 0 | 4 | 20% | 25% |
| K4 | 0 | 1 | 1 | 0 | 2 | 10% | 50% |
| **Seluruh kategori** | **3** | **6** | **10** | **1** | **20** | **100%** | **50%** |

### Kondisi khusus

| Kondisi | Hasil pada layar |
|---|---|
| Satu kategori kosong dan periode berisi laporan lain | Pertahankan kategori dengan seluruh jumlah nol, distribusi 0%, dan penyelesaian “—”. Pada rincian, tampilkan “Tidak ada laporan pada kategori ini dalam periode yang dipilih”. |
| Master tersedia dan seluruh periode kosong | Tampilkan setiap kategori dengan jumlah nol, kedua persentase “—”, pesan “Tidak ada laporan pada periode ini”, serta keadaan tanpa data pada grafik. |
| Master dan laporan sama-sama kosong | Tampilkan “Data kategori belum tersedia”. |
| Referensi kategori pada laporan hilang | Gabungkan laporan tersebut dalam kelompok **Kategori tidak tersedia**. Sediakan rincian melalui penanda khusus yang divalidasi server. Tolak permintaan dengan ID master yang tidak dikenal. |
| Halaman rincian melebihi batas | Tampilkan halaman terakhir yang tersedia, atau halaman pertama jika kosong. Tolak nomor halaman nol, negatif, atau nonnumerik. |

## 4. Rancangan tampilan, input, dan output

| Halaman | Input dan kontrol | Output yang terlihat |
|---|---|---|
| Rekapitulasi per Kategori | Tanggal mulai, tanggal akhir, **Tampilkan**, **Reset** | Periode aktif, keterangan tanggal pembuatan, dasar status terbaru, waktu pembaruan dalam WIB, tabel seperti contoh, dan aksi **Lihat Laporan** di tiap kelompok. Grafik menggunakan nama kategori sebagai label dan total laporan sebagai nilai, dengan urutan yang sama seperti tabel. |
| Rincian kategori | ID kategori valid atau penanda kelompok khusus, periode aktif, nomor halaman, **Kembali ke Rekapitulasi** | Nama kelompok, ringkasan seluruh kategori dalam periode, daftar nomor tiket, tanggal, judul, lokasi kelurahan/kecamatan, dan status. |

Tampilkan nama kategori sebagai teks biasa pada tabel dan label grafik. Pastikan nama panjang terbaca dan kategori bernilai nol masih dapat dikenali. Semua tindakan bersifat baca-saja.

## 5. Model data

| Tabel | Kolom dan tipe menurut tiket | Kegunaan |
|---|---|---|
| `laporan_kerusakan` | `id BIGINT PK`, `nomor_tiket VARCHAR(50)`, `judul VARCHAR(255)`, `kategori_id BIGINT FK`, `kelurahan_id BIGINT FK`, `status ENUM`, `created_at TIMESTAMP` | Dasar periode, pengelompokan, status dan daftar rincian. |
| `kategori_infrastruktur` | `id BIGINT PK`, `nama_kategori VARCHAR(100)` | Daftar kategori, termasuk kategori tanpa laporan. |
| `kelurahan` | `id BIGINT`, `kecamatan_id BIGINT`, `nama_kelurahan VARCHAR(100)` | Lokasi laporan dan hubungan ke kecamatan. |
| `kecamatan` | `id BIGINT`, `nama_kecamatan VARCHAR(100)` | Nama kecamatan pada rincian. |
| `users` | `id BIGINT`, `role ENUM` | Pemeriksaan akses Admin dan Pimpinan. |

**Hasil agregasi per kelompok** dibentuk saat pembacaan. Hasilnya memuat `kategori_id` (ID atau NULL untuk kelompok khusus), `nama_kategori` (teks), serta jumlah dan persentase berikut.

| Field hasil | Tipe dan makna |
|---|---|
| `total_laporan` | Integer, jumlah laporan unik pada kelompok |
| `menunggu_verifikasi`, `diproses`, `selesai`, `ditolak` | Integer, jumlah laporan per status |
| `persentase_distribusi` | Angka atau NULL jika total periode nol |
| `persentase_penyelesaian` | Angka atau NULL jika total kelompok nol |

## 6. Kriteria penerimaan

| ID Jira | Hasil yang harus dapat dibuktikan |
|---|---|
| AC39-01 | Hanya role admin dan pimpinan dapat mengakses rekapitulasi dan rincian kategori melalui UI maupun request langsung. |
| AC39-02 | Pengguna tanpa sesi autentikasi tidak dapat mengakses data. |
| AC39-03 | Periode awal dimulai pada tanggal pertama bulan berjalan hingga hari ini dalam WIB. |
| AC39-04 | Tanggal mulai dan akhir wajib valid; tanggal mulai tidak boleh melewati tanggal akhir. |
| AC39-05 | Pemilihan periode menggunakan created_at, dengan awal tanggal mulai inklusif dan awal hari setelah tanggal akhir eksklusif. |
| AC39-06 | Kategori berasal dari master; kategori tanpa laporan tetap ditampilkan dengan nilai nol. |
| AC39-07 | Setiap laporan dihitung tepat satu kali berdasarkan kategori yang tersimpan. |
| AC39-08 | Total pada setiap kategori sama dengan penjumlahan seluruh status pada kategori tersebut. |
| AC39-09 | Total seluruh kelompok kategori sama dengan total laporan pada periode yang sama, termasuk kelompok data kategori tidak tersedia jika ada. |
| AC39-10 | Distribusi dihitung dari total kategori dibagi total seluruh laporan dalam periode, dikalikan 100%. |
| AC39-11 | Penyelesaian dihitung dari jumlah Selesai pada kategori dibagi total kategori, dikalikan 100%. |
| AC39-12 | Jika total kategori nol, penyelesaian ditampilkan “—”. Jika total seluruh laporan nol, seluruh distribusi ditampilkan “—”. |
| AC39-13 | Persentase ditampilkan maksimal dua angka desimal. Selisih kecil jumlah persentase akibat pembulatan tidak mengubah jumlah laporan. |
| AC39-14 | Tabel dan grafik menggunakan hasil agregasi yang sama sehingga jumlahnya konsisten. |
| AC39-15 | Grafik menunjukkan jumlah laporan per kategori dengan label yang terbaca; kategori nol tetap dapat dikenali pada label/tabel. |
| AC39-16 | Tabel dan grafik memakai urutan kategori yang sama: nama kategori alfabetis, dengan ID sebagai penentu tambahan jika nama sama. |
| AC39-17 | Lihat Laporan hanya menampilkan laporan kategori yang dipilih dalam periode aktif. |
| AC39-18 | Rincian menampilkan 20 laporan per halaman, diurutkan berdasarkan created_at menurun lalu id menurun. |
| AC39-19 | Pergantian halaman mempertahankan kategori dan periode; ringkasan tetap mencakup seluruh hasil kategori. |
| AC39-20 | Kembali dari rincian mempertahankan periode rekapitulasi. |
| AC39-21 | Reset mengembalikan periode awal bulan berjalan hingga hari ini. |
| AC39-22 | Hasil kosong dibedakan dari kegagalan pengambilan data. |
| AC39-23 | Laporan dengan kategori tidak tersedia tidak hilang dari total; tampil pada kelompok penanda tersendiri. |
| AC39-24 | Rincian kelompok “Kategori tidak tersedia” dapat dibuka melalui penanda khusus yang divalidasi server, bukan ID kategori fiktif. |
| AC39-25 | Periode aktif, dasar tanggal, status terbaru, dan waktu pembaruan terlihat pada halaman. |
| AC39-26 | Pemuatan ulang mengikuti perubahan status atau kategori laporan yang telah tersimpan. |
| AC39-27 | Seluruh proses tidak mengubah laporan, master kategori, atau timestamp sumber. |
| AC39-28 | Respons tidak memuat kredensial maupun data pribadi pelapor yang tidak diperlukan. |

## 7. Skenario pengujian dan test case

Gunakan periode uji 1–31 Oktober 2026. Untuk periode awal dan Reset, bekukan waktu server pada 2 November 2026 WIB. Setiap baris memetakan skenario ke test case asli Jira.

| Skenario | Jenis | Test case | Langkah dan hasil yang diharapkan |
|---|---|---|---|
| TS39-01 · Akses awal | Normal | TC39-01, TC39-02 | Masuk sebagai Admin. Periksa periode 1–2 November beserta tabel dan grafik. Ulangi sebagai Pimpinan dan buka rincian dalam mode baca. |
| TS39-02 · Total dan persentase | Normal | TC39-03, TC39-04, TC39-05, TC39-06 | Gunakan contoh 20 laporan pada bagian 3. Cocokkan total tiap kategori, status, distribusi, serta 10 dari 20 selesai. Uji pula kategori A dengan 1 dari 1 selesai dan B dengan 0 dari 9 selesai. Hasil keseluruhan harus 1 dari 10, yaitu 10%. |
| TS39-03 · Data kosong | Normal | TC39-07, TC39-08, TC39-09 | Periksa kategori kosong saat kategori lain berisi laporan, periode kosong saat master tersedia, lalu master dan periode sama-sama kosong. Cocokkan angka, tanda “—”, pesan, grafik, dan rincian sesuai bagian 3. |
| TS39-04 · Batas waktu | Normal | TC39-10, TC39-11, TC39-27 | Sertakan awal 1 Oktober dan akhir 31 Oktober WIB. Keluarkan awal 1 November. Ulangi untuk satu tanggal dan untuk data UTC di sekitar pergantian hari WIB. |
| TS39-05 · Tanggal salah | Exception | TC39-12, TC39-13 | Kirim tanggal kosong, teks, tanggal kalender yang keliru, lalu tanggal mulai setelah tanggal akhir. Tampilkan validasi dan pertahankan periode aktif. |
| TS39-06 · Konsistensi kelompok | Normal | TC39-14, TC39-15, TC39-16 | Cocokkan nilai dan urutan tabel dengan grafik. Gunakan nama yang urutannya berbeda dari ID serta dua ID bernama sama. Pastikan keduanya memiliki hitungan terpisah dan urutannya stabil. |
| TS39-07 · Rincian dan navigasi | Normal | TC39-17, TC39-18, TC39-19 | Pilih satu kategori berisi 25 laporan pada periode aktif dan laporan tambahan di luar periode. Halaman pertama berisi 20, halaman kedua 5, ringkasan tetap 25. Kembali ke rekap dan periksa periode asal. |
| TS39-08 · Reset | Normal | TC39-20 | Dari rekap Oktober, pilih Reset. Periode kembali ke 1–2 November 2026 dan tabel serta grafik dihitung ulang. |
| TS39-09 · Akses ditolak | Exception | TC39-21, TC39-22, TC39-23 | Minta rincian ID kategori yang tidak tersedia. Uji akses langsung ke tabel, grafik dan rincian sebagai Warga, Petugas, serta tanpa sesi. Tolak permintaan tanpa mengirim data. |
| TS39-10 · Referensi kategori hilang | Normal | TC39-24 | Gunakan laporan dengan referensi kategori yang hilang. Periksa total periode dan buka rincian kelompok khusus. Laporan muncul tepat sekali. |
| TS39-11 · Data berubah | Normal | TC39-25, TC39-26 | Ubah satu status Diproses menjadi Selesai dalam data uji, lalu muat ulang. Jumlah status dan penyelesaian berubah. Pindahkan satu laporan dari K1 ke K2, lalu muat ulang. K1 turun satu, K2 naik satu, total periode tetap. |
| TS39-12 · Gagal dan coba lagi | Normal dan exception | TC39-28, TC39-29 | Setelah hasil valid tampil, simulasikan kegagalan saat memilih periode lain. Periksa pesan gagal. Pulihkan data, pilih Coba Lagi, dan cocokkan hasil dengan periode yang semula gagal. |
| TS39-13 · Integritas dan privasi | Normal | TC39-30, TC39-31 | Bandingkan data dan timestamp sumber sebelum dan sesudah filter, rincian, paginasi, dan Reset. Periksa respons tabel, grafik dan rincian agar hanya memuat informasi yang diperlukan. |
| TS39-14 · Pembulatan | Normal | TC39-32 | Satu laporan kategori dari tiga laporan periode menghasilkan distribusi 33,33%. Jumlah dasarnya tetap satu dan tiga. |
| TS39-15 · Nomor halaman | Normal dan exception | TC39-33 | Pada rincian dua halaman, minta halaman 99 dan periksa pengalihan ke halaman 2. Uji nomor 0 dan teks secara terpisah. Keduanya ditolak. |
| TS39-16 · Label sebagai teks | Exception | TC39-34 | Gunakan nama kategori yang berisi markup. Periksa bahwa tabel dan grafik menampilkannya sebagai teks biasa. |

**Rencana verifikasi.** Gunakan Laravel Dusk untuk alur pengguna, feature test untuk akses dan validasi, unit test untuk rumus serta batas WIB, dan integration test untuk kelompok kategori serta konsistensi data. Periksa secara visual nama kategori panjang, tampilan responsif, dan keadaan tanpa data. Setelah pengujian dijalankan, catat perintah, SHA commit, jumlah pengujian lulus/gagal/dilewati, serta lampirkan tangkapan layar tabel, grafik, dan rincian.

## 8. Acuan

- [Jira IFD-40 · PBI-39 Rekapitulasi per kategori](https://tubes-ppl.atlassian.net/browse/IFD-40), ekspor tiket halaman 1–9.
- **Proposal PPL_V01_KELOMPOK E**, pembagian PBI 37–39 dalam modul Laporan & Ekspor dan penugasan Sprint 2.
- [PRD PBI-37 · Rekap Laporan Periodik](https://chatgpt.com/library?file_id=libfile_745550aa9c08819187c23c1022aa8ee2&account_id=personal) dan [PRD PBI-38 · Ekspor Dokumen PDF/Excel](https://chatgpt.com/library?file_id=libfile_d0741dee94108191a31cfd1a76b3ebba&account_id=personal).
