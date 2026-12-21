<?php

namespace Tests\Support;

/**
 * Pemetaan Test Case (TC) ke Test Scenario (TS) untuk PBI-37, PBI-38, dan PBI-39
 * agar HUD visual browser menampilkan nama skenario yang sedang dijalankan.
 */
class ScenarioMap
{
    private const MAP = [
        // PBI-22: Marker dan Filter Peta
        'TC22_01' => 'TS22-01 [Normal] Pengguna membuka peta, melihat marker berwarna sesuai status, dan membuka popup detail laporan',
        'TC22_02' => 'TS22-01 [Normal] Pengguna membuka peta, melihat marker berwarna sesuai status, dan membuka popup detail laporan',
        'TC22_03' => 'TS22-02 [Normal] Pengguna menyaring marker dengan filter tunggal maupun kombinasi, lalu mereset filter',
        'TC22_04' => 'TS22-02 [Normal] Pengguna menyaring marker dengan filter tunggal maupun kombinasi, lalu mereset filter',
        'TC22_05' => 'TS22-02 [Normal] Pengguna menyaring marker dengan filter tunggal maupun kombinasi, lalu mereset filter',
        'TC22_06' => 'TS22-03 [Exception] Filter tanpa hasil, parameter tidak valid, dan pembatasan data yang boleh tampil di peta',
        'TC22_07' => 'TS22-03 [Exception] Filter tanpa hasil, parameter tidak valid, dan pembatasan data yang boleh tampil di peta',
        'TC22_08' => 'TS22-03 [Exception] Filter tanpa hasil, parameter tidak valid, dan pembatasan data yang boleh tampil di peta',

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
