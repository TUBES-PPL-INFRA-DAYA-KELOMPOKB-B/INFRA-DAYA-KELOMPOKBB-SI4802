# DOKUMENTASI RESMI PENGUJIAN PERANGKAT LUNAK (SOFTWARE TESTING SPECIFICATION & MANUAL)
## PBI-07, PBI-08, dan PBI-09 — INFRA-DAYA Kota Bandung
**Mata Kuliah:** Proyek Pengembangan Perangkat Lunak (TUBES PPL)  
**Kelompok:** Kelompok B-B / SI-48-02  
**Framework:** Laravel 11.x (PHP 8.2+), Laravel Dusk, PHPUnit, Leaflet.js, MySQL 8.0  

---

## 📌 1. INFORMASI LINGKUNGAN PENGUJIAN & FIXTURES DATA

### 1.1 Lingkungan Pengujian Lokal
* **URL Aplikasi**: `http://127.0.0.1:8000`
* **Port Web Server**: `8000` (`php artisan serve --port=8000`)
* **Port ChromeDriver**: `9515` (`chromedriver-win.exe --port=9515`)
* **Basis Data Aplikasi & Dusk**: `infradaya_dev` (tersinkronisasi penuh dengan server lokal tanpa reset otomatis)

### 1.2 Tabel Fixtures Data Uji
| Alias | Nilai / Kondisi | Keterangan & Tujuan |
|---|---|---|
| **W1** | Email: `warga@bandung.go.id`<br>Password: `password` | Akun warga sah pemilik tiket laporan |
| **W2** | Email: `warga.b.*@test.com`<br>Password: `password` | Akun warga lain (pengujian proteksi IDOR) |
| **ADM1** | Email: `admin@dsdabm.bandung.go.id`<br>Password: `password` | Akun administrator dinas DSDABM (role non-warga) |
| **GUEST** | Sesi kosong / tanpa login | Pengguna anonim |
| **KEC1** | Kecamatan Coblong (Kode: `32.73.06`) | Wilayah administratif valid Kota Bandung |
| **KEL1** | Kelurahan Dago (Kode: `32.73.06.1001`) | Kelurahan terikat KEC1 |
| **KEL_BRAGA**| Kelurahan Braga (Kecamatan Sumur Bandung) | Kelurahan untuk uji animasi pan peta |
| **LOC_DAGO** | Lat: `-6.88540000`, Lng: `107.61360000` | Koordinat presisi Simpang Dago |
| **LOC_LUAR** | Lat: `-6.20000000`, Lng: `106.81666600` (Jakarta) | Koordinat di luar batas administratif Kota Bandung |
| **IMG_VALID**| Berkas gambar `.jpg`/`.png` ukuran $\le$ 5 MB | Bukti foto kondisi fisik kerusakan valid |
| **IMG_BIG**  | Berkas gambar ukuran > 5 MB (6.5 MB / 7 MB) | Berkas melampaui ambang batas ukuran upload |
| **IMG_INVALID**| Berkas bukan format gambar (`.pdf`, `.txt`) | Format berkas tidak diizinkan |

---

## 📋 2. SPESIFIKASI MATRIKS KASUS UJI (TEST CASES)

### 🌟 PBI-07: Form Isian Pelaporan & Unggah Foto Bukti (10 Test Cases)
Formulir pelaporan kerusakan infrastruktur oleh warga dengan validasi berkas foto, dropdown berjenjang dinamis, proteksi otentikasi/otorisasi, dan rollback transaksi basis data.

