@php
    $navItems = \App\Services\NavigationService::forUser(auth()->user());
    $sidebarSections = \App\Services\NavigationService::sidebarSections(auth()->user());
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Beranda') - Sistem Izin Keluar Savana</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body
    x-data="{
        sidebarCollapsed: localStorage.getItem('savana_sidebar_collapsed') === 'true',
        toggleSidebar() {
            this.sidebarCollapsed = !this.sidebarCollapsed;
            localStorage.setItem('savana_sidebar_collapsed', this.sidebarCollapsed ? 'true' : 'false');
        }
    }"
    class="min-h-screen bg-page text-gray-900 antialiased overflow-x-hidden"
>
    <div class="min-h-screen flex">
        <x-sidebar :sections="$sidebarSections" />

        <div class="flex-1 min-w-0 flex flex-col">
            <header class="lg:hidden sticky top-0 z-30 h-[68px] bg-surface border-b border-gray-200 px-4 flex items-center justify-between gap-3">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 min-w-0">
                    <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-primary-soft text-sm font-extrabold text-brand-logo">
                        S
                    </span>
                    <div class="min-w-0">
                        <span class="block text-sm font-extrabold text-brand-logo truncate leading-tight">Savana</span>
                        <span class="block text-[11px] font-semibold text-gray-500 truncate leading-tight">Izin Keluar</span>
                    </div>
                </a>

                <div class="flex items-center gap-2 shrink-0">
                    @can('create', \App\Models\ExitPermit::class)
                        <a
                            href="{{ route('permits.create') }}"
                            class="inline-flex h-10 items-center gap-1.5 rounded-full bg-brand px-4 text-xs font-bold text-white shadow-sm hover:brightness-95 active:scale-95 transition"
                        >
                            + Ajukan
                        </a>
                    @endcan

                    <form
                        method="POST"
                        action="{{ route('logout') }}"
                        data-confirm="Anda yakin ingin keluar dari aplikasi?"
                        data-confirm-title="Keluar"
                        data-confirm-button="Ya, keluar"
                    >
                        @csrf
                        <button
                            type="submit"
                            aria-label="Keluar"
                            class="inline-flex h-10 items-center gap-1.5 rounded-full bg-danger-soft px-3 text-xs font-semibold text-danger hover:bg-red-100 transition"
                        >
                            <x-nav-icon name="logout" class="w-4 h-4" />
                            <span>Keluar</span>
                        </button>
                    </form>
                </div>
            </header>

            <main class="flex-1 @yield('main_padding', 'p-4 sm:p-6') pb-24 lg:pb-10">
                <div class="mx-auto max-w-6xl" data-motion="enter">
                    @yield('content')
                </div>
            </main>
        </div>
    </div>

    <x-bottom-nav :items="$navItems" />

    @if (session('status'))
        <script type="module">
            window.addEventListener('DOMContentLoaded', () => {
                window.toastSuccess?.(@json(session('status')));
            });
        </script>
    @endif

    @if (session('error'))
        <script type="module">
            window.addEventListener('DOMContentLoaded', () => {
                window.showError?.(@json(session('error')));
            });
        </script>
    @endif

    @stack('scripts')
</body>
</html>
