<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekap Izin Keluar {{ $bulan }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #0f172a; }
        h1 { font-size: 16px; margin: 0 0 4px 0; }
        h2 { font-size: 13px; margin: 16px 0 6px 0; }
        p { margin: 0 0 10px 0; color: #475569; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; }
        th { background-color: #f1f5f9; font-weight: bold; }
        .note { margin-top: 12px; font-size: 10px; color: #475569; }
    </style>
</head>
<body>
    <h1>Rekap & Penilaian Izin Keluar Bulanan - Savana</h1>
    <p>Periode: {{ $bulan }}</p>

    <h2>1. Rekap Izin Keluar Pribadi (Penilaian)</h2>
    <table>
        <thead>
            <tr>
                <th>Kode</th>
                <th>Nama Karyawan</th>
                <th>Divisi</th>
                <th>Frekuensi Izin Pribadi</th>
                <th>Total Durasi (Menit)</th>
                <th>Terlambat Kembali</th>
                <th>Kategori</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($personalRecap as $row)
                <tr>
                    <td>{{ $row['user']->kode_karyawan ?? '-' }}</td>
                    <td>{{ $row['user']->name }}</td>
                    <td>{{ $row['division_name'] }}</td>
                    <td>{{ $row['frekuensi'] }}</td>
                    <td>{{ $row['total_durasi_menit'] }}</td>
                    <td>{{ $row['jumlah_terlambat'] }}</td>
                    <td>{{ $row['kategori'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7">Tidak ada data untuk periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <h2>2. Rekap Izin Tugas Keluar</h2>
    <table>
        <thead>
            <tr>
                <th>Kode</th>
                <th>Nama Karyawan</th>
                <th>Divisi</th>
                <th>Frekuensi Izin Tugas</th>
                <th>Total Durasi (Menit)</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($dutyRecap as $row)
                <tr>
                    <td>{{ $row['user']->kode_karyawan ?? '-' }}</td>
                    <td>{{ $row['user']->name }}</td>
                    <td>{{ $row['division_name'] }}</td>
                    <td>{{ $row['frekuensi'] }}</td>
                    <td>{{ $row['total_durasi_menit'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5">Tidak ada data untuk periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <p class="note">
        Catatan: Penilaian hanya menghitung izin keluar pribadi berstatus selesai dan menjadi bahan pertimbangan HRD, bukan keputusan otomatis.
    </p>
</body>
</html>
