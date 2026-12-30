@extends('layouts.app')

@section('title', 'Batas Penilaian')

@section('content')
    <x-admin-tabs />

    <div class="max-w-lg bg-white border border-slate-200 rounded-2xl shadow-sm p-5 sm:p-6">
        <div class="mb-6">
            <h1 class="text-lg sm:text-xl font-bold text-slate-900">Pengaturan Batas Penilaian</h1>
            <p class="text-sm text-slate-600 mt-1">
                Digunakan sebagai acuan penilaian bulanan izin keluar pribadi yang selesai.
            </p>
        </div>

        <form method="POST" action="{{ route('admin.assessment-settings.update') }}" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label for="batas_frekuensi" class="block text-sm font-medium text-slate-700 mb-1">
                    Batas Frekuensi per Bulan (kali)
                </label>
                <input
                    id="batas_frekuensi"
                    name="batas_frekuensi"
                    type="number"
                    min="1"
                    value="{{ old('batas_frekuensi', $setting->batas_frekuensi) }}"
                    required
                    class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20"
                >
                @error('batas_frekuensi')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="batas_durasi_menit" class="block text-sm font-medium text-slate-700 mb-1">
                    Batas Total Durasi per Bulan (menit)
                </label>
                <input
                    id="batas_durasi_menit"
                    name="batas_durasi_menit"
                    type="number"
                    min="1"
                    value="{{ old('batas_durasi_menit', $setting->batas_durasi_menit) }}"
                    required
                    class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20"
                >
                @error('batas_durasi_menit')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="toleransi_menit" class="block text-sm font-medium text-slate-700 mb-1">
                    Toleransi Keterlambatan (menit)
                </label>
                <input
                    id="toleransi_menit"
                    name="toleransi_menit"
                    type="number"
                    min="0"
                    value="{{ old('toleransi_menit', $setting->toleransi_menit) }}"
                    required
                    class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20"
                >
                @error('toleransi_menit')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="batas_terlambat" class="block text-sm font-medium text-slate-700 mb-1">
                    Batas Terlambat Kembali per Bulan (kali)
                </label>
                <input
                    id="batas_terlambat"
                    name="batas_terlambat"
                    type="number"
                    min="0"
                    value="{{ old('batas_terlambat', $setting->batas_terlambat) }}"
                    required
                    class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20"
                >
                @error('batas_terlambat')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <button
                type="submit"
                class="w-full rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700 transition"
            >
                Simpan Pengaturan
            </button>
        </form>
    </div>
@endsection
