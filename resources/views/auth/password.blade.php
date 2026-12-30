@extends('layouts.app')

@section('title', 'Profil & Kata Sandi')

@section('content')
    @php
        $roleLabels = [
            'karyawan' => 'Karyawan',
            'kepala_divisi' => 'Kepala Divisi',
            'hrd' => 'HRD',
            'admin' => 'Admin',
        ];
        $roleName = $user->roles->first()?->name;
        $roleLabel = $roleLabels[$roleName ?? ''] ?? '-';
        $initials = collect(explode(' ', trim($user->name)))
            ->filter()
            ->take(2)
            ->map(fn (string $part): string => strtoupper(substr($part, 0, 1)))
            ->implode('');
    @endphp

    <div class="max-w-5xl space-y-6">
        <div class="bg-surface border border-gray-200 rounded-2xl shadow-sm p-5 sm:p-6">
            <p class="text-[11px] font-bold uppercase tracking-wider text-primary">Akun Saya</p>
            <h1 class="text-xl sm:text-2xl font-extrabold text-gray-900 mt-1">Profil Pengguna</h1>
            <p class="text-sm text-gray-600 mt-1">
                Kelola foto profil, informasi pribadi, informasi pekerjaan, dan kata sandi akun Anda.
            </p>
        </div>

        @if (session('status'))
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
            {{-- Form Profil: Profile Image, Personal Information, Work Information --}}
            <form
                method="POST"
                action="{{ route('profile.update') }}"
                enctype="multipart/form-data"
                class="lg:col-span-2 space-y-6"
            >
                @csrf
                @method('PUT')

                {{-- 1. Profile Image --}}
                <section
                    x-data="{
                        previewUrl: @js($user->avatarUrl()),
                        onFileChange(event) {
                            const file = event.target.files?.[0];
                            if (!file) {
                                return;
                            }
                            this.previewUrl = URL.createObjectURL(file);
                        }
                    }"
                    class="bg-surface border border-gray-200 rounded-2xl shadow-sm p-5 sm:p-6"
                >
                    <h2 class="text-base font-bold text-gray-900">Foto Profil</h2>
                    <p class="text-xs text-gray-500 mt-0.5 mb-4">Format JPG, PNG, atau WebP maksimal 2 MB.</p>

                    <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                        <div class="shrink-0">
                            <template x-if="previewUrl">
                                <img
                                    :src="previewUrl"
                                    alt="Foto profil {{ $user->name }}"
                                    class="h-20 w-20 rounded-2xl object-cover border border-gray-200 shadow-sm"
                                >
                            </template>
                            <template x-if="!previewUrl">
                                <div class="h-20 w-20 rounded-2xl bg-primary-soft text-primary flex items-center justify-center text-xl font-extrabold border border-blue-100">
                                    {{ $initials ?: 'U' }}
                                </div>
                            </template>
                        </div>

                        <div class="flex-1 min-w-0">
                            <label for="avatar" class="block text-[11px] font-bold uppercase tracking-wider text-gray-600 mb-1.5">
                                Unggah Foto Baru
                            </label>
                            <input
                                id="avatar"
                                name="avatar"
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                @change="onFileChange($event)"
                                class="block w-full text-sm text-gray-600 file:mr-3 file:rounded-xl file:border-0 file:bg-primary-soft file:px-4 file:py-2 file:text-xs file:font-bold file:text-primary hover:file:bg-blue-100 transition"
                            >
                            @error('avatar')
                                <p class="mt-1.5 text-xs text-danger">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </section>

                {{-- 2. Personal Information --}}
                <section class="bg-surface border border-gray-200 rounded-2xl shadow-sm p-5 sm:p-6 space-y-4">
                    <div>
                        <h2 class="text-base font-bold text-gray-900">Informasi Pribadi</h2>
                        <p class="text-xs text-gray-500 mt-0.5">Data identitas dan kontak pribadi Anda.</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="name" class="block text-[11px] font-bold uppercase tracking-wider text-gray-600 mb-1.5">
                                Nama Lengkap
                            </label>
                            <input
                                id="name"
                                name="name"
                                type="text"
                                value="{{ old('name', $user->name) }}"
                                required
                                class="w-full rounded-2xl border border-gray-200 bg-field px-3.5 py-2.5 text-sm text-gray-900 focus:bg-white focus:border-primary-focus focus:outline-none focus:ring-4 focus:ring-primary-focus/15"
                            >
                            @error('name')
                                <p class="mt-1.5 text-xs text-danger">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="email" class="block text-[11px] font-bold uppercase tracking-wider text-gray-600 mb-1.5">
                                Email
                            </label>
                            <input
                                id="email"
                                name="email"
                                type="email"
                                value="{{ old('email', $user->email) }}"
                                required
                                class="w-full rounded-2xl border border-gray-200 bg-field px-3.5 py-2.5 text-sm text-gray-900 focus:bg-white focus:border-primary-focus focus:outline-none focus:ring-4 focus:ring-primary-focus/15"
                            >
                            @error('email')
                                <p class="mt-1.5 text-xs text-danger">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label for="phone" class="block text-[11px] font-bold uppercase tracking-wider text-gray-600 mb-1.5">
                            No. Telepon / WhatsApp
                        </label>
                        <input
                            id="phone"
                            name="phone"
                            type="text"
                            value="{{ old('phone', $user->phone) }}"
                            placeholder="08xxxxxxxxxx"
                            class="w-full rounded-2xl border border-gray-200 bg-field px-3.5 py-2.5 text-sm text-gray-900 focus:bg-white focus:border-primary-focus focus:outline-none focus:ring-4 focus:ring-primary-focus/15"
                        >
                        @error('phone')
                            <p class="mt-1.5 text-xs text-danger">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="address" class="block text-[11px] font-bold uppercase tracking-wider text-gray-600 mb-1.5">
                            Alamat
                        </label>
                        <textarea
                            id="address"
                            name="address"
                            rows="2"
                            placeholder="Masukkan alamat tempat tinggal"
                            class="w-full rounded-2xl border border-gray-200 bg-field px-3.5 py-2.5 text-sm text-gray-900 focus:bg-white focus:border-primary-focus focus:outline-none focus:ring-4 focus:ring-primary-focus/15"
                        >{{ old('address', $user->address) }}</textarea>
                        @error('address')
                            <p class="mt-1.5 text-xs text-danger">{{ $message }}</p>
                        @enderror
                    </div>
                </section>

                {{-- 3. Work Information --}}
                <section class="bg-surface border border-gray-200 rounded-2xl shadow-sm p-5 sm:p-6 space-y-4">
                    <div>
                        <h2 class="text-base font-bold text-gray-900">Informasi Pekerjaan</h2>
                        <p class="text-xs text-gray-500 mt-0.5">Kode karyawan, divisi, dan peran dikelola oleh Admin.</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="work_kode_karyawan" class="block text-[11px] font-bold uppercase tracking-wider text-gray-600 mb-1.5">
                                Kode Karyawan
                            </label>
                            <input
                                id="work_kode_karyawan"
                                type="text"
                                value="{{ $user->kode_karyawan }}"
                                disabled
                                class="w-full rounded-2xl border border-gray-200 bg-gray-100 px-3.5 py-2.5 text-sm font-mono text-gray-600"
                            >
                        </div>

                        <div>
                            <label for="work_division" class="block text-[11px] font-bold uppercase tracking-wider text-gray-600 mb-1.5">
                                Divisi
                            </label>
                            <input
                                id="work_division"
                                type="text"
                                value="{{ $user->division?->nama ?? '-' }}"
                                disabled
                                class="w-full rounded-2xl border border-gray-200 bg-gray-100 px-3.5 py-2.5 text-sm text-gray-600"
                            >
                        </div>

                        <div>
                            <label for="work_role" class="block text-[11px] font-bold uppercase tracking-wider text-gray-600 mb-1.5">
                                Peran Sistem
                            </label>
                            <input
                                id="work_role"
                                type="text"
                                value="{{ $roleLabel }}"
                                disabled
                                class="w-full rounded-2xl border border-gray-200 bg-gray-100 px-3.5 py-2.5 text-sm text-gray-600"
                            >
                        </div>

                        <div>
                            <label for="job_title" class="block text-[11px] font-bold uppercase tracking-wider text-gray-600 mb-1.5">
                                Jabatan
                            </label>
                            <input
                                id="job_title"
                                name="job_title"
                                type="text"
                                value="{{ old('job_title', $user->job_title) }}"
                                placeholder="Contoh: Staff Operasional"
                                class="w-full rounded-2xl border border-gray-200 bg-field px-3.5 py-2.5 text-sm text-gray-900 focus:bg-white focus:border-primary-focus focus:outline-none focus:ring-4 focus:ring-primary-focus/15"
                            >
                            @error('job_title')
                                <p class="mt-1.5 text-xs text-danger">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="pt-2 flex justify-end">
                        <button
                            type="submit"
                            class="rounded-2xl bg-gradient-to-r from-primary to-primary-end px-6 py-2.5 text-sm font-bold text-white shadow-sm hover:brightness-105 active:scale-95 transition"
                        >
                            Simpan Profil
                        </button>
                    </div>
                </section>
            </form>

            {{-- 4. Change Password --}}
            <section class="bg-surface border border-gray-200 rounded-2xl shadow-sm p-5 sm:p-6">
                <div class="mb-5">
                    <h2 class="text-base font-bold text-gray-900">Ganti Kata Sandi</h2>
                    <p class="text-xs text-gray-500 mt-0.5">Perbarui kata sandi akun Anda secara berkala.</p>
                </div>

                <form method="POST" action="{{ route('profile.update') }}" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="current_password" class="block text-[11px] font-bold uppercase tracking-wider text-gray-600 mb-1.5">
                            Kata Sandi Saat Ini
                        </label>
                        <input
                            id="current_password"
                            name="current_password"
                            type="password"
                            required
                            autocomplete="current-password"
                            class="w-full rounded-2xl border border-gray-200 bg-field px-3.5 py-2.5 text-sm text-gray-900 focus:bg-white focus:border-primary-focus focus:outline-none focus:ring-4 focus:ring-primary-focus/15"
                        >
                        @error('current_password')
                            <p class="mt-1.5 text-xs text-danger">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password" class="block text-[11px] font-bold uppercase tracking-wider text-gray-600 mb-1.5">
                            Kata Sandi Baru
                        </label>
                        <input
                            id="password"
                            name="password"
                            type="password"
                            required
                            autocomplete="new-password"
                            class="w-full rounded-2xl border border-gray-200 bg-field px-3.5 py-2.5 text-sm text-gray-900 focus:bg-white focus:border-primary-focus focus:outline-none focus:ring-4 focus:ring-primary-focus/15"
                        >
                        @error('password')
                            <p class="mt-1.5 text-xs text-danger">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-[11px] font-bold uppercase tracking-wider text-gray-600 mb-1.5">
                            Konfirmasi Kata Sandi Baru
                        </label>
                        <input
                            id="password_confirmation"
                            name="password_confirmation"
                            type="password"
                            required
                            autocomplete="new-password"
                            class="w-full rounded-2xl border border-gray-200 bg-field px-3.5 py-2.5 text-sm text-gray-900 focus:bg-white focus:border-primary-focus focus:outline-none focus:ring-4 focus:ring-primary-focus/15"
                        >
                    </div>

                    <button
                        type="submit"
                        class="w-full rounded-2xl bg-gray-900 px-4 py-2.5 text-sm font-bold text-white hover:bg-gray-800 active:scale-95 transition"
                    >
                        Simpan Kata Sandi
                    </button>
                </form>
            </section>
        </div>
    </div>
@endsection
