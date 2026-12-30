<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Route;

class NavigationService
{
    /**
     * Get the navigation items allowed for the given user's role.
     *
     * @return array<int, array{key: string, label: string, icon: string, url: string, active: bool, available: bool}>
     */
    public static function forUser(?User $user): array
    {
        if ($user === null) {
            return [];
        }

        $items = match (true) {
            $user->hasRole('karyawan') => [
                ['key' => 'dashboard', 'label' => 'Beranda', 'icon' => 'home', 'route' => 'dashboard', 'patterns' => ['dashboard']],
                ['key' => 'permits.create', 'label' => 'Ajukan', 'icon' => 'plus-circle', 'route' => 'permits.create', 'patterns' => ['permits.create']],
                ['key' => 'permits.index', 'label' => 'Riwayat', 'icon' => 'clock', 'route' => 'permits.index', 'patterns' => ['permits.index', 'permits.show']],
                ['key' => 'profile', 'label' => 'Profil', 'icon' => 'user', 'route' => 'password.edit', 'patterns' => ['password.edit']],
            ],
            $user->hasRole('kepala_divisi'), $user->hasRole('hrd') => [
                ['key' => 'dashboard', 'label' => 'Beranda', 'icon' => 'home', 'route' => 'dashboard', 'patterns' => ['dashboard']],
                ['key' => 'approvals.index', 'label' => 'Persetujuan', 'icon' => 'check-badge', 'route' => 'approvals.index', 'patterns' => ['approvals.*']],
                ['key' => 'permits.index', 'label' => 'Riwayat', 'icon' => 'clock', 'route' => 'permits.index', 'patterns' => ['permits.*']],
                ['key' => 'reports.index', 'label' => 'Rekap', 'icon' => 'chart-bar', 'route' => 'reports.index', 'patterns' => ['reports.*']],
                ['key' => 'profile', 'label' => 'Profil', 'icon' => 'user', 'route' => 'password.edit', 'patterns' => ['password.edit']],
            ],
            $user->hasRole('admin') => [
                ['key' => 'dashboard', 'label' => 'Beranda', 'icon' => 'home', 'route' => 'dashboard', 'patterns' => ['dashboard']],
                ['key' => 'attendance.index', 'label' => 'Catat Jam', 'icon' => 'clipboard-check', 'route' => 'attendance.index', 'patterns' => ['attendance.*']],
                ['key' => 'admin.master', 'label' => 'Master Data', 'icon' => 'cog', 'route' => 'admin.users.index', 'patterns' => ['admin.*']],
                ['key' => 'permits.index', 'label' => 'Riwayat', 'icon' => 'clock', 'route' => 'permits.index', 'patterns' => ['permits.*']],
                ['key' => 'profile', 'label' => 'Profil', 'icon' => 'user', 'route' => 'password.edit', 'patterns' => ['password.edit']],
            ],
            default => [
                ['key' => 'dashboard', 'label' => 'Beranda', 'icon' => 'home', 'route' => 'dashboard', 'patterns' => ['dashboard']],
                ['key' => 'profile', 'label' => 'Profil', 'icon' => 'user', 'route' => 'password.edit', 'patterns' => ['password.edit']],
            ],
        };

        return array_map(static function (array $item): array {
            $available = Route::has($item['route']);

            return [
                'key' => $item['key'],
                'label' => $item['label'],
                'icon' => $item['icon'],
                'url' => $available ? route($item['route']) : '#',
                'active' => $available && request()->routeIs($item['patterns']),
                'available' => $available,
            ];
        }, $items);
    }

