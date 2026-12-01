# PANDUAN PENGUJIAN LENGKAP KASUS UJI (TEST CASE)
## PBI-07, PBI-08, dan PBI-09 — INFRA-DAYA Kota Bandung

Dokumen ini memuat panduan eksekusi untuk seluruh **28 Test Case (TC)** pada **PBI-07 (10 TC)**, **PBI-08 (7 TC)**, dan **PBI-09 (11 TC)**. Setiap test case memiliki implementasi lengkap pada:
1. **Laravel Dusk (E2E Browser)**: Berinteraksi langsung dengan UI browser nyata, terhubung ke database `infradaya_dev`, dan perubahannya langsung terlihat di localhost.
2. **Laravel Feature Test (Backend)**: Pengujian unit & integrasi berbasis HTTP request, validasi skema database, authorization Gate/Policy, dan response JSON/Redirect.

---

## 📌 Lingkungan Pengujian & Akun Localhost

* **URL Aplikasi**: `http://127.0.0.1:8000`
* **Halaman Riwayat Warga**: `http://127.0.0.1:8000/warga/laporan-saya`
* **Halaman Form Lapor**: `http://127.0.0.1:8000/warga/lapor`
* **Akun Warga Pelapor**:
  * Email: `warga@bandung.go.id`
  * Password: `password`
* **Database Dusk**: `infradaya_dev` (tersinkronisasi penuh dengan server localhost tanpa reset otomatis)

---

## 🚀 Ringkasan Perintah Cepat

### Menjalankan Seluruh 28 Dusk Browser Tests Sekaligus:
```powershell
php artisan dusk tests/Browser/PBI07_PengajuanLaporanDuskTest.php tests/Browser/PBI08_PinpointPetaDuskTest.php tests/Browser/PBI09_UbahBatalLaporanDuskTest.php
```
*(Ingin melihat jendela browser Google Chrome terbuka di layar? Cukup tambahkan parameter `--browse`)*:
```powershell
php artisan dusk --browse tests/Browser/PBI07_PengajuanLaporanDuskTest.php
```

### ⏳ Pengaturan Kecepatan Visual Browser (Slow-Motion):
Saat opsi `--browse` dijalankan, Dusk secara otomatis mengaktifkan kelas `Tests\SlowBrowser` dengan jeda waktu interaksi **1500 milidetik (1.5 detik)** per setiap langkah (ketik teks, klik tombol, pilih dropdown, unggah berkas, dan navigasi URL). Hal ini membuat aksi robot di layar tampak sangat santai, alami, dan jelas disimak saat demonstrasi/presentasi.

Anda dapat mengatur jeda waktu ini sesuka hati langsung di berkas `.env` atau via terminal PowerShell:
- **Di berkas `.env`**:
  ```ini
  DUSK_SLOW_MS=1500   # default: 1.5 detik per aksi
  # Ubah ke 2000 untuk 2 detik, atau 3000 untuk 3 detik (super santai)
  ```
- **Via Terminal PowerShell**:
  ```powershell
  $env:DUSK_SLOW_MS=2000; php artisan dusk --browse tests/Browser/PBI07_PengajuanLaporanDuskTest.php --filter test_tc07_01
  ```



### Menjalankan Seluruh 28 Feature Backend Tests Sekaligus:
```powershell
php artisan test tests/Feature/PBI07 tests/Feature/PBI08 tests/Feature/PBI09
```

---

## 📋 DAFTAR LENGKAP PENGUJIAN PER-TC (STEP-BY-STEP)

Setiap Test Case dapat dijalankan satu per satu menggunakan filter nama fungsinya:

### 🌟 PBI-07: Pengajuan Laporan & Validasi Foto (10 Test Cases)
File Dusk: `tests/Browser/PBI07_PengajuanLaporanDuskTest.php`  
Folder Feature: `tests/Feature/PBI07/`

