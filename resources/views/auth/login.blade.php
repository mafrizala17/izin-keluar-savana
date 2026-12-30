<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk - Sistem Izin Keluar Digital Savana</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-page text-gray-900 antialiased">
    <div class="min-h-screen grid lg:grid-cols-12">
        {{-- Panel kiri: Hero Savana (2/3 layar desktop) --}}
        <section class="hidden lg:flex lg:col-span-8 relative overflow-hidden bg-hero text-white flex-col justify-between p-12">
            <div class="absolute inset-0 bg-gradient-to-br from-primary/90 via-hero/95 to-primary-end/95"></div>
            <div class="absolute -top-24 -right-24 h-96 w-96 rounded-full bg-white/10 blur-3xl"></div>
            <div class="absolute -bottom-32 -left-20 h-96 w-96 rounded-full bg-primary-light/20 blur-3xl"></div>

            <div class="relative z-10">
                <div class="inline-flex items-center gap-3 rounded-2xl bg-white/10 border border-white/20 px-4 py-2 backdrop-blur-sm">
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-xl bg-brand-logo text-sm font-extrabold text-white">
                        S
                    </span>
                    <span class="text-sm font-bold tracking-wide">SAVANA</span>
                </div>
            </div>

            <div class="relative z-10 max-w-lg rounded-3xl bg-white/15 border border-white/25 backdrop-blur-md p-8 shadow-xl">
                <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-primary-light">
                    SISTEM IZIN KELUAR DIGITAL
                </p>
                <h1 class="mt-3 text-3xl font-black leading-snug text-white">
                    Akses Izin Keluar <span class="italic text-primary-light">Tercatat dan Transparan.</span>
                </h1>
                <p class="mt-3 text-sm text-blue-50/90 leading-relaxed">
                    Mempermudah Monitoring Izin dan Rekap Izin karyawan secara mudah.
                </p>
            </div>
        </section>

        {{-- Panel kanan: Form masuk (1/3 layar desktop, penuh di mobile) --}}
        <main class="lg:col-span-4 bg-surface flex items-center justify-center p-6 sm:p-10">
            <div data-motion="enter" class="w-full max-w-[384px]">
                <div class="mb-8 text-center lg:text-left">
                    <div class="inline-flex items-center gap-3 rounded-2xl bg-primary-soft px-3.5 py-2.5 mb-5">
                        <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-brand-logo text-base font-extrabold text-white shadow-sm">
                            S
                        </span>
                        <span class="text-base font-extrabold tracking-tight text-brand-logo">Savana</span>
                    </div>

                    <h2 class="text-2xl font-extrabold text-gray-900">Selamat Datang</h2>
                    <p class="mt-1 text-xs font-bold uppercase tracking-widest text-gray-500">
                        Silahkan masuk ke akun anda
                    </p>
                </div>

                <form method="POST" action="{{ route('login') }}" class="space-y-5">
                    @csrf

                    <div>
                        <label for="login" class="block text-[11px] font-bold uppercase tracking-wider text-gray-600 mb-2">
                            Email atau Kode Karyawan
                        </label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-gray-400">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.5 20.25a7.5 7.5 0 0115 0" />
                                </svg>
                            </span>
                            <input
                                id="login"
                                name="login"
                                type="text"
                                value="{{ old('login') }}"
                                required
                                autofocus
                                autocomplete="username"
                                placeholder="Masukkan Email atau Kode Karyawan"
                                class="h-[50px] w-full rounded-2xl border {{ $errors->has('login') ? 'border-danger' : 'border-gray-200' }} bg-field pl-11 pr-4 text-sm text-gray-900 placeholder:text-gray-400 focus:bg-white focus:border-primary-focus focus:outline-none focus:ring-4 focus:ring-primary-focus/15 transition"
                            >
                        </div>
                        @error('login')
                            <p class="mt-1.5 text-xs font-medium text-danger">{{ $message }}</p>
                        @enderror
                    </div>

                    <div x-data="{ showPassword: false }">
                        <label for="password" class="block text-[11px] font-bold uppercase tracking-wider text-gray-600 mb-2">
                            Kata Sandi
                        </label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-gray-400">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                                </svg>
                            </span>
                            <input
                                id="password"
                                name="password"
                                :type="showPassword ? 'text' : 'password'"
                                required
                                autocomplete="current-password"
                                placeholder="Masukkan kata sandi"
                                class="h-[50px] w-full rounded-2xl border {{ $errors->has('password') ? 'border-danger' : 'border-gray-200' }} bg-field pl-11 pr-12 text-sm text-gray-900 placeholder:text-gray-400 focus:bg-white focus:border-primary-focus focus:outline-none focus:ring-4 focus:ring-primary-focus/15 transition"
                            >
                            <button
                                type="button"
                                @click="showPassword = !showPassword"
                                :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'"
                                class="absolute inset-y-0 right-0 flex items-center pr-4 text-gray-400 hover:text-gray-600 transition"
                            >
                                <svg x-show="!showPassword" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                                <svg x-show="showPassword" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true" style="display: none;">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88" />
                                </svg>
                            </button>
                        </div>
                        @error('password')
                            <p class="mt-1.5 text-xs font-medium text-danger">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex items-center justify-between">
                        <label for="remember" class="inline-flex items-center gap-2 text-sm text-gray-600 cursor-pointer">
                            <input
                                id="remember"
                                name="remember"
                                type="checkbox"
                                value="1"
                                class="rounded border-gray-300 text-primary focus:ring-primary-focus"
                            >
                            <span>Ingat Saya</span>
                        </label>
                    </div>

                    <button
                        type="submit"
                        class="h-[52px] w-full rounded-2xl bg-gradient-to-r from-primary to-primary-end px-6 text-sm font-bold uppercase tracking-wider text-white shadow-lg shadow-primary/25 hover:brightness-105 active:scale-95 focus:outline-none focus:ring-4 focus:ring-primary-focus/30 transition flex items-center justify-center gap-2"
                    >
                        <span>Masuk Sekarang</span>
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                        </svg>
                    </button>
                </form>

                <p class="mt-8 text-center text-xs text-gray-500">
                    &copy; {{ date('Y') }} Savana. Sistem Izin Keluar Digital.
                </p>
            </div>
        </main>
    </div>
</body>
</html>