    /**
     * Get grouped sidebar sections with optional accordion children for desktop navigation.
     *
     * @return array<int, array{title: string, items: array<int, array<string, mixed>>}>
     */
    public static function sidebarSections(?User $user): array
    {
        if ($user === null) {
            return [];
        }

        if ($user->hasRole('admin')) {
            return self::resolveSections([
                [
                    'title' => 'Utama',
                    'items' => [
                        ['key' => 'dashboard', 'label' => 'Beranda', 'icon' => 'home', 'route' => 'dashboard', 'patterns' => ['dashboard']],
                        ['key' => 'permits.index', 'label' => 'Riwayat Izin', 'icon' => 'clock', 'route' => 'permits.index', 'patterns' => ['permits.*']],
                    ],
                ],
                [
                    'title' => 'Operasional',
                    'items' => [
                        [
                            'key' => 'rekap-izin',
                            'label' => 'Rekap Izin',
                            'icon' => 'clipboard-check',
                            'patterns' => ['attendance.*', 'reports.*'],
                            'children' => [
                                ['key' => 'attendance.index', 'label' => 'Catatan Jam', 'route' => 'attendance.index', 'patterns' => ['attendance.*']],
                                ['key' => 'reports.pribadi', 'label' => 'Rekap Izin Pribadi', 'route' => 'reports.index', 'params' => ['tab' => 'pribadi'], 'patterns' => ['reports.*'], 'tab' => 'pribadi'],
                                ['key' => 'reports.tugas', 'label' => 'Rekap Izin Tugas', 'route' => 'reports.index', 'params' => ['tab' => 'tugas'], 'patterns' => ['reports.*'], 'tab' => 'tugas'],
                                ['key' => 'reports.terlambat', 'label' => 'Pelanggaran Terlambat', 'route' => 'reports.index', 'params' => ['tab' => 'terlambat'], 'patterns' => ['reports.*'], 'tab' => 'terlambat'],
                            ],
                        ],
                    ],
                ],
                [
                    'title' => 'Pengaturan',
                    'items' => [
                        [
                            'key' => 'master-data',
                            'label' => 'Master Data',
                            'icon' => 'cog',
                            'patterns' => ['admin.*'],
                            'children' => [
                                ['key' => 'admin.users', 'label' => 'Pengguna', 'route' => 'admin.users.index', 'patterns' => ['admin.users.*']],
                                ['key' => 'admin.divisions', 'label' => 'Divisi', 'route' => 'admin.divisions.index', 'patterns' => ['admin.divisions.*']],
                                ['key' => 'admin.settings', 'label' => 'Batas Penilaian', 'route' => 'admin.assessment-settings.edit', 'patterns' => ['admin.assessment-settings.*']],
                            ],
                        ],
                        ['key' => 'profile', 'label' => 'Profil', 'icon' => 'user', 'route' => 'password.edit', 'patterns' => ['password.edit']],
                    ],
                ],
            ]);
        }

        if ($user->hasRole('hrd')) {
            return self::resolveSections([
                [
                    'title' => 'Utama',
                    'items' => [
                        ['key' => 'dashboard', 'label' => 'Beranda', 'icon' => 'home', 'route' => 'dashboard', 'patterns' => ['dashboard']],
                    ],
                ],
                [
                    'title' => 'Persetujuan & Izin',
                    'items' => [
                        ['key' => 'approvals.index', 'label' => 'Persetujuan Izin', 'icon' => 'check-badge', 'route' => 'approvals.index', 'patterns' => ['approvals.*']],
                        ['key' => 'permits.index', 'label' => 'Riwayat Izin', 'icon' => 'clock', 'route' => 'permits.index', 'patterns' => ['permits.*']],
                    ],
                ],
                [
                    'title' => 'Laporan',
                    'items' => [
                        [
                            'key' => 'rekap-izin',
                            'label' => 'Rekap Izin',
                            'icon' => 'chart-bar',
                            'patterns' => ['reports.*'],
                            'children' => [
                                ['key' => 'reports.pribadi', 'label' => 'Rekap Izin Pribadi', 'route' => 'reports.index', 'params' => ['tab' => 'pribadi'], 'patterns' => ['reports.*'], 'tab' => 'pribadi'],
                                ['key' => 'reports.tugas', 'label' => 'Rekap Izin Tugas', 'route' => 'reports.index', 'params' => ['tab' => 'tugas'], 'patterns' => ['reports.*'], 'tab' => 'tugas'],
                                ['key' => 'reports.terlambat', 'label' => 'Pelanggaran Terlambat', 'route' => 'reports.index', 'params' => ['tab' => 'terlambat'], 'patterns' => ['reports.*'], 'tab' => 'terlambat'],
                            ],
                        ],
                    ],
                ],
                [
                    'title' => 'Akun',
                    'items' => [
                        ['key' => 'profile', 'label' => 'Profil', 'icon' => 'user', 'route' => 'password.edit', 'patterns' => ['password.edit']],
                    ],
                ],
            ]);
        }

        if ($user->hasRole('kepala_divisi')) {
            return self::resolveSections([
                [
                    'title' => 'Utama',
                    'items' => [
                        ['key' => 'dashboard', 'label' => 'Beranda', 'icon' => 'home', 'route' => 'dashboard', 'patterns' => ['dashboard']],
                    ],
                ],
                [
                    'title' => 'Persetujuan & Izin',
                    'items' => [
                        ['key' => 'approvals.index', 'label' => 'Persetujuan Izin', 'icon' => 'check-badge', 'route' => 'approvals.index', 'patterns' => ['approvals.*']],
                        ['key' => 'permits.index', 'label' => 'Riwayat Divisi', 'icon' => 'clock', 'route' => 'permits.index', 'patterns' => ['permits.*']],
                    ],
                ],
                [
                    'title' => 'Laporan',
                    'items' => [
                        [
                            'key' => 'rekap-izin',
                            'label' => 'Rekap Izin',
                            'icon' => 'chart-bar',
                            'patterns' => ['reports.*'],
                            'children' => [
                                ['key' => 'reports.pribadi', 'label' => 'Rekap Izin Pribadi', 'route' => 'reports.index', 'params' => ['tab' => 'pribadi'], 'patterns' => ['reports.*'], 'tab' => 'pribadi'],
                                ['key' => 'reports.tugas', 'label' => 'Rekap Izin Tugas', 'route' => 'reports.index', 'params' => ['tab' => 'tugas'], 'patterns' => ['reports.*'], 'tab' => 'tugas'],
                                ['key' => 'reports.terlambat', 'label' => 'Pelanggaran Terlambat', 'route' => 'reports.index', 'params' => ['tab' => 'terlambat'], 'patterns' => ['reports.*'], 'tab' => 'terlambat'],
                            ],
                        ],
                    ],
                ],
                [
                    'title' => 'Akun',
                    'items' => [
                        ['key' => 'profile', 'label' => 'Profil', 'icon' => 'user', 'route' => 'password.edit', 'patterns' => ['password.edit']],
                    ],
                ],
            ]);
        }

        if ($user->hasRole('karyawan')) {
            return self::resolveSections([
                [
                    'title' => 'Utama',
                    'items' => [
                        ['key' => 'dashboard', 'label' => 'Beranda', 'icon' => 'home', 'route' => 'dashboard', 'patterns' => ['dashboard']],
                    ],
                ],
                [
                    'title' => 'Aktivitas',
                    'items' => [
                        [
                            'key' => 'izin-saya',
                            'label' => 'Izin Keluar',
                            'icon' => 'clock',
                            'patterns' => ['permits.*'],
                            'children' => [
                                ['key' => 'permits.create', 'label' => 'Ajukan Izin', 'route' => 'permits.create', 'patterns' => ['permits.create']],
                                ['key' => 'permits.index', 'label' => 'Riwayat Izin', 'route' => 'permits.index', 'patterns' => ['permits.index', 'permits.show']],
                            ],
                        ],
                        [
                            'key' => 'rekap-saya',
                            'label' => 'Rekap Pribadi',
                            'icon' => 'chart-bar',
                            'patterns' => ['reports.*'],
                            'children' => [
                                ['key' => 'reports.pribadi', 'label' => 'Rekap Izin Pribadi', 'route' => 'reports.index', 'params' => ['tab' => 'pribadi'], 'patterns' => ['reports.*'], 'tab' => 'pribadi'],
                                ['key' => 'reports.tugas', 'label' => 'Rekap Izin Tugas', 'route' => 'reports.index', 'params' => ['tab' => 'tugas'], 'patterns' => ['reports.*'], 'tab' => 'tugas'],
                                ['key' => 'reports.terlambat', 'label' => 'Pelanggaran Terlambat', 'route' => 'reports.index', 'params' => ['tab' => 'terlambat'], 'patterns' => ['reports.*'], 'tab' => 'terlambat'],
                            ],
                        ],
                    ],
                ],
                [
                    'title' => 'Akun',
                    'items' => [
                        ['key' => 'profile', 'label' => 'Profil', 'icon' => 'user', 'route' => 'password.edit', 'patterns' => ['password.edit']],
                    ],
                ],
            ]);
        }

        $flat = self::forUser($user);
        $main = array_values(array_filter($flat, static fn (array $item): bool => $item['key'] !== 'profile'));
        $account = array_values(array_filter($flat, static fn (array $item): bool => $item['key'] === 'profile'));

        return [
            ['title' => 'Utama', 'items' => $main],
            ['title' => 'Akun', 'items' => $account],
        ];
    }

