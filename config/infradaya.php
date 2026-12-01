<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Konfigurasi Fitur Upvote Laporan Warga (PBI-40)
    |--------------------------------------------------------------------------
    | Mengacu pada Pertanyaan Terbuka PRD Bagian 9 (PBI-40):
    | Pengaturan ini bersifat eksplisit agar mudah disesuaikan setelah keputusan
    | final stakeholder DSDABM disepakati.
    */
    'upvote' => [
        // Pertanyaan #1: Hanya warga terautentikasi dengan role 'warga' yang boleh memberi upvote.
        'require_warga_role' => true,

        // Pertanyaan #2: Apakah warga boleh membatalkan upvote yang sudah diberikan?
        'allow_cancel' => true,

        // Pertanyaan #3: Apakah warga dapat meng-upvote laporan miliknya sendiri?
        // Default false untuk mencegah inflasi dukungan oleh pelapor sendiri sebelum ada persetujuan stakeholder.
        'allow_self_upvote' => false,

        // Pertanyaan #4: Status laporan yang diizinkan menerima upvote.
        // Default hanya laporan aktif (menunggu_verifikasi dan diproses); laporan selesai/ditolak bersifat historis.
        'allowed_statuses' => ['menunggu_verifikasi', 'diproses'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Konfigurasi Deteksi Otomatis Laporan Duplikat (PBI-41)
    |--------------------------------------------------------------------------
    | Nilai-nilai di bawah ini adalah parameter awal sementara (configurable)
    | karena PRD Bagian 9 (#5 - #8) masih menunggu persetujuan final stakeholder.
    */
    'duplikat' => [
        // Pertanyaan #5: Waktu pelaksanaan deteksi (saat laporan dikirim dan/atau saat ditinjau admin)
        'trigger_on_submit' => true,
        'trigger_on_verify' => true,

        // Pertanyaan #6: Radius jarak koordinat dalam meter untuk indikasi lokasi berdekatan (sementara)
        'radius_meter' => 150,

        // Jarak maksimum (meter) jika kedua laporan memiliki koordinat dan berada di kelurahan yang sama
        'max_kelurahan_distance_meter' => 1000,

        // Pertanyaan #7: Ambang kemiripan teks judul/deskripsi dalam persen 0-100 (sementara)
        'text_similarity_threshold' => 40.0,
        'high_text_similarity_threshold' => 70.0,

        // Skor kemiripan gabungan minimum (0-100) agar kandidat ditampilkan
        'min_composite_score' => 35.0,

        // Wajib kesamaan kategori infrastruktur (FR-41-02 / AC-41-02)
        'require_same_category' => true,

        // Rentang waktu hari untuk membandingkan laporan sebelumnya (null = tanpa batas hari)
        'lookback_days' => 60,

        // Status laporan yang dikecualikan dari daftar pembanding
        'excluded_statuses' => ['ditolak'],

        // Maksimal jumlah kandidat yang disimpan per laporan
        'max_candidates' => 10,
    ],
];
