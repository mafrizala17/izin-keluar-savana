@extends('layouts.app')

@section('title', 'Riwayat Izin Keluar')

@section('content')
    <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-4 sm:p-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">
            <div>
                <h1 class="text-lg sm:text-xl font-bold text-slate-900">Riwayat Izin Keluar</h1>
                <p class="text-sm text-slate-600">Pantau status dan riwayat pengajuan izin keluar.</p>
            </div>
            @can('create', \App\Models\ExitPermit::class)
                <a
                    href="{{ route('permits.create') }}"
                    class="inline-flex items-center justify-center rounded-full bg-brand px-4 py-2.5 text-sm font-bold text-white shadow-sm hover:brightness-95 transition shrink-0"
                >
                    + Ajukan Izin
                </a>
            @endcan
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 mb-5">
            <div>
                <label for="filter-tanggal-mulai" class="block text-xs font-medium text-slate-600 mb-1">Dari Tanggal</label>
                <input id="filter-tanggal-mulai" type="date" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="filter-tanggal-selesai" class="block text-xs font-medium text-slate-600 mb-1">Sampai Tanggal</label>
                <input id="filter-tanggal-selesai" type="date" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="filter-jenis" class="block text-xs font-medium text-slate-600 mb-1">Jenis Izin</label>
                <select id="filter-jenis" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                    <option value="">Semua Jenis</option>
                    @foreach ($permitTypes as $type)
                        <option value="{{ $type->value }}">{{ $type->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="filter-status" class="block text-xs font-medium text-slate-600 mb-1">Status</label>
                <select id="filter-status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                    <option value="">Semua Status</option>
                    @foreach ($permitStatuses as $status)
                        <option value="{{ $status->value }}">{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>
            @if ($divisions->isNotEmpty())
                <div>
                    <label for="filter-division" class="block text-xs font-medium text-slate-600 mb-1">Divisi</label>
                    <select id="filter-division" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                        <option value="">Semua Divisi</option>
                        @foreach ($divisions as $division)
                            <option value="{{ $division->id }}">{{ $division->nama }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
        </div>

        <div class="overflow-x-auto">
            <table id="permits-table" class="display responsive nowrap w-full text-sm">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Karyawan</th>
                        <th>Divisi</th>
                        <th>Jenis</th>
                        <th>Rencana Jam</th>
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
    const statusBadge = (value, label) => {
        const classes = {
            disetujui: 'bg-blue-50 text-blue-700 border-blue-200',
            selesai: 'bg-emerald-50 text-emerald-700 border-emerald-200',
            sedang_keluar: 'bg-indigo-50 text-indigo-700 border-indigo-200',
            menunggu_konfirmasi_kembali: 'bg-orange-50 text-orange-700 border-orange-200',
            ditolak: 'bg-rose-50 text-rose-700 border-rose-200',
            dibatalkan: 'bg-gray-100 text-gray-600 border-gray-200',
            kedaluwarsa: 'bg-gray-100 text-gray-600 border-gray-200',
        };
        const cls = classes[value] || 'bg-amber-100 text-gray-900 border-amber-300';
        return `<span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold ${cls}">${window.escapeHtml(label)}</span>`;
    };

    const table = window.initDataTable('#permits-table', {
        ajax: {
            url: '{{ route('permits.index') }}',
            data: (d) => {
                d.tanggal_mulai = document.getElementById('filter-tanggal-mulai')?.value || '';
                d.tanggal_selesai = document.getElementById('filter-tanggal-selesai')?.value || '';
                d.jenis = document.getElementById('filter-jenis')?.value || '';
                d.status = document.getElementById('filter-status')?.value || '';
                d.division_id = document.getElementById('filter-division')?.value || '';
            },
        },
        order: [[0, 'desc']],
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
                data: 'status_label',
                name: 'status',
                render: (data, type, row) => statusBadge(row.status_value, data),
            },
            {
                data: null,
                orderable: false,
                searchable: false,
                render: (data, type, row) => `<a href="${window.escapeHtml(row.show_url)}" title="Lihat Detail" aria-label="Lihat Detail" class="inline-flex h-8 w-8 items-center justify-center rounded-xl bg-primary-soft text-primary hover:bg-blue-100 transition">${window.dtActionIcon('eye')}</a>`,
            },
        ],
    });

    ['filter-tanggal-mulai', 'filter-tanggal-selesai', 'filter-jenis', 'filter-status', 'filter-division'].forEach((id) => {
        document.getElementById(id)?.addEventListener('change', () => table?.ajax.reload());
    });

    window.registerRealtimeTable?.(table);
</script>
@endpush
