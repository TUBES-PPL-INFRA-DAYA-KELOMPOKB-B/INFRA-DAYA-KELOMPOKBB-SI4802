# PANDUAN LENGKAP KASUS UJI & OTOMATISASI PENGUJIAN
## Modul Pengajuan, Geotagging, Ubah & Batal Laporan (PBI-07, PBI-08, PBI-09)

* **Produk:** INFRA-DAYA (Sistem Pelaporan Kerusakan Infrastruktur Kota Bandung)
* **PIC:** Maurellio Christopher Yonathan (102022430009)
* **Tiket Jira:** IFD-11 (PBI-7), IFD-12 (PBI-8), IFD-13 (PBI-9)
* **Target Sprint:** Sprint 1 — Minggu 10
* **Status Implementasi:** 100% DONE (28/28 Feature Tests PASS, 9/9 Dusk E2E Tests PASS)

---

## 🎯 Pengujian Step-by-Step dengan Laravel Dusk (Data Langsung Tersimpan & Muncul di Localhost)

Sekarang file pengujian khusus **[`tests/Browser/LaporanStepByStepTest.php`](file:///c:/TUBES%20PPL/INFRA-DAYA-KELOMPOKBB-SI4802/tests/Browser/LaporanStepByStepTest.php)** telah siap. Pengujian ini menggunakan database localhost **`infradaya_dev`** dan **TANPA rollback**, sehingga setiap langkah yang dijalankan akan langsung tersimpan dan dapat Anda lihat secara nyata di browser `http://127.0.0.1:8000/warga/laporan-saya`!

> [!TIP]
> Tambahkan opsi `--browse` jika Anda ingin melihat browser Google Chrome otomatis terbuka di layar dan mengisi form secara langsung di depan mata Anda!

---

### Step 1: Buat Laporan Baru via Dusk (Form Web, Peta, & Foto Bukti)
Jalankan perintah ini di terminal:
```powershell
php artisan dusk --filter test_step_1_warga_buat_laporan
```
*(Atau dengan Chrome visual terbuka di layar):*
```powershell
php artisan dusk --browse --filter test_step_1_warga_buat_laporan
```
* **Aksi yang dilakukan**:
  1. Login otomatis sebagai akun warga (`warga@bandung.go.id`).
  2. Membuka form `/warga/lapor`.
  3. Mengisi judul *"Laporan Kerusakan Aspal Dago (Uji Step 1 Dusk)"*, kategori, deskripsi, wilayah Coblong - Dago, patokan lokasi, dan melampirkan berkas foto.
  4. Menekan tombol submit dan memverifikasi nomor tiket `INFRA-`.
* **Cek Hasil di Browser Anda**:
  1. Buka browser dan kunjungi: **`http://127.0.0.1:8000/warga/laporan-saya`** (login dengan `warga@bandung.go.id` / `password`).
  2. Laporan baru berstatus **"Menunggu Verifikasi"** langsung tampil di urutan teratas!

---

### Step 2: Ubah Judul & Deskripsi Laporan Tersebut via Dusk
Jalankan perintah ini di terminal:
```powershell
php artisan dusk --filter test_step_2_warga_ubah_laporan
```
*(Atau dengan Chrome visual terbuka di layar):*
```powershell
php artisan dusk --browse --filter test_step_2_warga_ubah_laporan
```
* **Aksi yang dilakukan**:
  1. Membuka form edit laporan yang baru saja dibuat di Step 1.
  2. Mengganti judul menjadi *"Laporan Kerusakan Aspal Dago [SUDAH DIUBAH - STEP 2 DUSK]"*.
  3. Memperbarui deskripsi kondisi kerusakan.
  4. Menekan tombol simpan perubahan.
* **Cek Hasil di Browser Anda**:
  1. Buka / refresh browser di: **`http://127.0.0.1:8000/warga/laporan-saya`**.
  2. Judul laporan telah berubah menjadi **"[SUDAH DIUBAH - STEP 2 DUSK]"**!

---

### Step 3: Batalkan Laporan via Modal Alasan Pembatalan via Dusk
Jalankan perintah ini di terminal:
```powershell
php artisan dusk --filter test_step_3_warga_batalkan_laporan
```
*(Atau dengan Chrome visual terbuka di layar):*
```powershell
php artisan dusk --browse --filter test_step_3_warga_batalkan_laporan
```
* **Aksi yang dilakukan**:
  1. Membuka halaman detail laporan.
  2. Menekan tombol *"Batalkan Laporan"*.
  3. Mengetik alasan pembatalan pada dialog modal: *"Dibatalkan melalui Uji Step 3 Dusk: Jalan sudah ditambal darurat secara mandiri oleh warga sekitar."*
  4. Mengonfirmasi pembatalan.
* **Cek Hasil di Browser Anda**:
  1. Buka / refresh browser di: **`http://127.0.0.1:8000/warga/laporan-saya`**.
  2. Badge status laporan berubah warna merah menjadi **"Dibatalkan"**!

---

### Ingin Menjalankan Ketiga Step Sekaligus dalam 1 Kali Eksekusi?
```powershell
php artisan dusk --filter LaporanStepByStepTest
```

---

## ⚡ Alternatif Pintas: Perintah Artisan CLI (Tanpa Buka Browser Otomasi)

Jika Anda ingin melihat data bertambah, berubah, dan dibatalkan secara nyata di akun **Warga Pelapor (`warga@bandung.go.id`)** saat membuka browser `http://127.0.0.1:8000/warga/laporan-saya`, gunakan rangkaian perintah khusus berikut:

### Langkah 1: Buat Laporan Baru di Localhost (PBI-07 & PBI-08)
```powershell
php artisan pbi:buat-laporan
```
* **Aksi**: Membuat 1 laporan berstatus `menunggu_verifikasi` dengan nomor tiket unik, foto bukti, dan koordinat Simpang Dago.
* **Cek di Web**: Buka `http://127.0.0.1:8000/warga/laporan-saya` $\rightarrow$ Laporan baru **LANGSUNG MUNCUL**!

### Langkah 2: Ubah Judul & Deskripsi Laporan Tersebut (PBI-09)
```powershell
php artisan pbi:ubah-laporan
```
* **Aksi**: Memperbarui judul dan deskripsi laporan menjadi `[Telah Diperbarui Pelapor]`.
* **Cek di Web**: Refresh halaman web `http://127.0.0.1:8000/warga/laporan-saya` $\rightarrow$ Judul dan teks **BERUBAH**!

### Langkah 3: Batalkan Laporan via Alasan Pembatalan (PBI-09)
```powershell
php artisan pbi:batal-laporan
```
* **Aksi**: Membatalkan laporan dengan alasan pembatalan dan mencatat log riwayat status.
* **Cek di Web**: Refresh halaman web $\rightarrow$ Badge status visual langsung berubah menjadi merah: **Dibatalkan**!

### Langkah 4: Cek Status Semua Laporan dari Terminal Kapan Saja
```powershell
php artisan pbi:status-laporan
```

---

## 0. Prasyarat & Kredensial Data Uji (Fixtures)

Sebelum menjalankan pengujian, pastikan service berikut aktif:
1. **MySQL Database**: `infradaya_dev` (untuk web lokal) & `infradaya_dusk` (untuk dusk).
2. **Web Server Lokal**:
   ```powershell
   php artisan serve
   ```
   Server aktif di `http://127.0.0.1:8000`.

### Tabel Fixtures Pengujian
| Alias | Nilai / Kondisi | Keterangan |
| :--- | :--- | :--- |
| **W1** | Email: `warga@bandung.go.id`<br>Password: `password` | Akun warga aktif sah pemilik laporan |
| **W2** | Email: `warga1@gmail.com`<br>Password: `password` | Akun warga lain (pengujian IDOR) |
| **ADM1** | Email: `admin@dsdabm.bandung.go.id`<br>Password: `password` | Akun administrator dinas DSDABM |
| **GUEST** | Tanpa sesi login | Pengguna anonim |
| **KEC1** | Kecamatan Coblong | Kecamatan valid Kota Bandung |
| **KEL1** | Kelurahan Dago (Kecamatan Coblong) | Kelurahan valid terikat KEC1 |
| **KEL_X** | Kelurahan Cipadung (Kecamatan Panyileukan) | Kelurahan dari kecamatan berbeda |
| **KAT1** | Jalan Raya / Trotoar | Kategori infrastruktur aktif |
| **LOC_DAGO** | Lat: `-6.88540000`, Lng: `107.61360000` | Titik koordinat Simpang Dago |
| **LOC_LUAR** | Lat: `-10.00000000`, Lng: `105.00000000` | Titik di luar batas Kota Bandung |
| **IMG_VALID** | Berkas gambar `.jpg` / `.png` ukuran $\le$ 5 MB | Foto bukti kerusakan valid |
| **IMG_BIG** | Berkas gambar ukuran > 5 MB (misal 6.5 MB) | Foto melebihi batas upload |
| **IMG_INVALID** | Dokumen berkas teks/PDF (`.pdf`, `.txt`) | Format tidak diizinkan |

---

## 1. PBI-07: Form Isian Pelaporan & Unggah Foto Bukti (IFD-11)

### 1.1 Tabel Kasus Pengujian (Test Cases)
| ID | Jenis | Prasyarat | Langkah Pengujian | Input Data | Expected Output |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **TC07-01** | Normal | W1 login | Buka `/warga/lapor`, isi lengkap, unggah IMG_VALID, submit | Judul, Kategori KAT1, Wilayah KEC1/KEL1, Deskripsi, IMG_VALID | Data tersimpan, status `menunggu_verifikasi`, tiket terbit `INFRA-...`, foto di storage |
| **TC07-02** | Exception | W1 login | Kosongkan judul dan deskripsi, submit form | Judul: `""`, Deskripsi: `""` | Validasi gagal, error wajib diisi muncul, data tidak bertambah |
| **TC07-03** | Exception | W1 login | Isi semua field form namun tidak memilih berkas foto | Foto: `NULL` | Validasi gagal, pesan error foto wajib diunggah |
| **TC07-04** | Exception | W1 login | Unggah berkas bukan format gambar | Foto: IMG_INVALID (`.pdf`) | Validasi gagal, format berkas harus berupa JPG, JPEG, atau PNG |
| **TC07-05** | Exception | W1 login | Unggah berkas gambar dengan ukuran melampaui batas | Foto: IMG_BIG (6.5 MB) | Validasi ditolak, ukuran berkas maksimal 5 MB |
| **TC07-06** | Normal | W1 login | Pilih dropdown Kecamatan KEC1 pada form | Dropdown: KEC1 (Coblong) | Dropdown kelurahan aktif dan hanya menampilkan kelurahan milik KEC1 |
| **TC07-07** | Exception | W1 login | Kirim payload POST kelurahan tidak terikat kecamatan terpilih | KEC1 + KEL_X | Validasi server menolak integritas wilayah |
| **TC07-08** | Exception | GUEST | Akses URL `/warga/lapor` atau kirim POST langsung | Request tanpa sesi | Dialihkan ke login (302) atau 401 Unauthorized |
| **TC07-09** | Exception | ADM1 login | Akun admin/petugas mencoba mengirim form warga | Sesi ADM1 | Ditolak 403 Forbidden (hanya role warga) |
| **TC07-10** | Exception | W1 login | Simulasi kegagalan penulisan database | Form valid, IMG_VALID | Rollback transaksi DB, berkas storage dibersihkan |

### 1.2 Command Pengujian Otomatis

#### A. Browser Test E2E (Dusk — Browser Muncul di Layar `--browse`):
```powershell
# TC07-01: Kirim laporan lengkap & verifikasi nomor tiket
php artisan dusk --browse --filter test_warga_can_submit_report

# TC07-02 & TC07-03: Validasi form mandatori kosong
php artisan dusk --browse --filter test_lapor_creation_requires_mandatory_fields

# TC07-06: Tampilan form & chained dropdown kecamatan-kelurahan
php artisan dusk --browse --filter test_warga_can_view_lapor_form_with_map

# Verifikasi riwayat laporan saya
php artisan dusk --browse --filter test_warga_can_view_own_reports
```

#### B. Feature Test Backend (PHPUnit):
```powershell
# Menjalankan seluruh test suite PBI-07 sekaligus (9 test cases):
php artisan test tests/Feature/LaporanWargaPbi7Test.php

# Atau per test case:
php artisan test --filter test_warga_dapat_mengirim_laporan_baru_dengan_foto_valid   # TC07-01
php artisan test --filter test_field_wajib_laporan_harus_diisi                       # TC07-02 & TC07-03
php artisan test --filter test_unggahan_foto_format_tidak_valid_ditolak              # TC07-04
php artisan test --filter test_unggahan_foto_melebihi_5mb_ditolak_validasi           # TC07-05
php artisan test --filter test_guest_diredirect_ke_login_saat_akses_form_pelaporan   # TC07-08
php artisan test --filter test_non_warga_dilarang_mengakses_form_pelaporan           # TC07-09
php artisan test --filter test_sanitasi_form_membersihkan_karakter_html_dan_script  # Sanitasi XSS
```

---

## 2. PBI-08: Geotagging & Pinpoint Peta Leaflet.js (IFD-12)

### 2.1 Tabel Kasus Pengujian (Test Cases)
| ID | Jenis | Prasyarat | Langkah Pengujian | Input Data | Expected Output |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **TC08-01** | Normal | W1 di form lapor | Geser penanda merah di peta Leaflet ke lokasi kerusakan | Drag marker ke koordinat LOC_DAGO | Field latitude & longitude terisi otomatis secara presisi |
| **TC08-02** | Normal | W1 di form lapor | Ganti pilihan dropdown kelurahan | Ubah kelurahan ke wilayah lain | Kanvas peta otomatis *pan animation* memusat ke wilayah terpilih |
| **TC08-03** | Normal | W1 di perangkat GPS | Klik tombol "Gunakan GPS Saya", izinkan akses | Event geolokasi allow | Marker berpindah ke lokasi fisik perangkat |
| **TC08-04** | Exception | W1 di form lapor | Kosongkan titik koordinat lalu submit form | Latitude & Longitude: `NULL` | Validasi menolak submit, koordinat peta wajib ditentukan |
| **TC08-05** | Exception | W1 di form lapor | Klik "Gunakan GPS Saya", lalu tolak (*block*) izin | Event geolokasi deny | Notifikasi izin ditolak muncul, peta tetap dapat digeser manual |
| **TC08-06** | Exception | W1 manipulasi data | Kirim payload POST koordinat di luar Kota Bandung | Koordinat LOC_LUAR | Server menolak, koordinat berada di luar batas wilayah Bandung |
| **TC08-07** | Normal | Form terisi valid | Tekan tombol Kirim Laporan | Koordinat LOC_DAGO | Koordinat tersimpan presisi di tabel `laporan_kerusakan` |

### 2.2 Command Pengujian Otomatis

#### A. Browser Test E2E (Dusk — Browser Muncul di Layar `--browse`):
```powershell
# TC08-01, TC08-02, TC08-07: Interaksi drag marker, auto-fill koordinat & pan kanvas
php artisan dusk --browse --filter test_warga_can_interact_with_leaflet_map_and_confirm_pinpoint
```

#### B. Feature Test Backend (PHPUnit):
```powershell
# Menjalankan seluruh test suite PBI-08 sekaligus (8 test cases):
php artisan test tests/Feature/PinpointPetaPbi8Test.php

# Atau per test case:
php artisan test --filter test_koordinat_valid_tersimpan_presisi_ke_database          # TC08-01 & TC08-07
php artisan test --filter test_latitude_wajib_diisi                                  # TC08-04 (Latitude)
php artisan test --filter test_longitude_wajib_diisi                                 # TC08-04 (Longitude)
php artisan test --filter test_latitude_di_luar_rentang_wilayah_bandung_ditolak      # TC08-06 (Latitude Luar)
php artisan test --filter test_longitude_di_luar_rentang_wilayah_bandung_ditolak     # TC08-06 (Longitude Luar)
php artisan test --filter test_koordinat_batas_wilayah_bandung_diterima              # Batas Koordinat Bandung
```

---

## 3. PBI-09: Fitur Ubah, Batal & Proteksi IDOR (IFD-13)

### 3.1 Tabel Kasus Pengujian (Test Cases)
| ID | Jenis | Prasyarat | Langkah Pengujian | Input Data | Expected Output |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **TC09-01** | Normal | W1 login; LAP_PENDING | Buka detail tiket, klik "Ubah Laporan", perbarui teks deskripsi/judul | Deskripsi baru | Data terbarui di database, pesan sukses muncul |
| **TC09-02** | Normal | W1 login; LAP_PENDING | Pada form edit, geser penanda ke koordinat baru, simpan | Koordinat baru | Nilai latitude & longitude baru tersimpan akurat |
| **TC09-03** | Normal | W1 login; LAP_PENDING | Pada form edit, unggah IMG_NEW sebagai pengganti foto lama | Berkas IMG_NEW | Foto baru tersimpan, path diperbarui, foto lama dibersihkan |
| **TC09-04** | Normal | W1 login; LAP_PENDING | Klik tombol "Batalkan Laporan", isi alasan, konfirmasi "Ya, Batalkan" | Alasan pembatalan valid | Status berubah `dibatalkan`, ditarik dari antrean verifikasi |
| **TC09-05** | Normal | W1 login; LAP_PENDING | Buka modal pembatalan, lalu klik "Batal / Tutup" | Tombol batal modal | Modal tertutup, status tetap `menunggu_verifikasi` |
| **TC09-06** | Exception | W1 login; LAP_PROG | Buka rincian laporan yang sudah berstatus `diproses` | Halaman detail tiket | Tombol Ubah dan Batal berstatus disabled (terkunci) |
| **TC09-07** | Exception | W1 login; LAP_DONE | Kirim request HTTP PUT atau DELETE langsung ke laporan selesai | Request edit/batal via URL | Permintaan ditolak server (403 Forbidden) |
| **TC09-08** | Exception | W2 login (bukan pemilik) | Warga lain mencoba mengakses URL edit atau delete laporan W1 | ID laporan milik W1 | Akses ditolak 403 Forbidden (Proteksi IDOR LaporanPolicy) |
| **TC09-09** | Exception | W1 login; LAP_PENDING | Unggah foto pengganti baru melebihi batas 5 MB saat edit | Foto IMG_BIG | Validasi menolak simpan, foto lama tetap dipertahankan |
| **TC09-10** | Exception | W1 login; LAP_PENDING | Kosongkan deskripsi hingga kosong saat edit lalu submit | Deskripsi: `""` | Validasi gagal, error muncul, data lama tidak berubah |

### 3.2 Command Pengujian Otomatis

#### A. Browser Test E2E (Dusk — Browser Muncul di Layar `--browse`):
```powershell
# TC09-01 & TC09-02: Warga mengedit judul & deskripsi laporan pending
php artisan dusk --browse --filter test_warga_can_edit_own_report_description_and_title

# TC09-04 & TC09-05: Warga membatalkan laporan via modal konfirmasi & alasan
php artisan dusk --browse --filter test_warga_can_cancel_own_report_with_reason_modal

# TC09-06 & TC09-07: Form edit & tombol aksi terkunci saat status 'diproses'
php artisan dusk --browse --filter test_warga_cannot_edit_or_cancel_when_status_is_already_processed

# TC09-08: Proteksi IDOR (Warga A dilarang edit laporan Warga B)
php artisan dusk --browse --filter test_warga_cannot_edit_another_warga_report
```

#### B. Feature Test Backend (PHPUnit):
```powershell
# Menjalankan seluruh test suite PBI-09 sekaligus (11 test cases):
php artisan test tests/Feature/UbahBatalLaporanPbi9Test.php

# Atau per test case:
php artisan test --filter test_warga_pemilik_dapat_mengubah_data_laporan_menunggu_verifikasi         # TC09-01 & TC09-02
php artisan test --filter test_warga_pemilik_dapat_mengganti_foto_bukti_dengan_berkas_valid        # TC09-03
php artisan test --filter test_warga_dapat_membatalkan_laporan_dan_status_berubah_menjadi_dibatalkan # TC09-04
php artisan test --filter test_laporan_dengan_status_bukan_menunggu_verifikasi_ditolak_untuk_diubah # TC09-06
php artisan test --filter test_laporan_dengan_status_bukan_menunggu_verifikasi_ditolak_untuk_dibatalkan # TC09-07
php artisan test --filter test_warga_lain_dilarang_mengubah_laporan_orang_lain_idor                # TC09-08 (Edit)
php artisan test --filter test_warga_lain_dilarang_membatalkan_laporan_orang_lain_idor             # TC09-08 (Batal)
php artisan test --filter test_upload_penggantian_foto_melebihi_5mb_ditolak                         # TC09-09
php artisan test --filter test_pembatalan_laporan_wajib_menyertakan_alasan_pembatalan               # TC09-10
php artisan test --filter test_halaman_edit_menampilkan_mode_readonly_terkunci_saat_status_diproses # Mode Read-Only
```

---

## 4. Perintah Cepat (All-in-One Commands)

### 1. Jalankan Seluruh Feature Tests Granular (Standar PBI01, PBI07, PBI08, PBI09):
```powershell
# Jalankan per folder modul PBI:
php artisan test tests/Feature/PBI07       # 10 Kasus Uji PBI-07
php artisan test tests/Feature/PBI08       # 7 Kasus Uji PBI-08
php artisan test tests/Feature/PBI09       # 11 Kasus Uji PBI-09

# Jalankan seluruh 28 Kasus Uji sekaligus:
php artisan test tests/Feature/PBI07 tests/Feature/PBI08 tests/Feature/PBI09

# Atau jalankan satuan per Test Case (TC):
php artisan test --filter TC07_01_PengajuanLaporanSuksesTest
php artisan test --filter TC08_01_InisialisasiPetaKoordinatDefaultKotaBandungTest
php artisan test --filter TC09_04_WargaBatalkanLaporanDenganAlasanModalTest
```
> **Hasil:** 28 passed (98 assertions) — 100% SUKSES tanpa error!

### 2. Jalankan Consolidated Legacy Feature Tests:
```powershell
php artisan test tests/Feature/LaporanWargaPbi7Test.php tests/Feature/PinpointPetaPbi8Test.php tests/Feature/UbahBatalLaporanPbi9Test.php
```
> **Hasil:** 28 passed (105 assertions) — 100% SUKSES

### 3. Jalankan Seluruh Dusk E2E Tests dengan Browser Muncul di Layar:
```powershell
php artisan dusk --browse tests/Browser/LaporanWargaTest.php
```
> **Hasil:** Browser Google Chrome akan terbuka secara visual dan menjalankan 9 skenario E2E otomatis dari awal hingga tuntas.