| ID | Jenis | Prasyarat | Langkah Pengujian | Input Data | Expected Output | Status |
|:---:|:---:|---|---|---|---|:---:|
| **TC07-01** | Normal | W1 login; Master data aktif | Buka form `/warga/lapor`, isi semua field valid, lampirkan `IMG_VALID`, submit | Judul: *"Jalan Berlubang Dekat Simpang Dago"*, KAT1, KEC1, KEL1, Deskripsi valid, `IMG_VALID` | Data tersimpan ke `laporan_kerusakan`; status `menunggu_verifikasi`; nomor tiket terbit; file foto tersimpan di storage | **PASS** |
| **TC07-02** | Exception | W1 login | Kosongkan field Judul dan Deskripsi, pilih kategori & wilayah, submit | Judul: `""`, Deskripsi: `""`, Kategori: KAT1, `IMG_VALID` | Validasi gagal; pesan error *"Judul laporan kerusakan wajib diisi"* & *"Deskripsi kondisi kerusakan wajib diisi"* muncul; data tidak bertambah | **PASS** |
| **TC07-03** | Exception | W1 login | Isi form lengkap tetapi tidak memilih berkas foto, submit | Field form valid, Foto: `NULL` | Validasi gagal; pesan *"Foto bukti kondisi kerusakan wajib diunggah"* muncul; record batal tersimpan | **PASS** |
| **TC07-04** | Exception | W1 login | Unggah berkas bukan format foto yang diizinkan | Form valid, Foto: `IMG_INVALID` (`.pdf`) | Validasi gagal; pesan *"Format foto harus berupa JPG, JPEG, atau PNG"* ditampilkan | **PASS** |
| **TC07-05** | Exception | W1 login | Unggah berkas gambar dengan ukuran melampaui batas | Form valid, Foto: `IMG_BIG` (6.5 MB) | Validasi ditolak; pesan *"Ukuran foto maksimal 5MB"* ditampilkan | **PASS** |
| **TC07-06** | Normal | W1 login | Pilih dropdown Kecamatan KEC1 pada form pelaporan | Dropdown: KEC1 (Coblong) | Dropdown Kelurahan aktif dan hanya menampilkan daftar kelurahan milik KEC1 (termasuk Dago) via AJAX | **PASS** |
| **TC07-07** | Exception | W1 login | Mengirim payload request POST langsung dengan ID kelurahan yang tidak terikat pada kecamatan terpilih | Payload: `kelurahan_id = 99999` (ID tidak valid) | Validasi server menolak integritas data wilayah; transaksi dibatalkan | **PASS** |
| **TC07-08** | Exception | GUEST (tanpa login) | Mengakses URL formulir pelaporan `/warga/lapor` atau mengirim request POST langsung | Request tanpa session token | Dialihkan ke halaman login (302 redirect) atau ditolak 401 Unauthorized; tidak ada mutasi data | **PASS** |
| **TC07-09** | Exception | ADM1 login (role: admin) | Akun dinas mencoba mengirimkan form aduan warga | Sesi ADM1; payload laporan | Akses ditolak (403 Forbidden); hanya role warga yang diizinkan membuat laporan | **PASS** |
| **TC07-10** | Exception | W1 login; Simulasi disk fail / database disconnect | Submit form lengkap dengan kegagalan pada saat penulisan database | Form valid, `IMG_VALID` | Database transaction rollback; berkas foto yang sempat tersimpan dibersihkan otomatis dari storage; pesan kegagalan sistem ditampilkan | **PASS** |

---

### 🗺️ PBI-08: Geotagging & Pinpoint Peta Leaflet (7 Test Cases)
Penentuan koordinat presisi titik kerusakan infrastruktur menggunakan Leaflet.js, OpenStreetMap, animasi pergeseran peta (*pan animation*) per kelurahan, integrasi GPS perangkat, dan validasi batas administratif Kota Bandung.