| Kode TC | Judul Kasus Uji | Perintah Dusk Satuan (`--browse`) | Perintah Feature Test | Hasil / Dampak di Localhost |
|---|---|---|---|---|
| **TC07-01** | Pengajuan laporan valid & tiket terbit | `php artisan dusk --filter test_tc07_01` | `php artisan test tests/Feature/PBI07/TC07_01_PengajuanLaporanSuksesTest.php` | Tiket `INFRA-` baru berstatus **"Menunggu Verifikasi"** terbit di riwayat warga. |
| **TC07-02** | Validasi mandatory judul & deskripsi kosong | `php artisan dusk --filter test_tc07_02` | `php artisan test tests/Feature/PBI07/TC07_02_ValidasiJudulDeskripsiKosongTest.php` | Form tertahan di browser; alert kesalahan judul/deskripsi wajib diisi muncul. |
| **TC07-03** | Validasi foto bukti wajib diunggah | `php artisan dusk --filter test_tc07_03` | `php artisan test tests/Feature/PBI07/TC07_03_ValidasiFotoWajibDiunggahTest.php` | Form tertahan; pesan *"Foto bukti kondisi awal kerusakan wajib diunggah"* muncul. |
| **TC07-04** | Validasi berkas bukan gambar (PDF) ditolak | `php artisan dusk --filter test_tc07_04` | `php artisan test tests/Feature/PBI07/TC07_04_FormatBerkasBukanGambarDitolakTest.php` | Upload `invalid_file.pdf` ditolak dengan pesan berkas harus berformat gambar. |
| **TC07-05** | Validasi foto melebihi 5 MB ditolak | `php artisan dusk --filter test_tc07_05` | `php artisan test tests/Feature/PBI07/TC07_05_UkuranFotoMelebihi5MbDitolakTest.php` | Upload `oversized_photo.jpg` (5.5 MB) ditolak validasi ukuran maksimal 5 MB. |
| **TC07-06** | Dropdown dinamis kelurahan per kecamatan | `php artisan dusk --filter test_tc07_06` | `php artisan test tests/Feature/PBI07/TC07_06_DropdownDinamisWilayahKecamatanKelurahanTest.php` | Memilih Kecamatan Coblong otomatis memuat Kelurahan Dago, Sekeloa, dll via AJAX. |
| **TC07-07** | Integritas ID wilayah tidak valid ditolak | `php artisan dusk --filter test_tc07_07` | `php artisan test tests/Feature/PBI07/TC07_07_IntegritasWilayahKelurahanBedaKecamatanDitolakTest.php` | Request manipulasi `kelurahan_id=9999` dicegat dan ditolak validasi. |
| **TC07-08** | Akses form tanpa login dialihkan | `php artisan dusk --filter test_tc07_08` | `php artisan test tests/Feature/PBI07/TC07_08_AksesFormTanpaLoginDialihkanKeLoginTest.php` | Tamu/guest yang mengakses `/warga/lapor` langsung diarahkan ke halaman login. |
| **TC07-09** | Role non-warga (Admin) dilarang 403 | `php artisan dusk --filter test_tc07_09` | `php artisan test tests/Feature/PBI07/TC07_09_NonWargaDilarangAksesForm403Test.php` | Akun Admin ditolak mengakses form pelaporan warga dengan status HTTP 403. |
| **TC07-10** | Simulasi DB fail / rollback & cleanup foto | `php artisan dusk --filter test_tc07_10` | `php artisan test tests/Feature/PBI07/TC07_10_SimulasiKegagalanDatabaseRollbackDanCleanupFotoTest.php` | Transaksi DB di-rollback 100%, file foto otomatis dihapus dari storage, pesan error sistem muncul. |

---

### 🗺️ PBI-08: Geotagging & Pinpoint Peta Leaflet (7 Test Cases)
File Dusk: `tests/Browser/PBI08_PinpointPetaDuskTest.php`  
Folder Feature: `tests/Feature/PBI08/`

| Kode TC | Judul Kasus Uji | Perintah Dusk Satuan (`--browse`) | Perintah Feature Test | Hasil / Dampak di Localhost |
|---|---|---|---|---|
| **TC08-01** | Drag marker ke koordinat LOC_DAGO terisi otomatis | `php artisan dusk --filter test_tc08_01` | `php artisan test tests/Feature/PBI08/TC08_01_DragMarkerKeKoordinatDagoTest.php` | Marker digeser ke Simpang Dago $\rightarrow$ input desimal terisi `-6.88540000, 107.61360000`. |
| **TC08-02** | Ubah dropdown ke Kelurahan Braga: pan peta memusat | `php artisan dusk --filter test_tc08_02` | `php artisan test tests/Feature/PBI08/TC08_02_DropdownKelurahanBragaPanPetaTest.php` | Memilih Braga $\rightarrow$ peta otomatis bergeser (*pan animation*) memusat ke Braga (`-6.91746400, 107.60981000`). |
| **TC08-03** | Klik "Gunakan GPS Saya" (izin allow): marker berpindah | `php artisan dusk --filter test_tc08_03` | `php artisan test tests/Feature/PBI08/TC08_03_GeolokasiGpsDeviceKoordinatTerisiTest.php` | Izin geolokasi diizinkan $\rightarrow$ marker berpindah ke lokasi fisik GPS perangkat pengguna. |
| **TC08-04** | Submit tanpa koordinat (NULL) dicegah validasi | `php artisan dusk --filter test_tc08_04` | `php artisan test tests/Feature/PBI08/TC08_04_SubmitTanpaKoordinatDitolakValidasiTest.php` | Form tertahan di browser; pesan galat *"Titik koordinat pada peta wajib ditentukan"* muncul. |
| **TC08-05** | Klik "Gunakan GPS Saya" (izin denied): notifikasi muncul | `php artisan dusk --filter test_tc08_05` | `php artisan test tests/Feature/PBI08/TC08_05_IzinLokasiDitolakPetaTetapAktifTest.php` | Izin ditolak $\rightarrow$ alert *"Izin lokasi tidak diberikan"* muncul; peta tetap aktif untuk digeser manual. |
| **TC08-06** | Payload koordinat luar wilayah (LOC_LUAR) ditolak | `php artisan dusk --filter test_tc08_06` | `php artisan test tests/Feature/PBI08/TC08_06_KoordinatLuarWilayahBandungDitolakTest.php` | Titik koordinat wilayah Jakarta/luar Kota Bandung ditolak validasi batas wilayah. |
| **TC08-07** | Nilai koordinat LOC_DAGO tersimpan presisi database | `php artisan dusk --filter test_tc08_07` | `php artisan test tests/Feature/PBI08/TC08_07_KoordinatLocDagoTersimpanPresisiDatabaseTest.php` | Data laporan tersimpan presisi di tabel `laporan_kerusakan` dengan koordinat `-6.88540000, 107.61360000`. |

