# OVERVIEW PBI-01, PBI-02, DAN PBI-03 — INFRA-DAYA KOTA BANDUNG

Dokumen ini merangkum secara terperinci latar belakang, fungsionalitas, alur bisnis, infrastruktur kode, aturan validasi, penanganan error & eksepsi, serta spesifikasi pengujian otomatis (Dusk E2E) untuk modul **PBI-01 (Master Kecamatan)**, **PBI-02 (Master Kelurahan)**, dan **PBI-03 (Chained Dropdown Wilayah Form Lapor Warga)** pada sistem **INFRA-DAYA** (DSDABM Pemerintah Kota Bandung).

---

## 📌 1. Hubungan Relasional Tiga PBI

```mermaid
graph LR
    PBI01["PBI-01: Master Kecamatan<br/>(Admin DSDABM)"] -->|Induk Relasi 1:N| PBI02["PBI-02: Master Kelurahan<br/>(Admin DSDABM)"]
    PBI01 -->|API Endpoint| PBI03["PBI-03: Chained Dropdown Wilayah<br/>(Form Pengaduan Warga)"]
    PBI02 -->|Data Kelurahan| PBI03
    PBI03 -->|Tersimpan pada| Laporan["Laporan Kerusakan Infrastruktur<br/>(kelurahan_id)"]
```

* **PBI-01**: Mengelola 30 kecamatan di Kota Bandung dengan proteksi integritas relasional (tidak boleh dihapus jika masih menaungi kelurahan).
* **PBI-02**: Mengelola 151 kelurahan yang terikat pada kecamatan induknya, dengan filter wilayah dan proteksi integritas data (tidak boleh dihapus jika sudah tercatat dalam laporan kerusakan).
* **PBI-03**: Menghubungkan kedua data master tersebut ke formulir pengaduan warga via *Chained/Cascading Dropdown* interaktif dengan penegakan validasi sinkronisasi hierarkis di sisi server.

---

## 🏙️ 2. PBI-01: Pengelolaan Master Data Kecamatan

### 2.1 Deskripsi & Tujuan
Modul bagi **Admin DSDABM** untuk mengelola data referensi seluruh kecamatan di wilayah Kota Bandung. Kecamatan merupakan entitas induk paling atas dalam pengelompokan wilayah pelaporan dan pemetaan sebaran kerusakan infrastruktur sipil.

### 2.2 Aktor & Hak Akses
* **Aktor Utama**: Admin DSDABM (`role: admin`).
* **Proteksi Akses**: Pengguna dengan role `warga` ditolak dengan status HTTP **403 Forbidden**. Pengguna belum login (guest) dialihkan (**302 Redirect**) ke halaman login.

### 2.3 Fitur & Alur Bisnis
1. **Daftar Kecamatan**: Menampilkan tabel kecamatan terurut alfabetis secara default, dilengkapi paginasi (10 baris/halaman) dan *badge* jumlah kelurahan yang berada di bawahnya (`kelurahan_count`).
2. **Pencarian Real-Time**: Pencarian berdasarkan kata kunci nama kecamatan atau kode kecamatan. Menampilkan status data kosong jika tidak ada kecocokan tanpa error sistem.
3. **Tambah Kecamatan**: Form modal/input dengan validasi kode kecamatan unik (`max:10`) dan nama kecamatan wajib diisi (menolak string kosong atau spasi murni).
4. **Ubah Kecamatan**: Pembaruan nama/kode kecamatan. Tersedia tombol **Batal** pada modal yang membatalkan mutasi tanpa mengubah nilai di database.
5. **Hapus Kecamatan**:
   * **Ditolak**: Jika kecamatan masih memiliki kelurahan terikat, sistem menolak penghapusan dan melempar `RuntimeException` yang ditampilkan sebagai alert error.
   * **Disetujui**: Hanya kecamatan yang bebas relasi kelurahan yang dapat dihapus dari basis data.

---

## 🏘️ 3. PBI-02: Pengelolaan Master Data Kelurahan

### 3.1 Deskripsi & Tujuan
Modul bagi **Admin DSDABM** untuk mengelola data referensi kelurahan di Kota Bandung. Setiap kelurahan wajib memiliki relasi ke satu kecamatan induk (*foreign key* `kecamatan_id`).