| ID | Jenis | Prasyarat | Langkah Pengujian | Input Data | Expected Output | Status |
|:---:|:---:|---|---|---|---|:---:|
| **TC08-01** | Normal | W1 membuka form lapor | Pilih KEL_DAGO, geser penanda merah ke ruas jalan tertentu | Aksi drag marker ke koordinat `LOC_DAGO` | Input field latitude dan longitude terisi otomatis `-6.88540000` & `107.61360000` | **PASS** |
| **TC08-02** | Normal | W1 membuka form lapor | Ubah pilihan dropdown ke kelurahan lain | Ubah dari Kelurahan Dago ke Kelurahan Braga | Kanvas peta otomatis bergeser (*pan animation*) memusat ke wilayah Braga (`-6.91746400, 107.60981000`) | **PASS** |
| **TC08-03** | Normal | W1 berada di perangkat dengan GPS aktif | Klik tombol *"Gunakan GPS Saya"*, izinkan akses browser | Event geolokasi browser allow | Marker berpindah ke lokasi fisik perangkat pengguna dan koordinat terisi | **PASS** |
| **TC08-04** | Exception | W1 mengisi form | Isi semua field teks dan foto, namun kosongkan / jangan geser penanda peta, lalu submit | `latitude = NULL`, `longitude = NULL` | Sistem menolak submit; muncul pesan galat *"Titik koordinat pada peta wajib ditentukan"* | **PASS** |
| **TC08-05** | Exception | W1 membuka form lapor | Klik *"Gunakan GPS Saya"*, lalu tolak (*block*) izin browser | Event geolokasi browser denied | Muncul notifikasi *"Izin lokasi tidak diberikan"*; peta tetap aktif untuk digeser manual | **PASS** |
| **TC08-06** | Exception | W1 memanipulasi request | Kirim payload POST langsung dengan titik koordinat di luar wilayah | `latitude` & `longitude` = `LOC_LUAR` (Jakarta) | Sistem menolak penyimpanan karena koordinat berada di luar batas wilayah Kota Bandung | **PASS** |
| **TC08-07** | Normal | Form terisi valid & koordinat terisi | Tekan tombol Kirim Laporan | Data valid dengan koordinat `LOC_DAGO` | Nilai koordinat tersimpan presisi di tabel `laporan_kerusakan` pada kolom `latitude` dan `longitude` | **PASS** |

---

### 🔄 PBI-09: Ubah & Batalkan Laporan Kerusakan (10 Test Cases)
Manajemen status tiket oleh warga pelapor: perubahan data laporan berstatus pending, penggantian foto bukti disertai pembersihan berkas lama, pembatalan melalui modal konfirmasi, penguncian tombol saat diproses, dan proteksi IDOR.

