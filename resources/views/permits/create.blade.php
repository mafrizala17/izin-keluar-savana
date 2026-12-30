@extends('layouts.app')

@section('title', 'Ajukan Izin Keluar')

@section('content')
    <div class="max-w-lg bg-white border border-slate-200 rounded-2xl shadow-sm p-5 sm:p-6">
        <div class="flex items-center justify-between gap-4 mb-6">
            <div>
                <h1 class="text-lg sm:text-xl font-bold text-slate-900">Ajukan Izin Keluar</h1>
                <p class="text-sm text-slate-600 mt-0.5">Isi rencana keluar Anda dengan lengkap.</p>
            </div>
            <a href="{{ route('permits.index') }}" class="text-sm font-medium text-slate-600 hover:text-slate-900">
                Kembali
            </a>
        </div>

        <form
            method="POST"
            action="{{ route('permits.store') }}"
            data-confirm="Pastikan tanggal, jam rencana, dan tujuan sudah benar sebelum mengirim."
            data-confirm-title="Kirim Pengajuan Izin"
            data-confirm-button="Ya, ajukan"
            class="space-y-4"
        >
            @csrf

            <div>
                <label for="jenis" class="block text-sm font-medium text-slate-700 mb-1">Jenis Izin</label>
                <select
                    id="jenis"
                    name="jenis"
                    required
                    class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 bg-white focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20"
                >
                    @foreach ($permitTypes as $type)
                        <option value="{{ $type->value }}" @selected(old('jenis', 'pribadi') === $type->value)>
                            {{ $type->label() }}
                        </option>
                    @endforeach
                </select>
                @error('jenis')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="tanggal" class="block text-sm font-medium text-slate-700 mb-1">Tanggal</label>
                <input
                    id="tanggal"
                    name="tanggal"
                    type="date"
                    value="{{ old('tanggal', now()->toDateString()) }}"
                    min="{{ now()->toDateString() }}"
                    required
                    class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20"
                >
                @error('tanggal')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="rencana_keluar" class="block text-sm font-medium text-slate-700 mb-1">Rencana Jam Keluar</label>
                    <input
                        id="rencana_keluar"
                        name="rencana_keluar"
                        type="time"
                        value="{{ old('rencana_keluar') }}"
                        required
                        class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20"
                    >
                    @error('rencana_keluar')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="rencana_kembali" class="block text-sm font-medium text-slate-700 mb-1">Rencana Jam Kembali</label>
                    <input
                        id="rencana_kembali"
                        name="rencana_kembali"
                        type="time"
                        value="{{ old('rencana_kembali') }}"
                        required
                        class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20"
                    >
                    @error('rencana_kembali')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <label for="tujuan" class="block text-sm font-medium text-slate-700 mb-1">Tujuan</label>
                <input
                    id="tujuan"
                    name="tujuan"
                    type="text"
                    value="{{ old('tujuan') }}"
                    required
                    placeholder="Contoh: Bank BCA / Klien PT Maju"
                    class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20"
                >
                @error('tujuan')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="alasan" class="block text-sm font-medium text-slate-700 mb-1">Alasan</label>
                <textarea
                    id="alasan"
                    name="alasan"
                    rows="3"
                    required
                    class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20"
                >{{ old('alasan') }}</textarea>
                @error('alasan')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <button
                type="submit"
                class="w-full rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700 transition"
            >
                Ajukan Izin Keluar
            </button>
        </form>
    </div>
@endsection