### 3.2 Aktor & Hak Akses
* **Aktor Utama**: Admin DSDABM (`role: admin`).
* **Proteksi Akses**: Role `warga` ditolak dengan status **403 Forbidden**; pengguna belum login dialihkan (**302 Redirect**) ke halaman login.

### 3.3 Fitur & Alur Bisnis
1. **Daftar Kelurahan & Induk**: Menampilkan daftar kelurahan beserta nama kecamatan induknya (`Kelurahan::with('kecamatan')`).
2. **Filter Berdasarkan Kecamatan**: Dropdown filter untuk menyaring hanya kelurahan yang berada di kecamatan tertentu (contoh: hanya menampilkan kelurahan di Coblong).
3. **Pencarian Terpisah**: Pencarian berdasarkan nama kelurahan (contoh: "Dago") atau kode kelurahan (contoh: "3273081001").
4. **Tambah Kelurahan**:
   * Wajib memilih kecamatan induk dari dropdown (`kecamatan_id`).
   * Validasi keunikan kode kelurahan (`max:10`).
   * Validasi nama kelurahan wajib diisi dan bukan spasi kosong.
   * Proteksi *Foreign Key Integrity*: Menolak request manipulasi dengan ID kecamatan fiktif (misal `kecamatan_id = 999`).
5. **Ubah Kelurahan**: Mengubah data kelurahan melalui modal tanpa mengubah relasi kecamatan induknya.
6. **Hapus Kelurahan**:
   * **Ditolak**: Jika kelurahan telah digunakan dalam data `laporan_kerusakan`, penghapusan dibatalkan dengan peringatan integritas data.
   * **Disetujui**: Kelurahan yang bebas relasi laporan dapat dihapus secara permanen.

---

## 🔄 4. PBI-03: Chained Dropdown Wilayah Form Lapor Warga

### 4.1 Deskripsi & Tujuan
Komponen interaktif pada formulir pengaduan kerusakan (`/warga/lapor`) yang menghubungkan data Kecamatan dan Kelurahan secara berjenjang (*Cascading/Chained Dropdown*) guna mempermudah warga memilih lokasi administratif yang akurat sebelum menandai peta geospasial.

### 4.2 Aktor & Hak Akses
* **Aktor Utama**: Warga Masyarakat (`role: warga`).
* **Proteksi Akses**: Pengguna belum login dialihkan (**302 Redirect**) ke halaman login sebelum dapat mengakses form pelaporan.

### 4.3 Fitur & Alur Bisnis
1. **Kondisi Awal (Initial State)**:
   * Dropdown Kecamatan memuat 30 kecamatan di Kota Bandung.
   * Dropdown Kelurahan berada dalam kondisi **nonaktif (disabled)** dengan placeholder *"Pilih kecamatan terlebih dahulu"*.
2. **Aktivasi Dinamis (AJAX)**:
   * Saat warga memilih salah satu kecamatan (contoh: Coblong), antarmuka mengirim request asinkron ke `GET /api/wilayah/kecamatan/{id}/kelurahan`.
   * Dropdown Kelurahan otomatis aktif dan hanya memuat kelurahan yang berada di bawah kecamatan terpilih (contoh: Dago, Sekeloa, Sadang Serang, dll.).
3. **Reset Otomatis Saat Ganti Pilihan**:
   * Jika warga mengganti pilihan kecamatan (contoh: dari Coblong ke Lengkong), pilihan kelurahan sebelumnya otomatis di-reset kosong, dan dropdown kelurahan memuat daftar baru (contoh: Malabar, Burangrang, dll.).
4. **Simpan Laporan**:
   * Saat form disubmit dengan field valid, data disimpan ke tabel `laporan_kerusakan` dengan `kelurahan_id` yang sesuai, dan warga dialihkan dengan nomor tiket unik.
5. **Form Edit Laporan Eksisting**:
   * Saat membuka laporan yang sudah ada untuk diedit, sistem otomatis menyeleksi pasangan kecamatan dan kelurahan yang sebelumnya tersimpan.

---

## 🛠️ 5. Infrastruktur Kode & Pemetaan File