| ID | Jenis | Prasyarat | Langkah Pengujian | Input Data | Expected Output | Status |
|:---:|:---:|---|---|---|---|:---:|
| **TC09-01** | Normal | W1 login; LAP_PENDING tersedia | Buka rincian LAP_PENDING, klik *"Ubah Laporan"*, perbarui deskripsi teks, klik simpan | Deskripsi: *"Lubang semakin melebar setelah hujan semalam"* | Data di tabel `laporan_kerusakan` terbarui; `updated_at` bertambah; pesan berhasil ditampilkan | **PASS** |
| **TC09-02** | Normal | W1 login; LAP_PENDING tersedia | Buka form edit, geser penanda Leaflet.js ke posisi koordinat baru, klik simpan | Koordinat baru: `lat: -6.9012, lng: 107.6189` | Nilai koordinat baru tersimpan akurat di basis data | **PASS** |
| **TC09-03** | Normal | W1 login; LAP_PENDING tersedia | Buka form edit, unggah `IMG_NEW` sebagai pengganti foto lama, klik simpan | Berkas: `IMG_NEW` | Foto baru tersimpan di storage; path di DB terbarui; foto lama dibersihkan dari server | **PASS** |
| **TC09-04** | Normal | W1 login; LAP_PENDING tersedia | Klik tombol *"Batalkan Laporan"*, konfirmasi pada dialog modal | Klik konfirmasi: *"Ya, Batalkan"* | Status laporan berubah menjadi **Dibatalkan**; laporan ditarik dari antrean verifikasi dinas | **PASS** |
| **TC09-05** | Normal | W1 login; LAP_PENDING tersedia | Klik tombol *"Batalkan Laporan"*, lalu klik tombol *"Batal / Tutup"* pada dialog modal | Klik: *"Batal"* | Dialog modal tertutup; status laporan tetap **Menunggu Verifikasi**; tidak ada mutasi data | **PASS** |
| **TC09-06** | Exception | W1 login; LAP_PROG tersedia | Buka rincian LAP_PROG (status: Diproses) | Halaman rincian tiket | Tombol *"Ubah Laporan"* dan *"Batalkan Laporan"* tidak ditampilkan / berstatus disabled | **PASS** |
| **TC09-07** | Exception | W1 login; LAP_DONE tersedia | Kirim request HTTP PUT atau DELETE langsung ke endpoint LAP_DONE | Request edit/batal via URL / API | Permintaan ditolak sistem (403 Forbidden / formulir terkunci read-only); data laporan tetap | **PASS** |
| **TC09-08** | Exception | W2 login (bukan pemilik laporan) | Akses URL `/warga/laporan/501/edit` (LAP_PENDING milik W1) | URL ID: 501 oleh W2 | Akses ditolak (403 Forbidden); halaman edit tidak ditampilkan | **PASS** |
| **TC09-09** | Exception | W1 login; LAP_PENDING tersedia | Unggah foto pengganti baru dengan ukuran `IMG_BIG` (7 MB) saat edit | Berkas: `IMG_BIG` | Validasi form menolak simpan; pesan *"Ukuran foto maksimal 5 MB"* muncul; data lama tidak berubah | **PASS** |
| **TC09-10** | Exception | W1 login; LAP_PENDING tersedia | Hapus isi deskripsi hingga kosong saat edit lalu submit | Deskripsi: `""` | Validasi gagal; pesan error wajib diisi muncul; field mempertahankan data sebelumnya | **PASS** |

---

## 💻 3. PANDUAN LENGKAP EKSEKUSI PENGUJIAN

Sebelum menjalankan perintah pengujian, pastikan service background berikut telah aktif di terminal lokal Anda:
1. **MySQL Daemon**: Port 3306 aktif (`C:\laragon\bin\mysql\mysql-8.0.30-winx64\bin\mysqld.exe`).
2. **Web Server Laravel**: Port 8000 (`php artisan serve --port=8000`).
3. **ChromeDriver**: Port 9515 (`vendor/laravel/dusk/bin/chromedriver-win.exe --port=9515`).

---

### 3.1 Menjalankan Pengujian Sekaligus (Batch Execution)

#### A. Seluruh Dusk Browser Test Sekaligus (PBI-07, 08, 09):
```powershell
php artisan dusk tests/Browser/PBI07_PengajuanLaporanDuskTest.php tests/Browser/PBI08_PinpointPetaDuskTest.php tests/Browser/PBI09_UbahBatalLaporanDuskTest.php
```
*(Tambahkan `--browse` jika ingin jendela Google Chrome terbuka dan bergerak visual di layar)*:
```powershell
php artisan dusk --browse tests/Browser/PBI07_PengajuanLaporanDuskTest.php tests/Browser/PBI08_PinpointPetaDuskTest.php tests/Browser/PBI09_UbahBatalLaporanDuskTest.php
```

> **💡 Fitur Slow-Motion Visual Browser**:  
> Saat flag `--browse` dipasang, Dusk secara otomatis mengaktifkan mode lambat/santai (`Tests\SlowBrowser`) dengan jeda default **700ms** per setiap interaksi (ketik, klik, select dropdown, upload file). Hal ini membuat jalannya otomatisasi nyaman diamati oleh mata tanpa terburu-buru.  
> Untuk mengatur kecepatan jeda sesuai keinginan:
> - **Lebih santai (1.2 detik / langkah)**: `$env:DUSK_SLOW_MS=1200; php artisan dusk --browse ...`
> - **Default santai (700 milidetik)**: `php artisan dusk --browse ...`
> - **Cepat / Headless (0 ms)**: `php artisan dusk ...` (tanpa `--browse`)


