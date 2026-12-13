<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekap Laporan Periodik - INFRA-DAYA DSDABM Kota Bandung</title>
    <style>
        @page {
            size: a4 landscape;
            margin: 14mm 12mm 16mm 12mm;
            @bottom-left {
                content: "INFRA-DAYA • Rekap Laporan Periodik (WIB)";
                font-family: 'DejaVu Sans', sans-serif;
                font-size: 7pt;
                color: #64748b;
            }
            @bottom-right {
                content: "Halaman " counter(page) " dari " counter(pages);
                font-family: 'DejaVu Sans', sans-serif;
                font-size: 7pt;
                color: #475569;
                font-weight: bold;
            }
        }

        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 8.5pt;
            line-height: 1.35;
            color: #1e293b;
            margin: 0;
            padding: 0;
        }

        .kop-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 4px;
        }

        .kop-instansi {
            font-size: 10pt;
            font-weight: bold;
            text-transform: uppercase;
            color: #0f172a;
        }

        .kop-dinas {
            font-size: 12pt;
            font-weight: bold;
            text-transform: uppercase;
            color: #1F3A5F;
            margin: 2px 0;
        }

        .kop-sub {
            font-size: 7.5pt;
            color: #475569;
        }

        .garis-kop {
            border-top: 2px solid #0f172a;
            border-bottom: 0.8px solid #0f172a;
            height: 2px;
            margin: 5px 0 10px 0;
        }

        .judul-dokumen {
            text-align: center;
            margin-bottom: 10px;
        }

        .judul-dokumen h1 {
            font-size: 11pt;
            font-weight: bold;
            text-transform: uppercase;
            margin: 0;
            color: #0f172a;
        }

        .judul-dokumen p {
            font-size: 7.5pt;
            color: #475569;
            margin: 3px 0 0 0;
        }

        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
            font-size: 7.8pt;
            background-color: #f8fafc;
        }

        .meta-table td {
            border: 1px solid #cbd5e1;
            padding: 4px 7px;
            vertical-align: top;
        }

        .meta-label {
            width: 17%;
            font-weight: bold;
            color: #334155;
            background-color: #f1f5f9;
        }

        .meta-value {
            width: 33%;
            color: #0f172a;
        }

        .summary-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            font-size: 8pt;
        }

        .summary-table th {
            background-color: #0E7C86;
            color: #ffffff;
            padding: 5px 6px;
            border: 1px solid #0f766e;
            font-size: 7.5pt;
            text-align: center;
        }

        .summary-table td {
            border: 1px solid #cbd5e1;
            padding: 5px 6px;
            text-align: center;
            font-weight: bold;
            font-size: 9pt;
            color: #0f172a;
            background-color: #ffffff;
        }

        .table-data {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            font-size: 7.5pt;
        }

        .table-data thead {
            display: table-header-group;
        }

        .table-data tbody tr {
            page-break-inside: avoid;
        }

        .table-data th {
            background-color: #1F3A5F;
            color: #ffffff;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 7pt;
            padding: 6px 5px;
            border: 1px solid #0f172a;
            text-align: center;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        .table-data td {
            padding: 5px;
            border: 1px solid #cbd5e1;
            vertical-align: top;
            word-wrap: break-word;
            overflow-wrap: break-word;
            word-break: break-word;
        }

        .table-data tbody tr:nth-child(even) {
            background-color: #f8fafc;
        }

        .text-center { text-align: center; }
        .font-mono { font-family: 'DejaVu Sans Mono', monospace; }
        .font-bold { font-weight: bold; }

        .badge-status {
            display: inline-block;
            padding: 2px 5px;
            border-radius: 3px;
            font-size: 6.8pt;
            font-weight: bold;
        }

        .status-selesai { background-color: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; }
        .status-diproses { background-color: #fef3c7; color: #92400e; border: 1px solid #fde68a; }
        .status-menunggu_verifikasi { background-color: #e0f2fe; color: #075985; border: 1px solid #bae6fd; }
        .status-ditolak { background-color: #ffe4e6; color: #9f1239; border: 1px solid #fecdd3; }

        .catatan-footer {
            margin-top: 8px;
            font-size: 7pt;
            color: #64748b;
        }
    </style>
</head>
<body>
    <table class="kop-table">
        <tr>
            <td style="width: 60px; text-align: center; vertical-align: middle;">
                <div style="width: 48px; height: 34px; padding-top: 14px; line-height: 20px; border-radius: 6px; background-color: #1F3A5F; color: #ffffff; font-weight: bold; font-size: 13pt; margin: 0 auto;">
                    BDG
                </div>
            </td>
            <td style="text-align: center; vertical-align: middle;">
                <div class="kop-instansi">Pemerintah Kota Bandung</div>
                <div class="kop-dinas">Dinas Sumber Daya Air dan Bina Marga (DSDABM)</div>
                <div class="kop-sub">Sistem Informasi Pelaporan Kerusakan Infrastruktur (INFRA-DAYA)</div>
            </td>
            <td style="width: 90px; text-align: right; vertical-align: middle; font-size: 7pt; color: #475569;">
                Format: A4 Landscape<br>
                Zona Waktu: WIB
            </td>
        </tr>
    </table>

    <div class="garis-kop"></div>

    <div class="judul-dokumen">
        <h1>Rekap Laporan Kerusakan Infrastruktur Periodik</h1>
        <p>{{ $meta['dasar_tanggal'] }} &bull; {{ $meta['dasar_status'] }}</p>
    </div>

    <table class="meta-table">
        <tr>
            <td class="meta-label">Periode Laporan</td>
            <td class="meta-value font-bold">{{ $meta['periode_label'] }}</td>
            <td class="meta-label">Kategori Filter</td>
            <td class="meta-value">{{ $meta['kategori_label'] }}</td>
        </tr>
        <tr>
            <td class="meta-label">Kecamatan Filter</td>
            <td class="meta-value">{{ $meta['kecamatan_label'] }}</td>
            <td class="meta-label">Waktu Ekspor</td>
            <td class="meta-value font-bold">{{ $meta['exported_at_label'] }}</td>
        </tr>
    </table>

    <table class="summary-table">
        <thead>
            <tr>
                <th>Total Laporan</th>
                <th>Menunggu Verifikasi</th>
                <th>Diproses</th>
                <th>Selesai</th>
                <th>Ditolak</th>
                <th>Persentase Penyelesaian</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>{{ number_format($stats['total']) }}</td>
                <td>{{ number_format($stats['menunggu']) }}</td>
                <td>{{ number_format($stats['diproses']) }}</td>
                <td>{{ number_format($stats['selesai']) }}</td>
                <td>{{ number_format($stats['ditolak']) }}</td>
                <td>{{ $stats['persentase_label'] }}</td>
            </tr>
        </tbody>
    </table>

    <table class="table-data">
        <thead>
            <tr>
                <th style="width: 5%;">No</th>
                <th style="width: 16%;">Nomor Tiket</th>
                <th style="width: 13%;">Tanggal Laporan (WIB)</th>
                <th style="width: 30%;">Judul Laporan</th>
                <th style="width: 12%;">Kategori</th>
                <th style="width: 14%;">Kelurahan / Kecamatan</th>
                <th style="width: 10%;">Status Terbaru</th>
            </tr>
        </thead>
        <tbody>
            @forelse($laporanList as $index => $item)
                @php
                    $createdWib = $item->created_at?->copy()->setTimezone('Asia/Jakarta');
                    $namaKategori = $item->kategori?->nama_kategori ?? 'Data kategori tidak tersedia';
                    $namaKelurahan = $item->kelurahan?->nama_kelurahan;
                    $namaKecamatan = $item->kelurahan?->kecamatan?->nama_kecamatan;
                    $statusLabel = match($item->status) {
                        'menunggu_verifikasi' => 'Menunggu Verifikasi',
                        'diproses' => 'Diproses',
                        'selesai' => 'Selesai',
                        'ditolak' => 'Ditolak',
                        default => ucfirst(str_replace('_', ' ', (string) $item->status)),
                    };
                    $statusClass = 'status-' . ($item->status ?? 'menunggu_verifikasi');
                @endphp
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td class="font-mono font-bold text-center" style="color: #0E7C86;">{{ $item->nomor_tiket }}</td>
                    <td class="text-center">
                        {{ $createdWib ? $createdWib->format('d/m/Y H:i') . ' WIB' : '-' }}
                    </td>
                    <td>{{ $item->judul }}</td>
                    <td>{{ $namaKategori }}</td>
                    <td>
                        @if($namaKelurahan && $namaKecamatan)
                            Kel. {{ $namaKelurahan }}, Kec. {{ $namaKecamatan }}
                        @else
                            Data wilayah tidak tersedia
                        @endif
                    </td>
                    <td class="text-center">
                        <span class="badge-status {{ $statusClass }}">{{ $statusLabel }}</span>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center" style="padding: 16px; color: #475569; font-style: italic;">
                        Tidak ada laporan sesuai filter
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="catatan-footer">
        * Dokumen dihasilkan secara otomatis dan bersifat baca-saja tanpa mengubah data sumber. {{ $meta['dasar_tanggal'] }}.
    </div>
</body>
</html>
