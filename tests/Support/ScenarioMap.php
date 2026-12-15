<?php

namespace Tests\Support;

/**
 * Pemetaan Test Case (TC) ke Test Scenario (TS) untuk PBI-37, PBI-38, dan PBI-39
 * agar HUD visual browser menampilkan nama skenario yang sedang dijalankan.
 */
class ScenarioMap
{
    private const MAP = [
        // PBI-16, PBI-17, PBI-18
        'TC16_01' => 'TS16-01 [Normal] Daftar laporan siap disposisi',
        'TC16_05' => 'TS16-01 [Normal] Daftar laporan siap disposisi',
        'TC16_02' => 'TS16-02 [Normal & Exception] Pencarian tiket, judul dan reset',
        'TC16_03' => 'TS16-02 [Normal & Exception] Pencarian tiket, judul dan reset',
        'TC16_04' => 'TS16-02 [Normal & Exception] Pencarian tiket, judul dan reset',
        'TC16_06' => 'TS16-03 [Normal] Ringkasan laporan dan pilihan petugas',
        'TC16_07' => 'TS16-03 [Normal] Ringkasan laporan dan pilihan petugas',
        'TC16_09' => 'TS16-04 [Normal] Terbitkan dan periksa disposisi',
        'TC16_24' => 'TS16-04 [Normal] Terbitkan dan periksa disposisi',
        'TC16_08' => 'TS16-05 [Exception] Petugas tidak tersedia atau tidak valid',
        'TC16_10' => 'TS16-05 [Exception] Petugas tidak tersedia atau tidak valid',
        'TC16_11' => 'TS16-05 [Exception] Petugas tidak tersedia atau tidak valid',
        'TC16_12' => 'TS16-06 [Exception] Instruksi wajib diisi',
        'TC16_13' => 'TS16-07 [Normal] Batalkan disposisi',
        'TC16_14' => 'TS16-08 [Exception] Laporan tidak memenuhi syarat',
        'TC16_15' => 'TS16-08 [Exception] Laporan tidak memenuhi syarat',
        'TC16_16' => 'TS16-08 [Exception] Laporan tidak memenuhi syarat',
        'TC16_23' => 'TS16-08 [Exception] Laporan tidak memenuhi syarat',
        'TC16_17' => 'TS16-09 [Exception] Pembatasan akses disposisi',
        'TC16_18' => 'TS16-09 [Exception] Pembatasan akses disposisi',
        'TC16_19' => 'TS16-10 [Exception] Field otomatis ditentukan server',
        'TC16_20' => 'TS16-11 [Exception] Rollback penugasan',
        'TC16_21' => 'TS16-12 [Exception] Pengiriman ganda atau bersamaan',
        'TC16_22' => 'TS16-12 [Exception] Pengiriman ganda atau bersamaan',
        'TC17_01' => 'TS17-01 [Normal] Daftar petugas dan keadaan kosong',
        'TC17_06' => 'TS17-01 [Normal] Daftar petugas dan keadaan kosong',
        'TC17_02' => 'TS17-02 [Normal & Exception] Cari, filter dan reset',
        'TC17_03' => 'TS17-02 [Normal & Exception] Cari, filter dan reset',
        'TC17_04' => 'TS17-02 [Normal & Exception] Cari, filter dan reset',
        'TC17_05' => 'TS17-02 [Normal & Exception] Cari, filter dan reset',
        'TC17_07' => 'TS17-03 [Normal & Exception] Tambah akun petugas',
        'TC17_08' => 'TS17-03 [Normal & Exception] Tambah akun petugas',
        'TC17_09' => 'TS17-04 [Normal & Exception] Format dan keunikan email',
        'TC17_10' => 'TS17-04 [Normal & Exception] Format dan keunikan email',
        'TC17_11' => 'TS17-04 [Normal & Exception] Format dan keunikan email',
        'TC17_12' => 'TS17-05 [Normal & Exception] Validasi nomor telepon',
        'TC17_13' => 'TS17-06 [Exception] Kata sandi dan konfirmasi',
        'TC17_14' => 'TS17-07 [Normal] Edit identitas tanpa mengubah tugas',
        'TC17_15' => 'TS17-08 [Normal & Exception] Penonaktifan dan riwayat tugas',
        'TC17_16' => 'TS17-08 [Normal & Exception] Penonaktifan dan riwayat tugas',
        'TC17_17' => 'TS17-08 [Normal & Exception] Penonaktifan dan riwayat tugas',
        'TC17_18' => 'TS17-09 [Normal] Aktivasi kembali',
        'TC17_19' => 'TS17-10 [Exception] Login dan sesi petugas nonaktif',
        'TC17_20' => 'TS17-10 [Exception] Login dan sesi petugas nonaktif',
        'TC17_21' => 'TS17-11 [Normal & Exception] Penugasan hanya untuk petugas aktif',
        'TC17_22' => 'TS17-12 [Normal] Pembatalan perubahan',
        'TC17_23' => 'TS17-13 [Exception] Hak akses dan target petugas',
        'TC17_24' => 'TS17-13 [Exception] Hak akses dan target petugas',
        'TC17_25' => 'TS17-13 [Exception] Hak akses dan target petugas',
        'TC17_26' => 'TS17-14 [Exception] Manipulasi field',
        'TC17_27' => 'TS17-15 [Exception] Rollback pengelolaan akun',
        'TC17_28' => 'TS17-16 [Normal] Kerahasiaan kata sandi',
        'TC17_29' => 'TS17-17 [Exception] Penonaktifan bersamaan dengan disposisi',
        'TC17_30' => 'TS17-18 [Normal] Status berulang',
        'TC18_01' => 'TS18-01 [Normal] Daftar disposisi dan keadaan kosong',
        'TC18_05' => 'TS18-01 [Normal] Daftar disposisi dan keadaan kosong',
        'TC18_02' => 'TS18-02 [Normal & Exception] Pencarian dan reset',
        'TC18_03' => 'TS18-02 [Normal & Exception] Pencarian dan reset',
        'TC18_04' => 'TS18-02 [Normal & Exception] Pencarian dan reset',
        'TC18_06' => 'TS18-03 [Normal] Pratinjau dan relasi surat',
        'TC18_07' => 'TS18-03 [Normal] Pratinjau dan relasi surat',
        'TC18_08' => 'TS18-04 [Normal] Unduh PDF dan konsistensi nomor',
        'TC18_09' => 'TS18-04 [Normal] Unduh PDF dan konsistensi nomor',
        'TC18_10' => 'TS18-05 [Normal] Tanggal disposisi dan waktu dokumen',
        'TC18_11' => 'TS18-06 [Normal] Kesesuaian PDF dengan pratinjau',
        'TC18_12' => 'TS18-07 [Normal] Instruksi beberapa halaman',
        'TC18_13' => 'TS18-08 [Normal] Buka dan batalkan cetak',
        'TC18_14' => 'TS18-08 [Normal] Buka dan batalkan cetak',
        'TC18_15' => 'TS18-09 [Exception] Otorisasi dokumen',
        'TC18_16' => 'TS18-09 [Exception] Otorisasi dokumen',
        'TC18_17' => 'TS18-10 [Exception] ID dan kelengkapan data',
        'TC18_18' => 'TS18-10 [Exception] ID dan kelengkapan data',
        'TC18_19' => 'TS18-10 [Exception] ID dan kelengkapan data',
        'TC18_20' => 'TS18-11 [Normal & Exception] Gangguan PDF dan coba lagi',
        'TC18_21' => 'TS18-11 [Normal & Exception] Gangguan PDF dan coba lagi',
        'TC18_22' => 'TS18-12 [Exception] Keamanan teks instruksi',
        'TC18_23' => 'TS18-13 [Normal] Surat historis',
        'TC18_24' => 'TS18-14 [Normal] Keutuhan data dan kerahasiaan',
        'TC18_25' => 'TS18-14 [Normal] Keutuhan data dan kerahasiaan',
        'TC18_26' => 'TS18-15 [Exception] Batas konfirmasi cetak fisik',
        // PBI-37: Rekap laporan periodik
        'TC37_01' => 'TS37-01 [Normal] Admin dan Pimpinan mengakses rekap dengan periode awal',
        'TC37_02' => 'TS37-01 [Normal] Admin dan Pimpinan mengakses rekap dengan periode awal',
        'TC37_03' => 'TS37-02 [Normal] Rekap dan persentase sesuai jumlah laporan',
        'TC37_28' => 'TS37-02 [Normal] Rekap dan persentase sesuai jumlah laporan',
        'TC37_04' => 'TS37-03 [Normal] Batas tanggal, periode satu hari, dan konversi WIB bekerja benar',
        'TC37_05' => 'TS37-03 [Normal] Batas tanggal, periode satu hari, dan konversi WIB bekerja benar',
        'TC37_21' => 'TS37-03 [Normal] Batas tanggal, periode satu hari, dan konversi WIB bekerja benar',
        'TC37_06' => 'TS37-04 [Exception] Input tanggal kosong, tidak valid, atau terbalik ditolak',
        'TC37_07' => 'TS37-04 [Exception] Input tanggal kosong, tidak valid, atau terbalik ditolak',
        'TC37_08' => 'TS37-04 [Exception] Input tanggal kosong, tidak valid, atau terbalik ditolak',
        'TC37_09' => 'TS37-05 [Normal] Periode tanpa data ditampilkan tanpa persentase menyesatkan',
        'TC37_10' => 'TS37-06 [Normal & Exception] Pagination mempertahankan periode dan ringkasan keseluruhan',
        'TC37_11' => 'TS37-06 [Normal & Exception] Pagination mempertahankan periode dan ringkasan keseluruhan',
        'TC37_27' => 'TS37-06 [Normal & Exception] Pagination mempertahankan periode dan ringkasan keseluruhan',
        'TC37_12' => 'TS37-07 [Normal] Urutan laporan stabil pada waktu pembuatan yang sama',
        'TC37_13' => 'TS37-08 [Normal & Exception] Detail menampilkan laporan yang benar dan mempertahankan konteks kembali',
        'TC37_14' => 'TS37-08 [Normal & Exception] Detail menampilkan laporan yang benar dan mempertahankan konteks kembali',
        'TC37_15' => 'TS37-09 [Normal] Reset mengembalikan periode awal',
        'TC37_16' => 'TS37-10 [Exception] Warga, petugas, dan pengguna tanpa sesi tidak dapat mengakses rekap',
        'TC37_17' => 'TS37-10 [Exception] Warga, petugas, dan pengguna tanpa sesi tidak dapat mengakses rekap',
        'TC37_18' => 'TS37-11 [Normal] Pemilihan periode menggunakan tanggal pembuatan, bukan pembaruan',
        'TC37_19' => 'TS37-11 [Normal] Pemilihan periode menggunakan tanggal pembuatan, bukan pembaruan',
        'TC37_20' => 'TS37-12 [Normal] Status terbaru tercermin setelah pemuatan ulang',
        'TC37_22' => 'TS37-13 [Normal & Exception] Kegagalan pengambilan data dibedakan dari hasil kosong dan dapat dicoba kembali',
        'TC37_23' => 'TS37-13 [Normal & Exception] Kegagalan pengambilan data dibedakan dari hasil kosong dan dapat dicoba kembali',
        'TC37_24' => 'TS37-14 [Normal] Referensi wilayah tidak lengkap tidak menghilangkan laporan dari total',
        'TC37_25' => 'TS37-15 [Normal] Rekap tidak mengubah data sumber atau mengekspos kredensial',
        'TC37_26' => 'TS37-15 [Normal] Rekap tidak mengubah data sumber atau mengekspos kredensial',
        'TC37_29' => 'TS37-16 [Normal] Periode dan makna informasi rekap dijelaskan pada tampilan',

        // PBI-38: Ekspor dokumen PDF/Excel
        'TC38_01' => 'TS38-01 [Normal] Dialog mengambil periode yang telah diterapkan',
        'TC38_02' => 'TS38-01 [Normal] Dialog mengambil periode yang telah diterapkan',
        'TC38_03' => 'TS38-02 [Normal] PDF dan Excel mencakup seluruh hasil tanpa pembatasan halaman',
        'TC38_04' => 'TS38-02 [Normal] PDF dan Excel mencakup seluruh hasil tanpa pembatasan halaman',
        'TC38_05' => 'TS38-02 [Normal] PDF dan Excel mencakup seluruh hasil tanpa pembatasan halaman',
        'TC38_06' => 'TS38-03 [Normal] Filter kategori, kecamatan, dan periode menghasilkan data yang tepat',
        'TC38_07' => 'TS38-03 [Normal] Filter kategori, kecamatan, dan periode menghasilkan data yang tepat',
        'TC38_08' => 'TS38-04 [Exception] Filter dan format tidak valid ditolak',
        'TC38_09' => 'TS38-04 [Exception] Filter dan format tidak valid ditolak',
        'TC38_10' => 'TS38-04 [Exception] Filter dan format tidak valid ditolak',
        'TC38_11' => 'TS38-05 [Normal] Hasil tanpa data tetap menghasilkan dokumen valid',
        'TC38_12' => 'TS38-06 [Normal] Ringkasan, rincian, dan kedua format konsisten',
        'TC38_13' => 'TS38-06 [Normal] Ringkasan, rincian, dan kedua format konsisten',
        'TC38_14' => 'TS38-07 [Normal] Layout PDF dan karakter khusus terbaca',
        'TC38_15' => 'TS38-07 [Normal] Layout PDF dan karakter khusus terbaca',
        'TC38_16' => 'TS38-08 [Exception] Teks pengguna tidak menjadi formula atau konten aktif',
        'TC38_17' => 'TS38-08 [Exception] Teks pengguna tidak menjadi formula atau konten aktif',
        'TC38_18' => 'TS38-09 [Normal] Struktur berkas, tipe konten, nama, dan tipe sel sesuai',
        'TC38_19' => 'TS38-09 [Normal] Struktur berkas, tipe konten, nama, dan tipe sel sesuai',
        'TC38_20' => 'TS38-10 [Normal] Pembatalan dan klik berulang ditangani dengan benar',
        'TC38_21' => 'TS38-10 [Normal] Pembatalan dan klik berulang ditangani dengan benar',
        'TC38_22' => 'TS38-11 [Exception] Role tidak berwenang dan sesi tidak valid ditolak',
        'TC38_23' => 'TS38-11 [Exception] Role tidak berwenang dan sesi tidak valid ditolak',
        'TC38_24' => 'TS38-12 [Normal & Exception] Kegagalan query/generator ditangani dan dapat dicoba kembali',
        'TC38_25' => 'TS38-12 [Normal & Exception] Kegagalan query/generator ditangani dan dapat dicoba kembali',
        'TC38_26' => 'TS38-12 [Normal & Exception] Kegagalan query/generator ditangani dan dapat dicoba kembali',
        'TC38_27' => 'TS38-13 [Normal] Ekspor membaca kondisi terbaru dengan waktu yang jelas',
        'TC38_28' => 'TS38-14 [Normal] Referensi tidak lengkap ditangani tanpa kehilangan atau salah mengelompokkan data',
        'TC38_29' => 'TS38-15 [Normal] Data sumber dan privasi tetap terjaga',
        'TC38_30' => 'TS38-15 [Normal] Data sumber dan privasi tetap terjaga',
        'TC38_31' => 'TS38-16 [Normal] Urutan stabil dan setiap laporan muncul sekali',
        'TC38_32' => 'TS38-17 [Normal] Berkas sementara tidak terbuka untuk publik dan dibersihkan',

        // PBI-39: Rekapitulasi per kategori
        'TC39_01' => 'TS39-01 [Normal] Admin dan Pimpinan membuka rekapitulasi',
        'TC39_02' => 'TS39-01 [Normal] Admin dan Pimpinan membuka rekapitulasi',
        'TC39_03' => 'TS39-02 [Normal] Jumlah kategori, status, dan persentase sesuai data',
        'TC39_04' => 'TS39-02 [Normal] Jumlah kategori, status, dan persentase sesuai data',
        'TC39_05' => 'TS39-02 [Normal] Jumlah kategori, status, dan persentase sesuai data',
        'TC39_06' => 'TS39-02 [Normal] Jumlah kategori, status, dan persentase sesuai data',
        'TC39_07' => 'TS39-03 [Normal] Kategori tanpa laporan dan periode kosong ditampilkan dengan benar',
        'TC39_08' => 'TS39-03 [Normal] Kategori tanpa laporan dan periode kosong ditampilkan dengan benar',
        'TC39_09' => 'TS39-03 [Normal] Kategori tanpa laporan dan periode kosong ditampilkan dengan benar',
        'TC39_10' => 'TS39-04 [Normal] Batas periode, periode satu hari, dan zona waktu WIB sesuai',
        'TC39_11' => 'TS39-04 [Normal] Batas periode, periode satu hari, dan zona waktu WIB sesuai',
        'TC39_27' => 'TS39-04 [Normal] Batas periode, periode satu hari, dan zona waktu WIB sesuai',
        'TC39_12' => 'TS39-05 [Exception] Periode kosong, tidak valid, atau terbalik ditolak',
        'TC39_13' => 'TS39-05 [Exception] Periode kosong, tidak valid, atau terbalik ditolak',
        'TC39_14' => 'TS39-06 [Normal] Tabel/grafik konsisten dan kategori dikelompokkan berdasarkan ID',
        'TC39_15' => 'TS39-06 [Normal] Tabel/grafik konsisten dan kategori dikelompokkan berdasarkan ID',
        'TC39_16' => 'TS39-06 [Normal] Tabel/grafik konsisten dan kategori dikelompokkan berdasarkan ID',
        'TC39_17' => 'TS39-07 [Normal] Rincian dan pagination mempertahankan kategori serta periode',
        'TC39_18' => 'TS39-07 [Normal] Rincian dan pagination mempertahankan kategori serta periode',
        'TC39_19' => 'TS39-07 [Normal] Rincian dan pagination mempertahankan kategori serta periode',
        'TC39_20' => 'TS39-08 [Normal] Reset mengembalikan periode awal',
        'TC39_21' => 'TS39-09 [Exception] Kategori tidak tersedia dan akses tidak berwenang ditolak',
        'TC39_22' => 'TS39-09 [Exception] Kategori tidak tersedia dan akses tidak berwenang ditolak',
        'TC39_23' => 'TS39-09 [Exception] Kategori tidak tersedia dan akses tidak berwenang ditolak',
        'TC39_24' => 'TS39-10 [Normal] Laporan dengan kategori tidak tersedia tetap tercakup',
        'TC39_25' => 'TS39-11 [Normal] Perubahan status dan kategori tercermin setelah pemuatan ulang',
        'TC39_26' => 'TS39-11 [Normal] Perubahan status dan kategori tercermin setelah pemuatan ulang',
        'TC39_28' => 'TS39-12 [Normal & Exception] Kegagalan dibedakan dari hasil kosong dan dapat dicoba kembali',
        'TC39_29' => 'TS39-12 [Normal & Exception] Kegagalan dibedakan dari hasil kosong dan dapat dicoba kembali',
        'TC39_30' => 'TS39-13 [Normal] Data sumber dan informasi pribadi tetap terjaga',
        'TC39_31' => 'TS39-13 [Normal] Data sumber dan informasi pribadi tetap terjaga',
        'TC39_32' => 'TS39-14 [Normal] Pembulatan persentase tidak mengubah jumlah dasar',
        'TC39_33' => 'TS39-15 [Normal & Exception] Nomor halaman rincian ditangani sesuai ketentuan',
        'TC39_34' => 'TS39-16 [Exception] Label kategori tidak dieksekusi sebagai konten aktif',
    ];

    public static function resolve(string $classShort, string $methodName = ''): string
    {
        if (preg_match('/^(TC\d+_\d+)/', $classShort, $matches)) {
            $prefix = $matches[1];
            if (isset(self::MAP[$prefix])) {
                return self::MAP[$prefix]." ({$classShort})";
            }
        }

        return $methodName !== '' ? "{$classShort} :: {$methodName}" : $classShort;
    }

    public static function scenarioId(string $classShort): ?string
    {
        if (preg_match('/^(TC\d+_\d+)/', $classShort, $matches)) {
            $prefix = $matches[1];
            if (isset(self::MAP[$prefix]) && preg_match('/^(TS\d+-\d+)/', self::MAP[$prefix], $ts)) {
                return $ts[1];
            }
        }

        return null;
    }
}
