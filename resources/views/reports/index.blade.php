@extends('layouts.app')

@section('title', 'Rekap & Penilaian Bulanan')

@section('content')
    <div x-data="{ tab: @js($activeTab ?? 'pribadi') }" class="bg-white border border-slate-200 rounded-2xl shadow-sm p-4 sm:p-6 space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-lg sm:text-xl font-bold text-slate-900">Rekap & Penilaian Bulanan</h1>
                <p class="text-sm text-slate-600">
                    Rekap izin keluar pribadi dan izin tugas keluar dipisah. Kategori penilaian hanya menjadi bahan pertimbangan HRD, bukan keputusan otomatis.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a
                    id="export-excel-link"
                    href="{{ route('reports.export.excel', ['bulan' => $bulan, 'division_id' => $divisionId]) }}"
                    class="inline-flex items-center justify-center rounded-full bg-success px-4 py-2 text-xs font-bold text-white shadow-sm hover:brightness-105 transition"
                >
                    Ekspor Excel
                </a>
                <a
                    id="export-pdf-link"
                    href="{{ route('reports.export.pdf', ['bulan' => $bulan, 'division_id' => $divisionId]) }}"
                    class="inline-flex items-center justify-center rounded-full bg-primary px-4 py-2 text-xs font-bold text-white shadow-sm hover:brightness-105 transition"
                >
                    Ekspor PDF
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
            <div>
                <label for="filter-bulan" class="block text-xs font-medium text-slate-600 mb-1">Bulan</label>
                <input
                    id="filter-bulan"
                    type="month"
                    value="{{ $bulan }}"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                >
            </div>

            @if ($divisions->isNotEmpty())
                <div>
                    <label for="filter-division" class="block text-xs font-medium text-slate-600 mb-1">Divisi</label>
                    <select id="filter-division" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                        <option value="">Semua Divisi</option>
                        @foreach ($divisions as $division)
                            <option value="{{ $division->id }}" @selected($divisionId === $division->id)>
                                {{ $division->nama }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif
        </div>

        <div class="border-b border-gray-200 flex gap-2 overflow-x-auto pb-px">
            <button
                type="button"
                @click="tab = 'pribadi'"
                :class="tab === 'pribadi' ? 'border-primary text-primary' : 'border-transparent text-gray-500 hover:text-gray-900'"
                class="shrink-0 px-4 py-2 text-sm font-semibold border-b-2 transition"
            >
                Izin Keluar Pribadi (Penilaian)
            </button>
            <button
                type="button"
                @click="tab = 'tugas'"
                :class="tab === 'tugas' ? 'border-primary text-primary' : 'border-transparent text-gray-500 hover:text-gray-900'"
                class="shrink-0 px-4 py-2 text-sm font-semibold border-b-2 transition"
            >
                Izin Tugas Keluar
            </button>
            <button
                type="button"
                @click="tab = 'terlambat'"
                :class="tab === 'terlambat' ? 'border-primary text-primary' : 'border-transparent text-gray-500 hover:text-gray-900'"
                class="shrink-0 px-4 py-2 text-sm font-semibold border-b-2 transition"
            >
                Pelanggaran Terlambat
            </button>
        </div>

        <div x-show="tab === 'pribadi'" class="overflow-x-auto">
            <table id="reports-personal-table" class="display responsive nowrap w-full text-sm">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama</th>
                        <th>Divisi</th>
                        <th>Frekuensi</th>
                        <th>Total Durasi (Menit)</th>
                        <th>Terlambat</th>
                        <th>Kategori</th>
                    </tr>
                </thead>
            </table>
        </div>

        <div x-show="tab === 'tugas'" class="overflow-x-auto">
            <table id="reports-duty-table" class="display responsive nowrap w-full text-sm">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama</th>
                        <th>Divisi</th>
                        <th>Frekuensi Izin Tugas</th>
                        <th>Total Durasi (Menit)</th>
                    </tr>
                </thead>
            </table>
        </div>

        <div x-show="tab === 'terlambat'" class="overflow-x-auto">
            <table id="reports-late-table" class="display responsive nowrap w-full text-sm">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Kode</th>
                        <th>Nama</th>
                        <th>Divisi</th>
                        <th>Rencana Kembali</th>
                        <th>Aktual Kembali</th>
                        <th>Terlambat</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
@endsection

@push('scripts')
<script type="module">
    const bulanInput = document.getElementById('filter-bulan');
    const divisionInput = document.getElementById('filter-division');
    const excelLink = document.getElementById('export-excel-link');
    const pdfLink = document.getElementById('export-pdf-link');

    const updateExportLinks = () => {
        const params = new URLSearchParams();
        if (bulanInput?.value) {
            params.set('bulan', bulanInput.value);
        }
        if (divisionInput?.value) {
            params.set('division_id', divisionInput.value);
        }

        const qs = params.toString();
        if (excelLink) {
            excelLink.href = `{{ route('reports.export.excel') }}?${qs}`;
        }
        if (pdfLink) {
            pdfLink.href = `{{ route('reports.export.pdf') }}?${qs}`;
        }
    };

    const categoryBadge = (category) => {
        const classes = {
            Baik: 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'Perlu Perhatian': 'bg-amber-50 text-amber-700 border-amber-200',
            'Perlu Evaluasi': 'bg-red-50 text-red-700 border-red-200',
        };
        const cls = classes[category] || 'bg-slate-100 text-slate-700 border-slate-200';
        return `<span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium ${cls}">${window.escapeHtml(category)}</span>`;
    };

    const personalTable = window.initDataTable('#reports-personal-table', {
        ajax: {
            url: '{{ route('reports.index') }}',
            data: (d) => {
                d.type = 'pribadi';
                d.bulan = bulanInput?.value || '';
                d.division_id = divisionInput?.value || '';
            },
        },
        columns: [
            {
                data: 'kode_karyawan',
                name: 'kode_karyawan',
                render: (data) => `<span class="font-mono text-xs font-semibold text-slate-800">${window.escapeHtml(data)}</span>`,
            },
            {
                data: 'name',
                name: 'name',
                render: (data) => `<span class="font-medium text-slate-900">${window.escapeHtml(data)}</span>`,
            },
            {
                data: 'division_name',
                name: 'division_name',
                render: (data) => window.escapeHtml(data),
            },
            { data: 'frekuensi', name: 'frekuensi', searchable: false },
            { data: 'total_durasi_menit', name: 'total_durasi_menit', searchable: false },
            { data: 'jumlah_terlambat', name: 'jumlah_terlambat', searchable: false },
            {
                data: 'kategori',
                name: 'kategori',
                searchable: false,
                render: (data) => categoryBadge(data),
            },
        ],
    });

    const dutyTable = window.initDataTable('#reports-duty-table', {
        ajax: {
            url: '{{ route('reports.index') }}',
            data: (d) => {
                d.type = 'tugas';
                d.bulan = bulanInput?.value || '';
                d.division_id = divisionInput?.value || '';
            },
        },
        columns: [
            {
                data: 'kode_karyawan',
                name: 'kode_karyawan',
                render: (data) => `<span class="font-mono text-xs font-semibold text-slate-800">${window.escapeHtml(data)}</span>`,
            },
            {
                data: 'name',
                name: 'name',
                render: (data) => `<span class="font-medium text-slate-900">${window.escapeHtml(data)}</span>`,
            },
            {
                data: 'division_name',
                name: 'division_name',
                render: (data) => window.escapeHtml(data),
            },
            { data: 'frekuensi', name: 'frekuensi', searchable: false },
            { data: 'total_durasi_menit', name: 'total_durasi_menit', searchable: false },
        ],
    });

    const lateTable = window.initDataTable('#reports-late-table', {
        ajax: {
            url: '{{ route('reports.index') }}',
            data: (d) => {
                d.type = 'terlambat';
                d.bulan = bulanInput?.value || '';
                d.division_id = divisionInput?.value || '';
            },
        },
        columns: [
            { data: 'tanggal', name: 'tanggal' },
            {
                data: 'kode_karyawan',
                name: 'kode_karyawan',
                render: (data) => `<span class="font-mono text-xs font-semibold text-slate-800">${window.escapeHtml(data)}</span>`,
            },
            {
                data: 'name',
                name: 'name',
                render: (data) => `<span class="font-medium text-slate-900">${window.escapeHtml(data)}</span>`,
            },
            {
                data: 'division_name',
                name: 'division_name',
                render: (data) => window.escapeHtml(data),
            },
            {
                data: 'rencana_kembali',
                name: 'rencana_kembali',
                render: (data) => `<span class="font-mono text-xs">${window.escapeHtml(data)}</span>`,
            },
            {
                data: 'aktual_kembali',
                name: 'aktual_kembali',
                render: (data) => `<span class="font-mono text-xs">${window.escapeHtml(data)}</span>`,
            },
            {
                data: 'terlambat_menit',
                name: 'terlambat_menit',
                searchable: false,
                render: (data, type, row) => row.tidak_kembali
                    ? '<span class="inline-flex items-center rounded-full border border-rose-200 bg-rose-50 px-2.5 py-0.5 text-xs font-semibold text-rose-700">Tidak Kembali</span>'
                    : `<span class="inline-flex items-center rounded-full border border-rose-200 bg-rose-50 px-2.5 py-0.5 text-xs font-semibold text-rose-700">${window.escapeHtml(data)} menit</span>`,
            },
            {
                data: 'keterangan',
                name: 'keterangan',
                render: (data) => window.escapeHtml(data),
            },
        ],
    });

    [bulanInput, divisionInput].forEach((el) => {
        el?.addEventListener('change', () => {
            updateExportLinks();
            personalTable?.ajax.reload();
            dutyTable?.ajax.reload();
            lateTable?.ajax.reload();
        });
    });

    window.registerRealtimeTable?.(personalTable);
    window.registerRealtimeTable?.(dutyTable);
    window.registerRealtimeTable?.(lateTable);
</script>
@endpush
