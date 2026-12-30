@extends('layouts.app')

@section('title', 'Beranda')
@section('main_padding', 'p-0 sm:p-6')

@section('content')
    <div class="space-y-6">
        {{-- Hero Area --}}
        <section class="relative overflow-hidden bg-hero text-white px-5 pt-6 pb-14 sm:rounded-3xl sm:px-8 sm:pt-8 sm:pb-16 shadow-lg shadow-hero/15">
            <div class="absolute -top-16 -right-16 h-64 w-64 rounded-full bg-white/10 blur-2xl"></div>
            <div class="relative z-10 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-primary-light">Sistem Izin Keluar Savana</p>
                    <h1 class="mt-1 text-2xl font-extrabold tracking-tight">Selamat Datang, {{ auth()->user()->name }}</h1>
                    <p class="mt-1 text-sm text-blue-100">
                        Kode Karyawan: <span class="font-mono font-semibold text-white">{{ auth()->user()->kode_karyawan }}</span>
                    </p>
                </div>

                @can('create', \App\Models\ExitPermit::class)
                    <a
                        href="{{ route('permits.create') }}"
                        class="hidden sm:inline-flex h-10 items-center gap-2 rounded-full bg-brand px-5 text-sm font-bold text-white shadow-md hover:brightness-95 active:scale-95 transition shrink-0"
                    >
                        <span>+ Ajukan Izin</span>
                    </a>
                @endcan
            </div>
        </section>

        {{-- Panel Utama Bertumpuk --}}
        <div class="-mt-10 relative z-20 mx-3 sm:mx-0 bg-surface rounded-3xl shadow-lg shadow-gray-900/5 border border-gray-100 p-4 sm:p-6 space-y-6">
            {{-- Banner Pengumuman --}}
            @if ($summary['role'] === 'hrd' || $summary['role'] === 'kepala_divisi')
                @php
                    $pendingCount = $summary['role'] === 'hrd' ? $summary['pending_hrd'] : $summary['pending_kadiv'];
                @endphp
                <a
                    href="{{ route('approvals.index') }}"
                    class="flex items-center justify-between gap-4 rounded-2xl bg-gradient-to-r from-[#059669] via-[#0D9488] to-[#047857] p-4 sm:p-5 text-white shadow-sm hover:brightness-105 transition"
                >
                    <div class="flex items-center gap-3.5 min-w-0">
                        <span class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-white text-success">
                            <x-nav-icon name="check-badge" class="w-6 h-6" />
                        </span>
                        <div class="min-w-0">
                            <p class="text-sm sm:text-base font-bold truncate">
                                {{ $pendingCount > 0 ? "{$pendingCount} izin menunggu persetujuan" : 'Semua persetujuan telah diproses' }}
                            </p>
                            <p class="text-xs text-emerald-50 truncate">
                                Klik untuk meninjau daftar persetujuan dan tanda tangan digital.
                            </p>
                        </div>
                    </div>
                    <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                    </svg>
                </a>
            @elseif ($summary['role'] === 'admin')
                <a
                    href="{{ route('attendance.index') }}"
                    class="flex items-center justify-between gap-4 rounded-2xl bg-gradient-to-r from-[#059669] via-[#0D9488] to-[#047857] p-4 sm:p-5 text-white shadow-sm hover:brightness-105 transition"
                >
                    <div class="flex items-center gap-3.5 min-w-0">
                        <span class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-white text-success">
                            <x-nav-icon name="clipboard-check" class="w-6 h-6" />
                        </span>
                        <div class="min-w-0">
                            <p class="text-sm sm:text-base font-bold truncate">
                                {{ $summary['active_out'] > 0 ? "{$summary['active_out']} karyawan sedang berada di luar" : 'Pantau catatan jam keluar & kembali' }}
                            </p>
                            <p class="text-xs text-emerald-50 truncate">
                                Buka halaman Catat Jam untuk mencatat realisasi keluar/kembali.
                            </p>
                        </div>
                    </div>
                    <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                    </svg>
                </a>
            @else
                <a
                    href="{{ route('permits.index') }}"
                    class="flex items-center justify-between gap-4 rounded-2xl bg-gradient-to-r from-[#059669] via-[#0D9488] to-[#047857] p-4 sm:p-5 text-white shadow-sm hover:brightness-105 transition"
                >
                    <div class="flex items-center gap-3.5 min-w-0">
                        <span class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-white text-success">
                            <x-nav-icon name="clock" class="w-6 h-6" />
                        </span>
                        <div class="min-w-0">
                            <p class="text-sm sm:text-base font-bold truncate">
                                @if ($summary['latest_permit'])
                                    Izin terakhir: {{ $summary['latest_permit']->status->label() }}
                                @else
                                    Ajukan izin keluar dengan mudah
                                @endif
                            </p>
                            <p class="text-xs text-emerald-50 truncate">
                                Lihat status terbaru dan ajukan konfirmasi kembali dari riwayat izin.
                            </p>
                        </div>
                    </div>
                    <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                    </svg>
                </a>
            @endif

            {{-- Kartu Statistik --}}
            @if ($summary['role'] === 'hrd')
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                    <a href="{{ route('permits.index') }}" class="relative overflow-hidden rounded-2xl bg-info p-4 sm:p-5 text-white shadow-sm hover:brightness-105 transition">
                        <p class="text-2xl font-extrabold">{{ $summary['today_total'] }}</p>
                        <p class="mt-1 text-[11px] font-bold uppercase tracking-wider text-blue-100">Izin Hari Ini</p>
                        <div class="my-3 border-t border-white/25"></div>
                        <p class="text-xs font-semibold italic flex items-center gap-1">LIHAT DETAIL &rarr;</p>
                    </a>
                    <a href="{{ route('approvals.index') }}" class="relative overflow-hidden rounded-2xl bg-warning p-4 sm:p-5 text-gray-900 shadow-sm hover:brightness-95 transition">
                        <p class="text-2xl font-extrabold">{{ $summary['pending_hrd'] }}</p>
                        <p class="mt-1 text-[11px] font-bold uppercase tracking-wider text-gray-800">Menunggu HRD</p>
                        <div class="my-3 border-t border-gray-900/15"></div>
                        <p class="text-xs font-semibold italic flex items-center gap-1">LIHAT DETAIL &rarr;</p>
                    </a>
                    <a href="{{ route('reports.index') }}" class="relative overflow-hidden rounded-2xl bg-success p-4 sm:p-5 text-white shadow-sm hover:brightness-105 transition">
                        <p class="text-2xl font-extrabold">{{ $summary['completed_month'] }}</p>
                        <p class="mt-1 text-[11px] font-bold uppercase tracking-wider text-emerald-100">Selesai Bulan Ini</p>
                        <div class="my-3 border-t border-white/25"></div>
                        <p class="text-xs font-semibold italic flex items-center gap-1">LIHAT DETAIL &rarr;</p>
                    </a>
                    <a href="{{ route('permits.index') }}" class="relative overflow-hidden rounded-2xl bg-primary-end p-4 sm:p-5 text-white shadow-sm hover:brightness-105 transition">
                        <p class="text-2xl font-extrabold">{{ $summary['month_total'] }}</p>
                        <p class="mt-1 text-[11px] font-bold uppercase tracking-wider text-indigo-100">Total Bulan Ini</p>
                        <div class="my-3 border-t border-white/25"></div>
                        <p class="text-xs font-semibold italic flex items-center gap-1">LIHAT DETAIL &rarr;</p>
                    </a>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <div class="bg-surface border border-gray-200 rounded-2xl p-5 shadow-sm">
                        <h2 class="text-sm font-bold text-gray-900 mb-3">Tren Bulanan (6 Bulan Terakhir)</h2>
                        <div class="h-64"><canvas id="chart-monthly-trend"></canvas></div>
                    </div>
                    <div class="bg-surface border border-gray-200 rounded-2xl p-5 shadow-sm">
                        <h2 class="text-sm font-bold text-gray-900 mb-3">Tugas vs Pribadi (Bulan Ini)</h2>
                        <div class="h-64"><canvas id="chart-type-split"></canvas></div>
                    </div>
                    <div class="bg-surface border border-gray-200 rounded-2xl p-5 shadow-sm">
                        <h2 class="text-sm font-bold text-gray-900 mb-3">Izin per Divisi (Bulan Ini)</h2>
                        <div class="h-64"><canvas id="chart-by-division"></canvas></div>
                    </div>
                    <div class="bg-surface border border-gray-200 rounded-2xl p-5 shadow-sm">
                        <h2 class="text-sm font-bold text-gray-900 mb-3">5 Durasi Izin Pribadi Tertinggi (Bulan Ini)</h2>
                        @if (empty($summary['top_durations']))
                            <p class="text-sm text-gray-500">Belum ada izin pribadi yang selesai bulan ini.</p>
                        @else
                            <ul class="divide-y divide-gray-100 text-sm">
                                @foreach ($summary['top_durations'] as $item)
                                    <li class="py-2.5 flex items-center justify-between gap-2">
                                        <div class="min-w-0">
                                            <p class="font-semibold text-gray-900 truncate">{{ $item['name'] }}</p>
                                            <p class="text-xs text-gray-500">{{ $item['division'] }} &middot; {{ $item['tanggal'] }}</p>
                                        </div>
                                        <span class="font-mono text-xs font-bold text-primary shrink-0">{{ $item['durasi_menit'] }} menit</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </div>
            @elseif ($summary['role'] === 'kepala_divisi')
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                    <a href="{{ route('permits.index') }}" class="rounded-2xl bg-info p-4 sm:p-5 text-white shadow-sm">
                        <p class="text-2xl font-extrabold">{{ $summary['today_total'] }}</p>
                        <p class="mt-1 text-[11px] font-bold uppercase tracking-wider text-blue-100">Izin Hari Ini</p>
                        <div class="my-3 border-t border-white/25"></div>
                        <p class="text-xs font-semibold italic">LIHAT DETAIL &rarr;</p>
                    </a>
                    <a href="{{ route('approvals.index') }}" class="rounded-2xl bg-warning p-4 sm:p-5 text-gray-900 shadow-sm">
                        <p class="text-2xl font-extrabold">{{ $summary['pending_kadiv'] }}</p>
                        <p class="mt-1 text-[11px] font-bold uppercase tracking-wider text-gray-800">Menunggu Anda</p>
                        <div class="my-3 border-t border-gray-900/15"></div>
                        <p class="text-xs font-semibold italic">LIHAT DETAIL &rarr;</p>
                    </a>
                    <a href="{{ route('reports.index') }}" class="rounded-2xl bg-success p-4 sm:p-5 text-white shadow-sm">
                        <p class="text-2xl font-extrabold">{{ $summary['completed_month'] }}</p>
                        <p class="mt-1 text-[11px] font-bold uppercase tracking-wider text-emerald-100">Selesai Bulan Ini</p>
                        <div class="my-3 border-t border-white/25"></div>
                        <p class="text-xs font-semibold italic">LIHAT DETAIL &rarr;</p>
                    </a>
                    <a href="{{ route('permits.index') }}" class="rounded-2xl bg-primary-end p-4 sm:p-5 text-white shadow-sm">
                        <p class="text-2xl font-extrabold">{{ $summary['month_total'] }}</p>
                        <p class="mt-1 text-[11px] font-bold uppercase tracking-wider text-indigo-100">Total Divisi</p>
                        <div class="my-3 border-t border-white/25"></div>
                        <p class="text-xs font-semibold italic">LIHAT DETAIL &rarr;</p>
                    </a>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <div class="bg-surface border border-gray-200 rounded-2xl p-5 shadow-sm">
                        <h2 class="text-sm font-bold text-gray-900 mb-3">Tren Izin Divisi</h2>
                        <div class="h-64"><canvas id="chart-monthly-trend"></canvas></div>
                    </div>
                    <div class="bg-surface border border-gray-200 rounded-2xl p-5 shadow-sm">
                        <h2 class="text-sm font-bold text-gray-900 mb-3">Perbandingan Anggota (Bulan Ini)</h2>
                        <div class="h-64"><canvas id="chart-member-comparison"></canvas></div>
                    </div>
                </div>
            @elseif ($summary['role'] === 'admin')
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                    <a href="{{ route('permits.index') }}" class="rounded-2xl bg-info p-4 sm:p-5 text-white shadow-sm">
                        <p class="text-2xl font-extrabold">{{ $summary['today_total'] }}</p>
                        <p class="mt-1 text-[11px] font-bold uppercase tracking-wider text-blue-100">Izin Hari Ini</p>
                        <div class="my-3 border-t border-white/25"></div>
                        <p class="text-xs font-semibold italic">LIHAT DETAIL &rarr;</p>
                    </a>
                    <a href="{{ route('attendance.index') }}" class="rounded-2xl bg-warning p-4 sm:p-5 text-gray-900 shadow-sm">
                        <p class="text-2xl font-extrabold">{{ $summary['active_out'] }}</p>
                        <p class="mt-1 text-[11px] font-bold uppercase tracking-wider text-gray-800">Sedang Keluar</p>
                        <div class="my-3 border-t border-gray-900/15"></div>
                        <p class="text-xs font-semibold italic">LIHAT DETAIL &rarr;</p>
                    </a>
                    <a href="{{ route('admin.users.index') }}" class="rounded-2xl bg-success p-4 sm:p-5 text-white shadow-sm">
                        <p class="text-2xl font-extrabold">{{ $summary['active_users'] }}</p>
                        <p class="mt-1 text-[11px] font-bold uppercase tracking-wider text-emerald-100">Akun Aktif</p>
                        <div class="my-3 border-t border-white/25"></div>
                        <p class="text-xs font-semibold italic">LIHAT DETAIL &rarr;</p>
                    </a>
                    <a href="{{ route('admin.users.index') }}" class="rounded-2xl bg-danger p-4 sm:p-5 text-white shadow-sm">
                        <p class="text-2xl font-extrabold">{{ $summary['inactive_users'] }}</p>
                        <p class="mt-1 text-[11px] font-bold uppercase tracking-wider text-rose-100">Akun Nonaktif</p>
                        <div class="my-3 border-t border-white/25"></div>
                        <p class="text-xs font-semibold italic">LIHAT DETAIL &rarr;</p>
                    </a>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <div class="bg-surface border border-gray-200 rounded-2xl p-5 shadow-sm">
                        <h2 class="text-sm font-bold text-gray-900 mb-3">Jumlah Pengguna Aktif per Divisi</h2>
                        <div class="h-64"><canvas id="chart-users-by-division"></canvas></div>
                    </div>
                    <div class="bg-surface border border-gray-200 rounded-2xl p-5 shadow-sm">
                        <h2 class="text-sm font-bold text-gray-900 mb-3">Status Akun Pengguna</h2>
                        <div class="h-64"><canvas id="chart-account-status"></canvas></div>
                    </div>
                </div>
            @else
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="rounded-2xl bg-info p-4 sm:p-5 text-white shadow-sm">
                        <p class="text-2xl font-extrabold">{{ $summary['assessment']['frekuensi'] }}</p>
                        <p class="mt-1 text-[11px] font-bold uppercase tracking-wider text-blue-100">Izin Pribadi</p>
                        <div class="my-3 border-t border-white/25"></div>
                        <p class="text-xs font-semibold italic">BULAN INI</p>
                    </div>
                    <div class="rounded-2xl bg-primary-end p-4 sm:p-5 text-white shadow-sm">
                        <p class="text-2xl font-extrabold">{{ $summary['assessment']['total_durasi_menit'] }}</p>
                        <p class="mt-1 text-[11px] font-bold uppercase tracking-wider text-indigo-100">Total Menit</p>
                        <div class="my-3 border-t border-white/25"></div>
                        <p class="text-xs font-semibold italic">IZIN PRIBADI</p>
                    </div>
                    <div class="rounded-2xl bg-danger p-4 sm:p-5 text-white shadow-sm">
                        <p class="text-2xl font-extrabold">{{ $summary['assessment']['jumlah_terlambat'] }}</p>
                        <p class="mt-1 text-[11px] font-bold uppercase tracking-wider text-rose-100">Terlambat</p>
                        <div class="my-3 border-t border-white/25"></div>
                        <p class="text-xs font-semibold italic">BULAN INI</p>
                    </div>
                    <div class="rounded-2xl bg-success p-4 sm:p-5 text-white shadow-sm">
                        <p class="text-xl sm:text-2xl font-extrabold truncate">{{ $summary['assessment']['kategori'] }}</p>
                        <p class="mt-1 text-[11px] font-bold uppercase tracking-wider text-emerald-100">Penilaian</p>
                        <div class="my-3 border-t border-white/25"></div>
                        <p class="text-xs font-semibold italic">SAAT INI</p>
                    </div>
                </div>

                <div class="bg-surface border border-gray-200 rounded-2xl p-5 shadow-sm">
                    <h2 class="text-sm font-bold text-gray-900 mb-3">Riwayat Izin per Bulan</h2>
                    <div class="h-64"><canvas id="chart-monthly-trend"></canvas></div>
                </div>
            @endif
        </div>
    </div>
@endsection

@push('scripts')
<script type="module">
    window.addEventListener('DOMContentLoaded', () => {
        const chartsUrl = '{{ route('dashboard.charts') }}';
        window.loadDashboardCharts?.(chartsUrl);
        window.registerRealtimeCharts?.(chartsUrl);
    });
</script>
@endpush
