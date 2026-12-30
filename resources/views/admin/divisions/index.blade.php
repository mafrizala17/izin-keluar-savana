@extends('layouts.app')

@section('title', 'Master Data Divisi')

@section('content')
    <x-admin-tabs />

    <div
        x-data="{ createModalOpen: @js($errors->any()) }"
        @keydown.escape.window="createModalOpen = false"
        class="bg-surface border border-gray-200 rounded-2xl shadow-sm p-4 sm:p-6"
    >
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">
            <div>
                <h1 class="text-lg sm:text-xl font-bold text-gray-900">Daftar Divisi</h1>
                <p class="text-sm text-gray-600">Kelola divisi dan tentukan Kepala Divisinya.</p>
            </div>
            <button
                type="button"
                @click="createModalOpen = true"
                class="inline-flex items-center justify-center rounded-full bg-gradient-to-r from-primary to-primary-end px-5 py-2.5 text-sm font-bold text-white shadow-sm hover:brightness-105 active:scale-95 transition shrink-0"
            >
                + Tambah Divisi
            </button>
        </div>

        <div class="overflow-x-auto">
            <table id="divisions-table" class="display responsive nowrap w-full text-sm">
                <thead>
                    <tr>
                        <th>Nama Divisi</th>
                        <th>Kepala Divisi</th>
                        <th>Jumlah Anggota</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
            </table>
        </div>

        {{-- Modal Tambah Divisi dengan efek blur transparan --}}
        <div
            x-show="createModalOpen"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            style="display: none;"
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-create-division-title"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-900/40 backdrop-blur-sm"
            @click.self="createModalOpen = false"
        >
            <div
                x-show="createModalOpen"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                class="w-full max-w-lg max-h-[90vh] overflow-y-auto bg-surface/95 backdrop-blur-md border border-white/60 rounded-3xl shadow-2xl p-5 sm:p-6"
            >
                <div class="flex items-start justify-between gap-4 mb-5">
                    <div>
                        <h2 id="modal-create-division-title" class="text-lg sm:text-xl font-extrabold text-gray-900">Tambah Divisi</h2>
                        <p class="text-xs text-gray-500 mt-0.5">Tambahkan divisi baru beserta Kepala Divisinya.</p>
                    </div>
                    <button
                        type="button"
                        @click="createModalOpen = false"
                        aria-label="Tutup modal"
                        class="inline-flex h-8 w-8 items-center justify-center rounded-full text-gray-400 hover:bg-gray-100 hover:text-gray-700 transition"
                    >
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form method="POST" action="{{ route('admin.divisions.store') }}" class="space-y-4">
                    @csrf

                    <div>
                        <label for="modal_division_nama" class="block text-[11px] font-bold uppercase tracking-wider text-gray-600 mb-1.5">
                            Nama Divisi
                        </label>
                        <input
                            id="modal_division_nama"
                            name="nama"
                            type="text"
                            value="{{ old('nama') }}"
                            required
                            class="w-full rounded-2xl border border-gray-200 bg-field px-3.5 py-2.5 text-sm text-gray-900 focus:bg-white focus:border-primary-focus focus:outline-none focus:ring-4 focus:ring-primary-focus/15"
                        >
                        @error('nama')
                            <p class="mt-1.5 text-xs text-danger">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="modal_division_head_id" class="block text-[11px] font-bold uppercase tracking-wider text-gray-600 mb-1.5">
                            Kepala Divisi (Opsional)
                        </label>
                        <select
                            id="modal_division_head_id"
                            name="head_id"
                            class="w-full rounded-2xl border border-gray-200 bg-field px-3.5 py-2.5 text-sm text-gray-900 focus:bg-white focus:border-primary-focus focus:outline-none focus:ring-4 focus:ring-primary-focus/15"
                        >
                            <option value="">-- Belum ditentukan --</option>
                            @foreach ($heads as $head)
                                <option value="{{ $head->id }}" @selected(old('head_id') == $head->id)>
                                    {{ $head->name }} ({{ $head->kode_karyawan }})
                                </option>
                            @endforeach
                        </select>
                        @error('head_id')
                            <p class="mt-1.5 text-xs text-danger">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="pt-2 flex items-center justify-end gap-3">
                        <button
                            type="button"
                            @click="createModalOpen = false"
                            class="rounded-2xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50 transition"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            class="rounded-2xl bg-gradient-to-r from-primary to-primary-end px-5 py-2.5 text-sm font-bold text-white shadow-sm hover:brightness-105 active:scale-95 transition"
                        >
                            Simpan Divisi
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script type="module">
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

    window.initDataTable('#divisions-table', {
        ajax: '{{ route('admin.divisions.index') }}',
        columns: [
            {
                data: 'nama',
                name: 'nama',
                render: (data) => `<span class="font-medium text-slate-900">${window.escapeHtml(data)}</span>`,
            },
            {
                data: 'head_name',
                name: 'head.name',
                orderable: false,
                render: (data) => window.escapeHtml(data),
            },
            {
                data: 'users_count',
                name: 'users_count',
                searchable: false,
            },
            {
                data: 'status_label',
                name: 'is_active',
                render: (data, type, row) => {
                    const cls = row.is_active
                        ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                        : 'bg-slate-100 text-slate-600 border-slate-200';
                    return `<span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium ${cls}">${window.escapeHtml(data)}</span>`;
                },
            },
            {
                data: null,
                orderable: false,
                searchable: false,
                render: (data, type, row) => {
                    const editUrl = window.escapeHtml(row.edit_url);
                    const toggleUrl = window.escapeHtml(row.toggle_url);
                    const toggleLabel = row.is_active ? 'Nonaktifkan' : 'Aktifkan';
                    const confirmText = row.is_active
                        ? 'Divisi yang dinonaktifkan tetap tersimpan di riwayat izin.'
                        : 'Aktifkan kembali divisi ini?';
                    const btnCls = row.is_active
                        ? 'bg-danger-soft text-danger hover:bg-rose-100'
                        : 'bg-emerald-50 text-success hover:bg-emerald-100';
                    const icon = window.dtActionIcon(row.is_active ? 'deactivate' : 'activate');

                    return `
                        <div class="flex items-center gap-2">
                            <a href="${editUrl}" title="Ubah" aria-label="Ubah" class="inline-flex h-8 w-8 items-center justify-center rounded-xl bg-primary-soft text-primary hover:bg-blue-100 transition">${window.dtActionIcon('edit')}</a>
                            <form method="POST" action="${toggleUrl}" data-confirm="${window.escapeHtml(confirmText)}" data-confirm-title="Konfirmasi Status Divisi" data-confirm-button="Ya, ${toggleLabel}">
                                <input type="hidden" name="_token" value="${window.escapeHtml(csrfToken)}">
                                <input type="hidden" name="_method" value="PATCH">
                                <button type="submit" title="${toggleLabel}" aria-label="${toggleLabel}" class="inline-flex h-8 w-8 items-center justify-center rounded-xl transition ${btnCls}">${icon}</button>
                            </form>
                        </div>
                    `;
                },
            },
        ],
    });
</script>
@endpush
