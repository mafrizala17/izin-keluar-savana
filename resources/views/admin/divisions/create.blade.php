@extends('layouts.app')

@section('title', 'Tambah Divisi')

@section('content')
    <x-admin-tabs />

    <div class="max-w-lg bg-white border border-slate-200 rounded-2xl shadow-sm p-5 sm:p-6">
        <div class="flex items-center justify-between gap-4 mb-6">
            <h1 class="text-lg sm:text-xl font-bold text-slate-900">Tambah Divisi</h1>
            <a href="{{ route('admin.divisions.index') }}" class="text-sm font-medium text-slate-600 hover:text-slate-900">
                Kembali
            </a>
        </div>

        <form method="POST" action="{{ route('admin.divisions.store') }}" class="space-y-4">
            @csrf

            <div>
                <label for="nama" class="block text-sm font-medium text-slate-700 mb-1">
                    Nama Divisi
                </label>
                <input
                    id="nama"
                    name="nama"
                    type="text"
                    value="{{ old('nama') }}"
                    required
                    class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20"
                >
                @error('nama')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="head_id" class="block text-sm font-medium text-slate-700 mb-1">
                    Kepala Divisi (Opsional)
                </label>
                <select
                    id="head_id"
                    name="head_id"
                    class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 bg-white focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20"
                >
                    <option value="">-- Belum ditentukan --</option>
                    @foreach ($heads as $head)
                        <option value="{{ $head->id }}" @selected(old('head_id') == $head->id)>
                            {{ $head->name }} ({{ $head->kode_karyawan }})
                        </option>
                    @endforeach
                </select>
                @error('head_id')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <button
                type="submit"
                class="w-full rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700 transition"
            >
                Simpan Divisi
            </button>
        </form>
    </div>
@endsection