Berikut adalah struktur file implementasi untuk PBI-01 hingga PBI-03:

| Lapisan Arsitektur | PBI-01 (Kecamatan) | PBI-02 (Kelurahan) | PBI-03 (Dropdown Form Lapor) |
| :--- | :--- | :--- | :--- |
| **Model** | `App\Models\Kecamatan` | `App\Models\Kelurahan` | `App\Models\LaporanKerusakan` |
| **Database Migration** | `create_kecamatan_table.php` | `create_kelurahan_table.php` | `create_laporan_kerusakan_...table.php` |
| **Controller** | `Admin\KecamatanController` | `Admin\KelurahanController` | `Api\WilayahController`<br/>`Warga\LaporanController` |
| **FormRequest / Validation** | `KecamatanRequest` | `KelurahanRequest` | `LaporanKerusakanRequest` |
| **Service Layer** | `WilayahService` | `WilayahService` | `WilayahService`<br/>`LaporanService` |
| **Views / Blade** | `views/admin/wilayah/kecamatan/` | `views/admin/wilayah/kelurahan/` | `views/warga/laporan/create.blade.php`<br/>`views/warga/laporan/pilih-wilayah.blade.php` |
| **Rute Web (`routes/web.php`)** | `admin.kecamatan.*` | `admin.kelurahan.*` | `api.wilayah.kelurahan`<br/>`warga.laporan.create` / `store` |

---

## 🛡️ 6. Penanganan Error & Eksepsi (Exception Handling & Integrity)

Sistem menerapkan validasi berlapis baik di sisi frontend maupun backend untuk menjaga konsistensi basis data:

### 6.1 Proteksi Relasi & Penolakan Hapus (Foreign Key Protection)
* **Kecamatan ➔ Kelurahan (`WilayahService::deleteKecamatan`)**:
  ```php
  if ($kecamatan->kelurahan()->exists()) {
      throw new \RuntimeException('Kecamatan tidak dapat dihapus karena masih memiliki data kelurahan.');
  }
  ```
* **Kelurahan ➔ Laporan Kerusakan (`WilayahService::deleteKelurahan`)**:
  ```php
  if ($kelurahan->laporan()->exists()) {
      throw new \RuntimeException('Kelurahan tidak dapat dihapus karena masih digunakan dalam laporan kerusakan.');
  }
  ```

### 6.2 Validasi Cross-Field & Sinkronisasi Hierarki (PBI-03)
Mencegah eksploitasi manipulasi parameter (*Parameter Tampering*), misalnya memilih Kecamatan Coblong namun menyuntikkan ID Kelurahan Malabar:
```php
// app/Http/Requests/Warga/LaporanKerusakanRequest.php
$validator->after(function ($validator) {
    if ($this->kecamatan_id && $this->kelurahan_id) {
        $kelurahan = Kelurahan::find($this->kelurahan_id);
        if ($kelurahan && (int) $kelurahan->kecamatan_id !== (int) $this->kecamatan_id) {
            $validator->errors()->add('kelurahan_id', 'Kelurahan tidak sesuai dengan kecamatan yang dipilih.');
        }
    }
});
```

### 6.3 Transaksi Database Atomik & Rollback
Semua operasi tulis/mutasi data multi-tabel dibungkus di dalam `DB::transaction()` sehingga jika terjadi galat di tengah alur, seluruh perubahan dibatalkan (*rollback*) secara otomatis tanpa meninggalkan inkonsistensi data.

---

## 🧪 7. Matriks Spesifikasi Test Case Dusk E2E

Seluruh test case Dusk berikut telah diimplementasikan secara modular dengan dukungan **observasi visual kasat mata** (`$browser->maximize()`, `$browser->typeSlowly(..., 120)`, dan jeda `$browser->pause(...)`):

