@extends('layouts.app')

@section('title', 'Ubah Pengguna')

@section('content')
    <x-admin-tabs />

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-5 sm:p-6">
            <div class="flex items-center justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-lg sm:text-xl font-bold text-slate-900">Ubah Pengguna</h1>
                    <p class="text-xs text-slate-500 mt-0.5">Kode Karyawan: <span class="font-mono font-semibold text-slate-800">{{ $user->kode_karyawan }}</span></p>
                </div>
                <a href="{{ route('admin.users.index') }}" class="text-sm font-medium text-slate-600 hover:text-slate-900">
                    Kembali
                </a>
            </div>

            <form method="POST" action="{{ route('admin.users.update', $user) }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="kode_karyawan_display" class="block text-sm font-medium text-slate-700 mb-1">
                        Kode Karyawan
                    </label>
                    <input
                        id="kode_karyawan_display"
                        type="text"
                        value="{{ $user->kode_karyawan }}"
                        disabled
                        class="w-full rounded-lg border border-slate-200 bg-slate-100 px-3.5 py-2.5 text-sm font-mono text-slate-600"
                    >
                </div>

                <div>
                    <label for="name" class="block text-sm font-medium text-slate-700 mb-1">
                        Nama Lengkap
                    </label>
                    <input
                        id="name"
                        name="name"
                        type="text"
                        value="{{ old('name', $user->name) }}"
                        required
                        class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20"
                    >
                    @error('name')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="email" class="block text-sm font-medium text-slate-700 mb-1">
                        Email
                    </label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email', $user->email) }}"
                        required
                        class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20"
                    >
                    @error('email')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="role" class="block text-sm font-medium text-slate-700 mb-1">
                        Peran
                    </label>
                    <select
                        id="role"
                        name="role"
                        required
                        class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 bg-white focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20"
                    >
                        @foreach ($roles as $value => $label)
                            <option value="{{ $value }}" @selected(old('role', $currentRole) === $value)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                    @error('role')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="division_id" class="block text-sm font-medium text-slate-700 mb-1">
                        Divisi (Opsional)
                    </label>
                    <select
                        id="division_id"
                        name="division_id"
                        class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 bg-white focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20"
                    >
                        <option value="">-- Tanpa divisi --</option>
                        @foreach ($divisions as $division)
                            <option value="{{ $division->id }}" @selected(old('division_id', $user->division_id) == $division->id)>
                                {{ $division->nama }}{{ $division->is_active ? '' : ' (Nonaktif)' }}
                            </option>
                        @endforeach
                    </select>
                    @error('division_id')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                @if ($user->id !== auth()->id())
                    <div>
                        <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                            <input type="hidden" name="is_active" value="0">
                            <input
                                type="checkbox"
                                name="is_active"
                                value="1"
                                @checked(old('is_active', $user->is_active))
                                class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-600"
                            >
                            <span>Akun aktif</span>
                        </label>
                    </div>
                @endif

                <button
                    type="submit"
                    class="w-full rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700 transition"
                >
                    Simpan Perubahan
                </button>
            </form>
        </div>

        <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-5 sm:p-6 self-start">
            <h2 class="text-lg font-bold text-slate-900 mb-1">Reset Kata Sandi</h2>
            <p class="text-sm text-slate-600 mb-5">Tetapkan kata sandi baru untuk pengguna ini.</p>

            <form method="POST" action="{{ route('admin.users.reset-password', $user) }}" class="space-y-4">
                @csrf
                @method('PATCH')

                <div>
                    <label for="reset_password" class="block text-sm font-medium text-slate-700 mb-1">
                        Kata Sandi Baru
                    </label>
                    <input
                        id="reset_password"
                        name="password"
                        type="password"
                        required
                        class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20"
                    >
                    @error('password')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="reset_password_confirmation" class="block text-sm font-medium text-slate-700 mb-1">
                        Konfirmasi Kata Sandi Baru
                    </label>
                    <input
                        id="reset_password_confirmation"
                        name="password_confirmation"
                        type="password"
                        required
                        class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20"
                    >
                </div>

                <button
                    type="submit"
                    class="w-full rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-800 transition"
                >
                    Reset Kata Sandi
                </button>
            </form>
        </div>
    </div>
@endsection
