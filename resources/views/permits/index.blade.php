@extends('layouts.app')

@section('title', 'Riwayat Izin Keluar')

@section('content')
    <div
        x-data="{
            returnModalOpen: false,
            returnUrl: '',
            returnTujuan: '',
            rencanaJam: '',
            aktualKeluar: '',
            aktualKembali: '',
            openReturnModal(detail) {
                this.returnUrl = detail.url;
                this.returnTujuan = detail.tujuan;
                this.rencanaJam = `${detail.rencanaKeluar} - ${detail.rencanaKembali}`;
                this.aktualKeluar = detail.defaultKeluar;
                this.aktualKembali = detail.defaultKembali;
                this.returnModalOpen = true;
            }
        }"
        @open-return-modal.window="openReturnModal($event.detail)"
        @keydown.escape.window="returnModalOpen = false"
        class="bg-white border border-slate-200 rounded-2xl shadow-sm p-4 sm:p-6"
    >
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

        {{-- Modal Konfirmasi Kembali dengan efek blur transparan --}}
        <div
            x-show="returnModalOpen"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            style="display: none;"
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-return-title"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-900/40 backdrop-blur-sm"
            @click.self="returnModalOpen = false"
        >
            <div
                x-show="returnModalOpen"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                class="w-full max-w-lg max-h-[90vh] overflow-y-auto bg-surface/95 backdrop-blur-md border border-white/60 rounded-3xl shadow-2xl p-5 sm:p-6"
            >
                <div class="flex items-start justify-between gap-4 mb-4">
                    <div>
                        <h2 id="modal-return-title" class="text-lg sm:text-xl font-extrabold text-gray-900">Konfirmasi Kembali</h2>
                        <p class="text-xs text-gray-600 mt-0.5">
                            <span class="font-semibold" x-text="returnTujuan"></span>
                            &middot; Rencana: <span class="font-mono font-semibold" x-text="rencanaJam"></span>
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="returnModalOpen = false"
                        aria-label="Tutup modal"
                        class="inline-flex h-8 w-8 items-center justify-center rounded-full text-gray-400 hover:bg-gray-100 hover:text-gray-700 transition"
                    >
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form method="POST" :action="returnUrl" class="space-y-4">
                    @csrf
                    @method('PATCH')

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="modal_aktual_keluar" class="block text-[11px] font-bold uppercase tracking-wider text-gray-600 mb-1.5">
                                Waktu Keluar Aktual
                            </label>
                            <input
                                id="modal_aktual_keluar"
                                name="aktual_keluar"
                                type="time"
                                x-model="aktualKeluar"
                                required
                                class="w-full rounded-2xl border border-gray-200 bg-field px-3.5 py-2.5 text-sm text-gray-900 focus:bg-white focus:border-primary-focus focus:outline-none focus:ring-4 focus:ring-primary-focus/15"
                            >
                        </div>

                        <div>
                            <label for="modal_aktual_kembali" class="block text-[11px] font-bold uppercase tracking-wider text-gray-600 mb-1.5">
                                Waktu Kembali Aktual
                            </label>
                            <input
                                id="modal_aktual_kembali"
                                name="aktual_kembali"
                                type="time"
                                x-model="aktualKembali"
                                required
                                class="w-full rounded-2xl border border-gray-200 bg-field px-3.5 py-2.5 text-sm text-gray-900 focus:bg-white focus:border-primary-focus focus:outline-none focus:ring-4 focus:ring-primary-focus/15"
                            >
                        </div>
                    </div>

                    <div>
                        <label for="modal_keterangan" class="block text-[11px] font-bold uppercase tracking-wider text-gray-600 mb-1.5">
                            Keterangan
                        </label>
                        <textarea
                            id="modal_keterangan"
                            name="keterangan"
                            rows="3"
                            placeholder="Jelaskan alasan jika waktu keluar atau kembali di luar jam rencana (wajib diisi bila terlambat/berbeda)..."
                            class="w-full rounded-2xl border border-gray-200 bg-field px-3.5 py-2.5 text-sm text-gray-900 focus:bg-white focus:border-primary-focus focus:outline-none focus:ring-4 focus:ring-primary-focus/15"
                        >{{ old('keterangan') }}</textarea>
                        @error('keterangan')
                            <p class="mt-1.5 text-xs text-danger">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="pt-2 flex items-center justify-end gap-3">
                        <button
                            type="button"
                            @click="returnModalOpen = false"
                            class="rounded-2xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50 transition"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            class="rounded-2xl bg-gradient-to-r from-primary to-primary-end px-5 py-2.5 text-sm font-bold text-white shadow-sm hover:brightness-105 active:scale-95 transition"
                        >
                            Kirim Konfirmasi Kembali
                        </button>
                    </div>
                </form>
            </div>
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
                render: (data, type, row) => {
                    const detailBtn = `<a href="${window.escapeHtml(row.show_url)}" title="Lihat Detail" aria-label="Lihat Detail" class="inline-flex h-8 w-8 items-center justify-center rounded-xl bg-primary-soft text-primary hover:bg-blue-100 transition">${window.dtActionIcon('eye')}</a>`;

                    if (!row.can_request_return) {
                        return detailBtn;
                    }

                    const returnBtn = `
                        <button
                            type="button"
                            data-return-btn="true"
                            data-url="${window.escapeHtml(row.request_return_url)}"
                            data-tujuan="${window.escapeHtml(row.tujuan)}"
                            data-rencana-keluar="${window.escapeHtml(row.rencana_keluar_hhmm)}"
                            data-rencana-kembali="${window.escapeHtml(row.rencana_kembali_hhmm)}"
                            data-default-keluar="${window.escapeHtml(row.default_aktual_keluar)}"
                            data-default-kembali="${window.escapeHtml(row.default_aktual_kembali)}"
                            title="Kembali"
                            class="inline-flex h-8 items-center gap-1 rounded-xl bg-amber-100 px-2.5 text-xs font-bold text-gray-900 hover:bg-amber-200 transition"
                        >
                            ${window.dtActionIcon('in')}
                            <span>Kembali</span>
                        </button>
                    `;

                    return `<div class="flex items-center gap-2">${detailBtn}${returnBtn}</div>`;
                },
            },
        ],
    });

    document.getElementById('permits-table')?.addEventListener('click', (event) => {
        const button = event.target.closest('[data-return-btn="true"]');
        if (!button) {
            return;
        }

        window.dispatchEvent(new CustomEvent('open-return-modal', {
            detail: {
                url: button.dataset.url,
                tujuan: button.dataset.tujuan,
                rencanaKeluar: button.dataset.rencanaKeluar,
                rencanaKembali: button.dataset.rencanaKembali,
                defaultKeluar: button.dataset.defaultKeluar,
                defaultKembali: button.dataset.defaultKembali,
            },
        }));
    });

    ['filter-tanggal-mulai', 'filter-tanggal-selesai', 'filter-jenis', 'filter-status', 'filter-division'].forEach((id) => {
        document.getElementById(id)?.addEventListener('change', () => table?.ajax.reload());
    });

    window.registerRealtimeTable?.(table);
</script>
@endpush