### 7.1 PBI-01: Master Kecamatan (`tests/Browser/PBI01/`)
| No. TC | Nama File | Skenario Pengujian |
| :---: | :--- | :--- |
| **TC01_01** | `TC01_01_BukaMenuKelolaKecamatanTest` | Menampilkan tabel kecamatan terurut lengkap dengan jumlah kelurahan. |
| **TC01_02** | `TC01_02_CariBerdasarkanNamaDanKodeTest` | Pencarian berdasarkan nama ("Coblong") dan kode ("327308") secara terpisah. |
| **TC01_03** | `TC01_03_CariKataKunciTanpaKecocokanTest` | Pencarian kata kunci fiktif menampilkan pesan data kosong tanpa error. |
| **TC01_04** | `TC01_04_TambahKecamatanValidTest` | Penambahan data kecamatan baru dengan kode dan nama valid. |
| **TC01_05** | `TC01_05_TambahKecamatanNamaKosongSpasiTest` | Penolakan form jika nama kosong atau hanya berisi spasi. |
| **TC01_06** | `TC01_06_TambahKecamatanKodeDuplikatTest` | Penolakan validasi unik saat kode kecamatan sudah terdaftar. |
| **TC01_07** | `TC01_07_UbahNamaKecamatanTest` | Pembaruan nama kecamatan via modal dan pembaruan tabel. |
| **TC01_08** | `TC01_08_BatalUbahKecamatanModalTest` | Menekan tombol Batal pada modal tidak mengubah data asli di database. |
| **TC01_09** | `TC01_09_HapusKecamatanTerikatKelurahanTest` | Penolakan hapus jika kecamatan masih memiliki data kelurahan. |
| **TC01_10** | `TC01_10_HapusKecamatanEmptyTest` | Berhasil menghapus kecamatan yang tidak memiliki relasi kelurahan. |
| **TC01_11** | `TC01_11_WargaAksesMutasiKecamatan403Test` | Akses langsung oleh role Warga ditolak 403 Forbidden. |
| **TC01_12** | `TC01_12_PenggunaBelumLoginMutasi302Test` | Akses oleh pengguna belum login dialihkan 302 ke halaman login. |
| **TC01_13** | `TC01_13_MutasiTargetIdTidakAda404Test` | Kirim mutasi (Update/Delete) terhadap KEC_X (ID tidak ada) menghasilkan 404 Not Found; record lain tetap utuh. |
| **TC01_14** | `TC01_14_SimulasiKegagalanTransaksiRollbackTest` | Rollback transaksi database saat terjadi kegagalan eksekusi. |

---

### 7.2 PBI-02: Master Kelurahan (`tests/Browser/PBI02/`)
| No. TC | Nama File | Skenario Pengujian |
| :---: | :--- | :--- |
| **TC02_01** | `TC02_01_BukaMenuKelolaKelurahanTest` | Menampilkan tabel kelurahan lengkap dengan nama kecamatan induknya. |
| **TC02_02** | `TC02_02_CariNamaDanKodeKelurahanTest` | Pencarian berdasarkan nama ("Dago") dan kode kelurahan. |
| **TC02_03** | `TC02_03_FilterBerdasarkanKecamatanTest` | Filter data kelurahan hanya untuk kecamatan tertentu (Coblong). |
| **TC02_04** | `TC02_04_CariTanpaKecocokanTest` | Pencarian kata kunci tanpa kecocokan menampilkan alert data tidak ditemukan. |
| **TC02_05** | `TC02_05_TambahKelurahanValidTest` | Penambahan kelurahan baru dengan kecamatan induk, kode, dan nama valid. |
| **TC02_06** | `TC02_06_TambahKelurahanTanpaKecamatanTest` | Penolakan simpan jika kecamatan induk tidak dipilih. |
| **TC02_07** | `TC02_07_TambahKelurahanKodeDuplikatTest` | Penolakan validasi unik jika kode kelurahan sudah terdaftar. |
| **TC02_08** | `TC02_08_TambahKelurahanNamaKosongSpasiTest` | Penolakan simpan jika nama kelurahan kosong atau hanya spasi. |
| **TC02_09** | `TC02_09_TambahKelurahanKecamatanFiktifTest` | Penolakan simpan jika ID kecamatan induk tidak terdaftar (fiktif). |
| **TC02_10** | `TC02_10_UbahNamaKelurahanTest` | Pembaruan nama kelurahan via modal berhasil dan relasi kecamatan tetap. |
| **TC02_11** | `TC02_11_BatalUbahKelurahanTest` | Menekan Batal pada modal tidak mengubah data asli kelurahan. |
| **TC02_12** | `TC02_12_HapusKelurahanTerikatLaporanTest` | Penolakan hapus kelurahan jika tercatat dalam laporan kerusakan. |
| **TC02_13** | `TC02_13_HapusKelurahanEmptyTest` | Berhasil menghapus kelurahan yang bebas dari relasi laporan. |
| **TC02_14** | `TC02_14_WargaAksesKelurahan403Test` | Akses menu kelurahan oleh role Warga ditolak 403 Forbidden. |
| **TC02_15** | `TC02_15_GuestAksesKelurahanRedirectLoginTest` | Akses menu kelurahan oleh guest dialihkan 302 ke login. |
| **TC02_16** | `TC02_16_MutasiKelurahanIdTidakAda404Test` | Kirim mutasi (Update/Delete) terhadap KEL_X (ID tidak ada) menghasilkan 404 Not Found; record lain tetap utuh. |
| **TC02_17** | `TC02_17_SimulasiKegagalanTransaksiKelurahanRollbackTest` | Rollback transaksi database kelurahan saat terjadi error tak terduga. |