    /**
     * Resolve routes and active states for section items and accordion children.
     *
     * @param  array<int, array{title: string, items: array<int, array<string, mixed>>}>  $sections
     * @return array<int, array{title: string, items: array<int, array<string, mixed>>}>
     */
    private static function resolveSections(array $sections): array
    {
        return array_map(static function (array $section): array {
            $section['items'] = array_map(static function (array $item): array {
                if (isset($item['children'])) {
                    $children = array_map(static function (array $child): array {
                        $available = Route::has($child['route']);
                        $matchesRoute = $available && request()->routeIs($child['patterns']);
                        $matchesTab = ! isset($child['tab']) || request()->query('tab', 'pribadi') === $child['tab'];

                        return [
                            'key' => $child['key'],
                            'label' => $child['label'],
                            'url' => $available ? route($child['route'], $child['params'] ?? []) : '#',
                            'active' => $matchesRoute && $matchesTab,
                            'available' => $available,
                        ];
                    }, $item['children']);

                    return [
                        'key' => $item['key'],
                        'label' => $item['label'],
                        'icon' => $item['icon'],
                        'url' => $children[0]['url'] ?? '#',
                        'active' => request()->routeIs($item['patterns']),
                        'available' => true,
                        'children' => $children,
                    ];
                }

                $available = Route::has($item['route']);

                return [
                    'key' => $item['key'],
                    'label' => $item['label'],
                    'icon' => $item['icon'],
                    'url' => $available ? route($item['route'], $item['params'] ?? []) : '#',
                    'active' => $available && request()->routeIs($item['patterns']),
                    'available' => $available,
                ];
            }, $section['items']);

            return $section;
        }, $sections);
    }
}
