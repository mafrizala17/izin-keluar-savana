@extends('layouts.app')

@section('title', 'Master Data Pengguna')

@section('content')
    <x-admin-tabs />

    <div
        x-data="{ createModalOpen: @js($errors->any()) }"
        @keydown.escape.window="createModalOpen = false"
        class="bg-surface border border-gray-200 rounded-2xl shadow-sm p-4 sm:p-6"
    >
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">
            <div>
                <h1 class="text-lg sm:text-xl font-bold text-gray-900">Daftar Pengguna</h1>
                <p class="text-sm text-gray-600">Kelola akun karyawan, peran, divisi, dan status aktif.</p>
            </div>
            <button
                type="button"
                @click="createModalOpen = true"
                class="inline-flex items-center justify-center rounded-full bg-gradient-to-r from-primary to-primary-end px-5 py-2.5 text-sm font-bold text-white shadow-sm hover:brightness-105 active:scale-95 transition shrink-0"
            >
                + Tambah Pengguna
            </button>
        </div>

        <div class="overflow-x-auto">
            <table id="users-table" class="display responsive nowrap w-full text-sm">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Divisi</th>
                        <th>Peran</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
            </table>
        </div>

        {{-- Modal Tambah Pengguna dengan efek blur transparan --}}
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
            aria-labelledby="modal-create-user-title"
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
                        <h2 id="modal-create-user-title" class="text-lg sm:text-xl font-extrabold text-gray-900">Tambah Pengguna</h2>
                        <p class="text-xs text-gray-500 mt-0.5">Kode karyawan akan dibuat otomatis oleh sistem.</p>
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

                <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-4">
                    @csrf

                    <div>
                        <label for="modal_name" class="block text-[11px] font-bold uppercase tracking-wider text-gray-600 mb-1.5">
                            Nama Lengkap
                        </label>
                        <input
                            id="modal_name"
                            name="name"
                            type="text"
                            value="{{ old('name') }}"
                            required
                            class="w-full rounded-2xl border border-gray-200 bg-field px-3.5 py-2.5 text-sm text-gray-900 focus:bg-white focus:border-primary-focus focus:outline-none focus:ring-4 focus:ring-primary-focus/15"
                        >
                        @error('name')
                            <p class="mt-1.5 text-xs text-danger">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="modal_email" class="block text-[11px] font-bold uppercase tracking-wider text-gray-600 mb-1.5">
                            Email
                        </label>
                        <input
                            id="modal_email"
                            name="email"
                            type="email"
                            value="{{ old('email') }}"
                            required
                            class="w-full rounded-2xl border border-gray-200 bg-field px-3.5 py-2.5 text-sm text-gray-900 focus:bg-white focus:border-primary-focus focus:outline-none focus:ring-4 focus:ring-primary-focus/15"
                        >
                        @error('email')
                            <p class="mt-1.5 text-xs text-danger">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="modal_password" class="block text-[11px] font-bold uppercase tracking-wider text-gray-600 mb-1.5">
                            Kata Sandi Awal
                        </label>
                        <input
                            id="modal_password"
                            name="password"
                            type="password"
                            required
                            class="w-full rounded-2xl border border-gray-200 bg-field px-3.5 py-2.5 text-sm text-gray-900 focus:bg-white focus:border-primary-focus focus:outline-none focus:ring-4 focus:ring-primary-focus/15"
                        >
                        @error('password')
                            <p class="mt-1.5 text-xs text-danger">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="modal_role" class="block text-[11px] font-bold uppercase tracking-wider text-gray-600 mb-1.5">
                                Peran
                            </label>
                            <select
                                id="modal_role"
                                name="role"
                                required
                                class="w-full rounded-2xl border border-gray-200 bg-field px-3.5 py-2.5 text-sm text-gray-900 focus:bg-white focus:border-primary-focus focus:outline-none focus:ring-4 focus:ring-primary-focus/15"
                            >
                                @foreach ($roles as $value => $label)
                                    <option value="{{ $value }}" @selected(old('role', 'karyawan') === $value)>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                            @error('role')
                                <p class="mt-1.5 text-xs text-danger">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="modal_division_id" class="block text-[11px] font-bold uppercase tracking-wider text-gray-600 mb-1.5">
                                Divisi (Opsional)
                            </label>
                            <select
                                id="modal_division_id"
                                name="division_id"
                                class="w-full rounded-2xl border border-gray-200 bg-field px-3.5 py-2.5 text-sm text-gray-900 focus:bg-white focus:border-primary-focus focus:outline-none focus:ring-4 focus:ring-primary-focus/15"
                            >
                                <option value="">-- Tanpa divisi --</option>
                                @foreach ($divisions as $division)
                                    <option value="{{ $division->id }}" @selected(old('division_id') == $division->id)>
                                        {{ $division->nama }}
                                    </option>
                                @endforeach
                            </select>
                            @error('division_id')
                                <p class="mt-1.5 text-xs text-danger">{{ $message }}</p>
                            @enderror
                        </div>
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
                            Simpan Pengguna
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

    window.initDataTable('#users-table', {
        ajax: '{{ route('admin.users.index') }}',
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
                data: 'email',
                name: 'email',
                render: (data) => window.escapeHtml(data),
            },
            {
                data: 'division_name',
                name: 'division.nama',
                orderable: false,
                render: (data) => window.escapeHtml(data),
            },
            {
                data: 'role_label',
                name: 'role_label',
                orderable: false,
                searchable: false,
                render: (data) => window.escapeHtml(data),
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
                    let toggleHtml = '';

                    if (row.can_toggle) {
                        const toggleUrl = window.escapeHtml(row.toggle_url);
                        const toggleLabel = row.is_active ? 'Nonaktifkan' : 'Aktifkan';
                        const confirmText = row.is_active
                            ? 'Pengguna yang dinonaktifkan tidak dapat masuk lagi, tetapi riwayat izin tetap tersimpan.'
                            : 'Aktifkan kembali akun pengguna ini?';
                        const btnCls = row.is_active
                            ? 'bg-danger-soft text-danger hover:bg-rose-100'
                            : 'bg-emerald-50 text-success hover:bg-emerald-100';
                        const icon = window.dtActionIcon(row.is_active ? 'deactivate' : 'activate');

                        toggleHtml = `
                            <form method="POST" action="${toggleUrl}" data-confirm="${window.escapeHtml(confirmText)}" data-confirm-title="Konfirmasi Status Pengguna" data-confirm-button="Ya, ${toggleLabel}">
                                <input type="hidden" name="_token" value="${window.escapeHtml(csrfToken)}">
                                <input type="hidden" name="_method" value="PATCH">
                                <button type="submit" title="${toggleLabel}" aria-label="${toggleLabel}" class="inline-flex h-8 w-8 items-center justify-center rounded-xl transition ${btnCls}">${icon}</button>
                            </form>
                        `;
                    }

                    return `
                        <div class="flex items-center gap-2">
                            <a href="${editUrl}" title="Ubah" aria-label="Ubah" class="inline-flex h-8 w-8 items-center justify-center rounded-xl bg-primary-soft text-primary hover:bg-blue-100 transition">${window.dtActionIcon('edit')}</a>
                            ${toggleHtml}
                        </div>
                    `;
                },
            },
        ],
    });
</script>
@endpush