#### B. Seluruh Backend Feature Test Sekaligus:
```powershell
php artisan test tests/Feature/PBI07 tests/Feature/PBI08 tests/Feature/PBI09
```

---

### 3.2 Menjalankan Pengujian Per-Modul PBI

#### Modul PBI-07: Form Pelaporan & Upload Bukti Foto
```powershell
# E2E Browser Dusk:
php artisan dusk --browse tests/Browser/PBI07_PengajuanLaporanDuskTest.php

# Backend Feature Test:
php artisan test tests/Feature/PBI07
```

#### Modul PBI-08: Geotagging & Leaflet Pinpoint Peta
```powershell
# E2E Browser Dusk:
php artisan dusk --browse tests/Browser/PBI08_PinpointPetaDuskTest.php

# Backend Feature Test:
php artisan test tests/Feature/PBI08
```

#### Modul PBI-09: Ubah & Batalkan Laporan Kerusakan
```powershell
# E2E Browser Dusk:
php artisan dusk --browse tests/Browser/PBI09_UbahBatalLaporanDuskTest.php

# Backend Feature Test:
php artisan test tests/Feature/PBI09
```

---

### 3.3 Menjalankan Pengujian Satuan Per-Kasus Uji (Step-by-Step Cheat Sheet)

Gunakan perintah di bawah ini untuk menjalankan pengujian satu per satu secara terisolasi:

#### 🌟 PBI-07 (TC07-01 s/d TC07-10)
```powershell
# TC07-01: Kirim laporan valid & tiket terbit
php artisan dusk --browse --filter test_tc07_01
php artisan test tests/Feature/PBI07/TC07_01_PengajuanLaporanSuksesTest.php

# TC07-02: Validasi judul & deskripsi kosong dicegah
php artisan dusk --browse --filter test_tc07_02
php artisan test tests/Feature/PBI07/TC07_02_ValidasiJudulDeskripsiKosongTest.php

# TC07-03: Validasi foto bukti wajib diunggah
php artisan dusk --browse --filter test_tc07_03
php artisan test tests/Feature/PBI07/TC07_03_ValidasiFotoWajibDiunggahTest.php

# TC07-04: Format bukan gambar (PDF) ditolak
php artisan dusk --browse --filter test_tc07_04
php artisan test tests/Feature/PBI07/TC07_04_FormatBerkasBukanGambarDitolakTest.php

# TC07-05: Ukuran foto melebihi 5 MB ditolak
php artisan dusk --browse --filter test_tc07_05
php artisan test tests/Feature/PBI07/TC07_05_UkuranFotoMelebihi5MbDitolakTest.php

# TC07-06: Dropdown dinamis kelurahan per kecamatan
php artisan dusk --browse --filter test_tc07_06
php artisan test tests/Feature/PBI07/TC07_06_DropdownDinamisWilayahKecamatanKelurahanTest.php

# TC07-07: ID kelurahan tidak valid ditolak
php artisan dusk --browse --filter test_tc07_07
php artisan test tests/Feature/PBI07/TC07_07_IntegritasWilayahKelurahanBedaKecamatanDitolakTest.php

# TC07-08: Tamu tanpa login dialihkan ke halaman login
php artisan dusk --browse --filter test_tc07_08
php artisan test tests/Feature/PBI07/TC07_08_AksesFormTanpaLoginDialihkanKeLoginTest.php

# TC07-09: Akun non-warga (admin) dilarang akses form 403
php artisan dusk --browse --filter test_tc07_09
php artisan test tests/Feature/PBI07/TC07_09_NonWargaDilarangAksesForm403Test.php

# TC07-10: Simulasi DB fail -> Rollback transaksi & cleanup foto storage
php artisan dusk --browse --filter test_tc07_10
php artisan test tests/Feature/PBI07/TC07_10_SimulasiKegagalanDatabaseRollbackDanCleanupFotoTest.php
```