---

### 7.3 PBI-03: Chained Dropdown Form Lapor Warga (`tests/Browser/PBI03/`)
| No. TC | Nama File | Skenario Pengujian |
| :---: | :--- | :--- |
| **TC03_01** | `TC03_01_KondisiAwalDropdownWilayahTest` | Dropdown kecamatan memuat 30 item; dropdown kelurahan berstatus disabled. |
| **TC03_02** | `TC03_02_PilihKecamatanAktifkanKelurahanTest` | Memilih Coblong mengaktifkan dropdown kelurahan dan memuat Dago & Sekeloa. |
| **TC03_03** | `TC03_03_GantiKecamatanResetKelurahanTest` | Mengganti ke Lengkong mereset kelurahan dan memuat daftar baru (Malabar). |
| **TC03_04** | `TC03_04_SubmitLaporanDenganWilayahValidTest` | Submit form dengan wilayah valid berhasil tersimpan dan dialihkan dengan tiket. |
| **TC03_05** | `TC03_05_SubmitTanpaMemilihKelurahanTest` | Penolakan submit jika hanya kecamatan yang dipilih tanpa kelurahan. |
| **TC03_06** | `TC03_06_SubmitKecamatanDanKelurahanKosongTest` | Penolakan submit jika kedua dropdown wilayah dikosongkan. |
| **TC03_07** | `TC03_07_SubmitWilayahTidakSinkronTest` | Penolakan validasi server jika kelurahan bukan anak kecamatan yang dipilih. |
| **TC03_08** | `TC03_08_SubmitKelurahanFiktifTest` | Penolakan validasi server jika ID kelurahan tidak terdaftar di database. |
| **TC03_09** | `TC03_09_EditLaporanWilayahTerpilihOtomatisTest` | Form edit laporan memuat nilai kecamatan & kelurahan tersimpan secara otomatis. |
| **TC03_10** | `TC03_10_GuestAksesFormWilayahRedirectLoginTest` | Akses form lapor oleh guest dialihkan 302 ke halaman login. |

---

## 🚀 8. Panduan Menjalankan Pengujian

1. **Jalankan Web Server Lokal** (di terminal terpisah):
   ```powershell
   php artisan serve --host=127.0.0.1 --port=8000
   ```

2. **Jalankan Test Case Dusk dengan Browser Visual (`--browse`)**:
   ```powershell
   # Menjalankan seluruh suite PBI-01
   php artisan dusk --browse tests/Browser/PBI01

   # Menjalankan seluruh suite PBI-02
   php artisan dusk --browse tests/Browser/PBI02

   # Menjalankan seluruh suite PBI-03
   php artisan dusk --browse tests/Browser/PBI03

   # Menjalankan satu test case tertentu
   php artisan dusk --browse --filter=TC03_02_PilihKecamatanAktifkanKelurahanTest
   ```

3. **Mengisi Kembali Data Demo Setelah Dusk**:
   Karena Dusk me-rollback database setelah pengujian selesai, jalankan perintah ini jika ingin mengeksplorasi kembali sistem via browser manual:
   ```powershell
   php artisan migrate --seed
   ```
