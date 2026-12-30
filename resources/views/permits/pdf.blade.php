<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Surat Izin Keluar #{{ $permit->id }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #0f172a; }
        h1 { font-size: 18px; margin: 0 0 4px 0; }
        .sub { color: #475569; margin: 0 0 16px 0; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        th, td { border: 1px solid #cbd5e1; padding: 8px; text-align: left; vertical-align: top; }
        th { width: 32%; background: #f8fafc; }
        .sig-grid { width: 100%; margin-top: 16px; }
        .sig-box { border: 1px solid #cbd5e1; padding: 10px; margin-bottom: 10px; }
        .sig-img { height: 64px; margin-top: 6px; }
    </style>
</head>
<body>
    <h1>Surat Izin Keluar Savana</h1>
    <p class="sub">{{ $permit->jenis->label() }} &middot; Status: {{ $permit->status->label() }}</p>

    <table>
        <tr>
            <th>Karyawan</th>
            <td>{{ $permit->user->name }} ({{ $permit->user->kode_karyawan }})</td>
        </tr>
        <tr>
            <th>Divisi</th>
            <td>{{ $permit->division->nama }}</td>
        </tr>
        <tr>
            <th>Tanggal</th>
            <td>{{ $permit->tanggal->format('d/m/Y') }}</td>
        </tr>
        <tr>
            <th>Rencana Jam</th>
            <td>{{ substr($permit->rencana_keluar, 0, 5) }} - {{ substr($permit->rencana_kembali, 0, 5) }}</td>
        </tr>
        <tr>
            <th>Realisasi Keluar</th>
            <td>
                {{ $permit->aktual_keluar?->format('d/m/Y H:i') ?? '-' }}
                @if ($permit->keterangan_realisasi_keluar)
                    <br><small>Keterangan: {{ $permit->keterangan_realisasi_keluar }}</small>
                @endif
            </td>
        </tr>
        <tr>
            <th>Realisasi Kembali</th>
            <td>
                {{ $permit->aktual_kembali?->format('d/m/Y H:i') ?? '-' }}
                @if ($permit->tidak_kembali) (Tidak Kembali) @endif
                @if ($permit->keterangan_realisasi_kembali)
                    <br><small>Keterangan: {{ $permit->keterangan_realisasi_kembali }}</small>
                @endif
            </td>
        </tr>
        <tr>
            <th>Tujuan</th>
            <td>{{ $permit->tujuan }}</td>
        </tr>
        <tr>
            <th>Alasan</th>
            <td>{{ $permit->alasan }}</td>
        </tr>
    </table>

    <h3>Persetujuan & Tanda Tangan Digital</h3>
    @forelse ($permit->approvals as $approval)
        <div class="sig-box">
            <strong>{{ $approval->tahap->label() }} ({{ ucfirst($approval->keputusan) }})</strong>
            &mdash; {{ $approval->approver->name }}
            ({{ $approval->created_at?->format('d/m/Y H:i') }})
            @if ($approval->catatan)
                <div>Catatan: {{ $approval->catatan }}</div>
            @endif
            @if ($approval->signature_data)
                <div><img src="{{ $approval->signature_data }}" class="sig-img" alt="Tanda tangan"></div>
            @endif
        </div>
    @empty
        <p>Belum ada persetujuan.</p>
    @endforelse
</body>
</html>