#### 🗺️ PBI-08 (TC08-01 s/d TC08-07)
```powershell
# TC08-01: Drag marker ke LOC_DAGO terisi otomatis pada form
php artisan dusk --browse --filter test_tc08_01
php artisan test tests/Feature/PBI08/TC08_01_DragMarkerKeKoordinatDagoTest.php

# TC08-02: Ubah dropdown kelurahan ke Braga -> kanvas peta pan memusat
php artisan dusk --browse --filter test_tc08_02
php artisan test tests/Feature/PBI08/TC08_02_DropdownKelurahanBragaPanPetaTest.php

# TC08-03: Klik GPS Saya (izin allow) -> marker berpindah ke fisik perangkat
php artisan dusk --browse --filter test_tc08_03
php artisan test tests/Feature/PBI08/TC08_03_GeolokasiGpsDeviceKoordinatTerisiTest.php

# TC08-04: Submit tanpa koordinat (NULL) ditolak validasi
php artisan dusk --browse --filter test_tc08_04
php artisan test tests/Feature/PBI08/TC08_04_SubmitTanpaKoordinatDitolakValidasiTest.php

# TC08-05: Klik GPS Saya (izin denied) -> notifikasi muncul & peta aktif
php artisan dusk --browse --filter test_tc08_05
php artisan test tests/Feature/PBI08/TC08_05_IzinLokasiDitolakPetaTetapAktifTest.php

# TC08-06: Koordinat di luar Kota Bandung (LOC_LUAR) ditolak
php artisan dusk --browse --filter test_tc08_06
php artisan test tests/Feature/PBI08/TC08_06_KoordinatLuarWilayahBandungDitolakTest.php

# TC08-07: Nilai koordinat LOC_DAGO tersimpan presisi di database
php artisan dusk --browse --filter test_tc08_07
php artisan test tests/Feature/PBI08/TC08_07_KoordinatLocDagoTersimpanPresisiDatabaseTest.php
```

#### 🔄 PBI-09 (TC09-01 s/d TC09-10)
```powershell
# TC09-01: Warga perbarui deskripsi laporan pending
php artisan dusk --browse --filter test_tc09_01
php artisan test tests/Feature/PBI09/TC09_01_PerbaruiDeskripsiLaporanPendingTest.php

# TC09-02: Ubah koordinat presisi baru (-6.9012, 107.6189)
php artisan dusk --browse --filter test_tc09_02
php artisan test tests/Feature/PBI09/TC09_02_UbahKoordinatLeafletPresisiTest.php

# TC09-03: Ganti foto pengganti & bersihkan foto lama dari storage
php artisan dusk --browse --filter test_tc09_03
php artisan test tests/Feature/PBI09/TC09_03_GantiFotoPenggantiBersihkanFotoLamaTest.php

# TC09-04: Batalkan laporan pada modal konfirmasi -> status 'dibatalkan'
php artisan dusk --browse --filter test_tc09_04
php artisan test tests/Feature/PBI09/TC09_04_BatalkanLaporanStatusBerubahDibatalkanTest.php

# TC09-05: Klik Batal/Tutup modal pembatalan -> status tetap pending
php artisan dusk --browse --filter test_tc09_05
php artisan test tests/Feature/PBI09/TC09_05_TutupModalBatalStatusTetapPendingTest.php

# TC09-06: Laporan status diproses mengunci tombol Ubah & Batal (disabled)
php artisan dusk --browse --filter test_tc09_06
php artisan test tests/Feature/PBI09/TC09_06_LaporanDiprosesTombolAksiTerkunciDisabledTest.php

# TC09-07: Request edit/batal ke laporan selain pending ditolak (403)
php artisan dusk --browse --filter test_tc09_07
php artisan test tests/Feature/PBI09/TC09_07_RequestPutDeleteLaporanSelesaiDitolakTest.php

# TC09-08: Proteksi IDOR W2 dilarang mengakses form edit W1 (403)
php artisan dusk --browse --filter test_tc09_08
php artisan test tests/Feature/PBI09/TC09_08_ProteksiIdorWargaBukaLaporanWargaLain403Test.php

# TC09-09: Upload foto pengganti 7 MB ditolak validasi
php artisan dusk --browse --filter test_tc09_09
php artisan test tests/Feature/PBI09/TC09_09_FotoPenggantiMelebihi5MbDitolakTest.php

# TC09-10: Pengosongan deskripsi saat edit ditolak validasi
php artisan dusk --browse --filter test_tc09_10
php artisan test tests/Feature/PBI09/TC09_10_DeskripsiKosongSaatEditDitolakTest.php
```

