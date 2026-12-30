@extends('layouts.app')

@section('title', 'Catat Jam Keluar & Kembali')

@section('content')
    <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-4 sm:p-6">
        <div class="mb-5">
            <h1 class="text-lg sm:text-xl font-bold text-slate-900">Catat Jam Keluar & Kembali</h1>
            <p class="text-sm text-slate-600">
                Jam aktual dicatat dari waktu server. Jika berbeda dari jam rencana, keterangan realisasi wajib diisi.
            </p>
        </div>

        <div class="overflow-x-auto">
            <table id="attendance-table" class="display responsive nowrap w-full text-sm">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Karyawan</th>
                        <th>Divisi</th>
                        <th>Jenis</th>
                        <th>Rencana Jam</th>
                        <th>Keluar Aktual</th>
                        <th>Konfirmasi Karyawan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
@endsection

@push('scripts')
<script type="module">
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

    const table = window.initDataTable('#attendance-table', {
        ajax: '{{ route('attendance.index') }}',
        order: [[0, 'asc']],
        columns: [
            { data: 'tanggal_formatted', name: 'tanggal' },
            {
                data: 'employee_name',
                name: 'user.name',
                orderable: false,
                render: (data, type, row) => `
                    <div>
                        <p class="font-medium text-slate-900">${window.escapeHtml(data)}</p>
                        <p class="text-xs text-slate-500 font-mono">${window.escapeHtml(row.employee_code)}</p>
                    </div>
                `,
            },
            {
                data: 'division_name',
                name: 'division.nama',
                orderable: false,
                render: (data) => window.escapeHtml(data),
            },
            {
                data: 'jenis_label',
                name: 'jenis',
                render: (data) => window.escapeHtml(data),
            },
            {
                data: 'rencana_jam',
                name: 'rencana_keluar',
                searchable: false,
                render: (data) => `<span class="font-mono text-xs">${window.escapeHtml(data)}</span>`,
            },
            {
                data: 'aktual_keluar_formatted',
                name: 'aktual_keluar',
                searchable: false,
                render: (data) => `<span class="font-mono text-xs">${window.escapeHtml(data)}</span>`,
            },
            {
                data: 'konfirmasi_kembali_formatted',
                name: 'konfirmasi_kembali_at',
                searchable: false,
                render: (data) => `<span class="font-mono text-xs">${window.escapeHtml(data)}</span>`,
            },
            {
                data: 'status_label',
                name: 'status',
                render: (data, type, row) => {
                    const cls = row.status_value === 'menunggu_konfirmasi_kembali'
                        ? 'bg-amber-50 text-amber-700 border-amber-200'
                        : (row.status_value === 'sedang_keluar'
                            ? 'bg-sky-50 text-sky-700 border-sky-200'
                            : 'bg-emerald-50 text-emerald-700 border-emerald-200');
                    return `<span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium ${cls}">${window.escapeHtml(data)}</span>`;
                },
            },
            {
                data: null,
                orderable: false,
                searchable: false,
                render: (data, type, row) => {
                    if (row.status_value === 'disetujui') {
                        return `
                            <form method="POST" action="${window.escapeHtml(row.out_url)}" data-confirm="Catat jam keluar karyawan sekarang? Isi keterangan jika jam keluar berbeda dari rencana." data-confirm-note="true" data-confirm-title="Catat Jam Keluar" data-confirm-button="Ya, catat keluar">
                                <input type="hidden" name="_token" value="${window.escapeHtml(csrfToken)}">
                                <input type="hidden" name="_method" value="PATCH">
                                <input type="hidden" name="keterangan" value="">
                                <button type="submit" title="Catat Keluar" aria-label="Catat Keluar" class="inline-flex h-8 w-8 items-center justify-center rounded-xl bg-emerald-50 text-success hover:bg-emerald-100 transition">${window.dtActionIcon('out')}</button>
                            </form>
                        `;
                    }

                    return `
                        <div class="flex items-center gap-2">
                            <form method="POST" action="${window.escapeHtml(row.in_url)}" data-confirm="Catat jam kembali karyawan sekarang? Isi keterangan jika jam kembali berbeda dari rencana." data-confirm-note="true" data-confirm-title="Catat Jam Kembali" data-confirm-button="Ya, catat kembali">
                                <input type="hidden" name="_token" value="${window.escapeHtml(csrfToken)}">
                                <input type="hidden" name="_method" value="PATCH">
                                <input type="hidden" name="keterangan" value="">
                                <button type="submit" title="Catat Kembali" aria-label="Catat Kembali" class="inline-flex h-8 w-8 items-center justify-center rounded-xl bg-primary-soft text-primary hover:bg-blue-100 transition">${window.dtActionIcon('in')}</button>
                            </form>
                            <form method="POST" action="${window.escapeHtml(row.not_returned_url)}" data-confirm="Tandai karyawan tidak kembali (17:00) dan tambahkan keterangan jika diperlukan." data-confirm-note="true" data-confirm-title="Tandai Tidak Kembali" data-confirm-button="Ya, tutup izin">
                                <input type="hidden" name="_token" value="${window.escapeHtml(csrfToken)}">
                                <input type="hidden" name="_method" value="PATCH">
                                <input type="hidden" name="keterangan" value="">
                                <button type="submit" title="Tidak Kembali" aria-label="Tidak Kembali" class="inline-flex h-8 w-8 items-center justify-center rounded-xl bg-danger-soft text-danger hover:bg-rose-100 transition">${window.dtActionIcon('warning')}</button>
                            </form>
                        </div>
                    `;
                },
            },
        ],
    });

    window.registerRealtimeTable?.(table);
</script>
@endpush