---

### 🔄 PBI-09: Ubah & Batalkan Laporan Kerusakan (10 Test Cases)
File Dusk: `tests/Browser/PBI09_UbahBatalLaporanDuskTest.php`  
Folder Feature: `tests/Feature/PBI09/`

| Kode TC | Judul Kasus Uji | Perintah Dusk Satuan (`--browse`) | Perintah Feature Test | Hasil / Dampak di Localhost |
|---|---|---|---|---|
| **TC09-01** | Warga memperbarui deskripsi laporan pending | `php artisan dusk --filter test_tc09_01` | `php artisan test tests/Feature/PBI09/TC09_01_PerbaruiDeskripsiLaporanPendingTest.php` | Deskripsi teks laporan terbarui di tabel `laporan_kerusakan`; timestamp `updated_at` bertambah. |
| **TC09-02** | Ubah koordinat presisi pada form edit (-6.9012, 107.6189) | `php artisan dusk --filter test_tc09_02` | `php artisan test tests/Feature/PBI09/TC09_02_UbahKoordinatLeafletPresisiTest.php` | Titik koordinat baru di peta Leaflet berhasil diperbarui dan tersimpan akurat ke database. |
| **TC09-03** | Unggah foto pengganti baru & bersihkan foto lama | `php artisan dusk --filter test_tc09_03` | `php artisan test tests/Feature/PBI09/TC09_03_GantiFotoPenggantiBersihkanFotoLamaTest.php` | Foto baru tersimpan di storage; path DB terbarui; berkas foto lama otomatis dibersihkan dari server. |
| **TC09-04** | Batalkan laporan via modal konfirmasi | `php artisan dusk --filter test_tc09_04` | `php artisan test tests/Feature/PBI09/TC09_04_BatalkanLaporanStatusBerubahDibatalkanTest.php` | Status laporan berubah menjadi **"Dibatalkan"**; tiket ditarik dari antrean verifikasi dinas. |
| **TC09-05** | Klik "Batal / Tutup" pada dialog modal pembatalan | `php artisan dusk --filter test_tc09_05` | `php artisan test tests/Feature/PBI09/TC09_05_TutupModalBatalStatusTetapPendingTest.php` | Dialog modal tertutup; status laporan tetap **Menunggu Verifikasi**; tidak ada mutasi data. |
| **TC09-06** | Laporan status diproses: tombol aksi dikunci / disabled | `php artisan dusk --filter test_tc09_06` | `php artisan test tests/Feature/PBI09/TC09_06_LaporanDiprosesTombolAksiTerkunciDisabledTest.php` | Tombol Ubah & Batalkan disabled saat laporan sudah dalam penanganan dinas. |
| **TC09-07** | Request edit / batal langsung ke laporan selesai ditolak | `php artisan dusk --filter test_tc09_07` | `php artisan test tests/Feature/PBI09/TC09_07_RequestPutDeleteLaporanSelesaiDitolakTest.php` | Request PUT/DELETE ditolak sistem (403 Forbidden / formulir terkunci read-only); data tetap. |
| **TC09-08** | Proteksi IDOR: W2 dilarang mengakses form edit W1 (403) | `php artisan dusk --filter test_tc09_08` | `php artisan test tests/Feature/PBI09/TC09_08_ProteksiIdorWargaBukaLaporanWargaLain403Test.php` | Warga B yang mengakses URL laporan milik Warga A langsung diblokir status 403 Forbidden. |
| **TC09-09** | Ganti foto bukti melebihi 5 MB (7 MB) ditolak | `php artisan dusk --filter test_tc09_09` | `php artisan test tests/Feature/PBI09/TC09_09_FotoPenggantiMelebihi5MbDitolakTest.php` | Unggahan foto pengganti 7 MB ditolak validasi; berkas foto lama tidak berubah. |
| **TC09-10** | Hapus isi deskripsi hingga kosong saat edit ditolak | `php artisan dusk --filter test_tc09_10` | `php artisan test tests/Feature/PBI09/TC09_10_DeskripsiKosongSaatEditDitolakTest.php` | Submit deskripsi kosong ditolak validasi mandatori; input mempertahankan data sebelumnya. |

---

## 📊 Hasil Pengujian Terverifikasi (100% PASS)

* **Laravel Dusk E2E Tests**: **28 Passed** (48 assertions) dalam ~49 detik.
* **Laravel Feature Tests**: **28 Passed** (98 assertions) dalam ~2.6 detik.
* Seluruh test case terisolasi dengan rapi dan tidak merusak database utama aplikasi.