---

## 🛡️ 4. PENJELASAN TEKNIS & KEAMANAN SISTEM

1. **Atomic Transaction & Resiliensi Penyimpanan (TC07-10 & TC09-03)**:
   * Setiap proses penyimpanan laporan dibungkus dalam `DB::transaction()`.
   * Jika basis data terputus (*database disconnect*) atau gagal menyimpan, `try-catch` segera mengeksekusi `Storage::delete($path)` untuk menghapus file foto yang sempat tersimpan di `storage/app/public/laporan/sebelum`.
   * Saat warga mengedit laporan dan mengganti foto, file foto lama segera dihapus secara aman sehingga tidak meninggalkan *orphaned files*.
2. **Proteksi IDOR / Insecure Direct Object References (TC09-08)**:
   * Policy otorisasi [`LaporanPolicy@view`](file:///c:/TUBES%20PPL/INFRA-DAYA-KELOMPOKBB-SI4802/app/Policies/LaporanPolicy.php) dan Controller secara ketat mengecek identitas pemilik tiket:
     ```php
     (int) $laporan->warga_id === (int) $user->id
     ```
   * Pengguna lain yang memanipulasi ID pada URL langsung dicegat dan mendapatkan status HTTP **403 Forbidden**.
3. **Validasi Geotagging Presisi Batas Kota Bandung (TC08-06 & TC08-07)**:
   * Koordinat disimpan dalam tipe data `decimal(10,8)` (latitude) dan `decimal(11,8)` (longitude) untuk memastikan akurasi hingga level sentimeter.
   * Aturan validasi `between:-7.05000000,-6.80000000` dan `between:107.50000000,107.80000000` secara ketat membatasi agar koordinat di luar wilayah administratif Kota Bandung tidak dapat disubmit ke sistem.
4. **Sanitasi XSS & Form Hardening (NFR-02)**:
   * Pada [`LaporanKerusakanRequest.php`](file:///c:/TUBES%20PPL/INFRA-DAYA-KELOMPOKBB-SI4802/app/Http/Requests/Warga/LaporanKerusakanRequest.php), metode `prepareForValidation()` secara otomatis mensterilkan tag HTML dan script berbahaya (`<script>`, `<style>`, dll) menggunakan pembersihan regex dan `strip_tags()` sebelum masuk ke validator maupun basis data.

---

## 📊 5. REKAPITULASI HASIL VERIFIKASI (VERIFICATION RESULT)

* **Laravel Dusk (E2E Browser)**: **27 Passed (47 assertions)**  
* **Laravel Feature Test (Backend)**: **28 Passed (113 assertions)**  
* **Tingkat Kelulusan (Pass Rate)**: **100% PASS (Hijau)**  
* **Integritas Database**: Data uji tersimpan nyata pada `infradaya_dev`, perubahannya dapat dicek secara langsung dan interaktif melalui browser pada:  
  👉 **`http://127.0.0.1:8000/warga/laporan-saya`** (Akun: `warga@bandung.go.id` / `password`).

