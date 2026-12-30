@extends('layouts.app')

@section('title', 'Daftar Persetujuan')

@section('content')
    <div class="space-y-6">
        @if ($dutyNotifications->isNotEmpty())
            <div class="bg-sky-50 border border-sky-200 rounded-2xl p-4 sm:p-5">
                <h2 class="text-sm font-bold text-sky-900 mb-2">Pemberitahuan Izin Tugas Keluar (Disetujui Kepala Divisi)</h2>
                <ul class="space-y-1.5 text-sm text-sky-800">
                    @foreach ($dutyNotifications as $item)
                        <li class="flex flex-wrap items-center justify-between gap-2">
                            <span>
                                <span class="font-semibold">{{ $item->user->name }}</span>
                                ({{ $item->division->nama }}) &middot; {{ $item->tanggal->format('d/m/Y') }}
                                {{ substr($item->rencana_keluar, 0, 5) }}-{{ substr($item->rencana_kembali, 0, 5) }}
                            </span>
                            <a href="{{ route('permits.show', $item) }}" class="text-xs font-semibold underline hover:text-sky-950">
                                Lihat
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-4 sm:p-6">
            <div class="mb-5">
                <h1 class="text-lg sm:text-xl font-bold text-slate-900">Daftar Persetujuan Izin</h1>
                <p class="text-sm text-slate-600">
                    Pengajuan izin yang menunggu keputusan Anda. Persetujuan memerlukan tanda tangan digital.
                </p>
            </div>

            <div class="overflow-x-auto">
                <table id="approvals-table" class="display responsive nowrap w-full text-sm">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Karyawan</th>
                            <th>Divisi</th>
                            <th>Jenis</th>
                            <th>Rencana Jam</th>
                            <th>Tujuan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script type="module">
    const table = window.initDataTable('#approvals-table', {
        ajax: '{{ route('approvals.index') }}',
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
                data: 'tujuan',
                name: 'tujuan',
                render: (data) => window.escapeHtml(data),
            },
            {
                data: null,
                orderable: false,
                searchable: false,
                render: (data, type, row) => `
                    <a href="${window.escapeHtml(row.show_url)}" title="Proses &amp; Tanda Tangan" aria-label="Proses &amp; Tanda Tangan" class="inline-flex h-8 w-8 items-center justify-center rounded-xl bg-primary-soft text-primary hover:bg-blue-100 transition">
                        ${window.dtActionIcon('approve')}
                    </a>
                `,
            },
        ],
    });

    window.registerRealtimeTable?.(table);
</script>
@endpush
