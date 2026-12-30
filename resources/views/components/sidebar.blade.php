@props(['sections'])

<aside
    aria-label="Navigasi samping"
    :class="sidebarCollapsed ? 'w-20' : 'w-64'"
    class="hidden lg:flex lg:flex-col lg:shrink-0 bg-surface border-r border-gray-200 transition-all duration-200 ease-out"
>
    <div class="h-[68px] flex items-center justify-between px-4 border-b border-gray-200">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 overflow-hidden">
            <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary-soft text-base font-extrabold text-brand-logo">
                S
            </span>
            <div x-show="!sidebarCollapsed" x-transition.opacity.duration.150ms class="truncate">
                <p class="text-sm font-extrabold text-brand-logo leading-tight">Savana</p>
                <p class="text-[11px] font-semibold text-gray-500 leading-tight">Izin Keluar</p>
            </div>
        </a>

        <button
            type="button"
            @click="toggleSidebar()"
            :title="sidebarCollapsed ? 'Perluas menu' : 'Perkecil menu'"
            :aria-expanded="(!sidebarCollapsed).toString()"
            class="inline-flex h-8 w-8 items-center justify-center rounded-xl text-gray-500 hover:bg-primary-soft hover:text-primary transition"
        >
            <x-nav-icon name="chevron-left" class="w-4 h-4 transition-transform duration-200" ::class="sidebarCollapsed ? 'rotate-180' : ''" />
        </button>
    </div>

    <nav class="flex-1 p-3 space-y-4 overflow-y-auto">
        @foreach ($sections as $section)
            <div>
                <p
                    x-show="!sidebarCollapsed"
                    x-transition.opacity.duration.150ms
                    class="px-3 pb-1.5 text-[11px] font-bold uppercase tracking-wider text-gray-400"
                >
                    {{ $section['title'] }}
                </p>

                <div class="space-y-1">
                    @foreach ($section['items'] as $item)
                        @if (! empty($item['children']))
                            <div x-data="{ open: @js($item['active']) }">
                                <button
                                    type="button"
                                    @click="if (sidebarCollapsed) { toggleSidebar(); open = true; } else { open = !open; }"
                                    :aria-expanded="open.toString()"
                                    title="{{ $item['label'] }}"
                                    class="w-full flex items-center justify-between gap-2 rounded-xl px-3 py-2.5 text-sm transition {{ $item['active'] ? 'bg-primary-soft text-primary font-semibold' : 'text-gray-600 font-medium hover:bg-gray-100 hover:text-gray-900' }}"
                                >
                                    <span class="flex items-center gap-3 min-w-0">
                                        <x-nav-icon :name="$item['icon']" class="w-5 h-5 shrink-0" />
                                        <span x-show="!sidebarCollapsed" x-transition.opacity.duration.150ms class="truncate">
                                            {{ $item['label'] }}
                                        </span>
                                    </span>
                                    <svg
                                        x-show="!sidebarCollapsed"
                                        :class="open ? 'rotate-180' : ''"
                                        class="w-4 h-4 shrink-0 transition-transform duration-200"
                                        fill="none"
                                        viewBox="0 0 24 24"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        aria-hidden="true"
                                    >
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                                    </svg>
                                </button>

                                <div
                                    x-show="open && !sidebarCollapsed"
                                    x-transition:enter="transition ease-out duration-150"
                                    x-transition:enter-start="opacity-0 -translate-y-1"
                                    x-transition:enter-end="opacity-100 translate-y-0"
                                    class="mt-1 ml-4 pl-3 border-l border-gray-200 space-y-1"
                                >
                                    @foreach ($item['children'] as $child)
                                        <a
                                            href="{{ $child['url'] }}"
                                            class="block rounded-lg px-3 py-2 text-xs transition {{ $child['active'] ? 'bg-primary-soft text-primary font-bold' : 'text-gray-600 font-medium hover:bg-gray-100 hover:text-gray-900' }}"
                                        >
                                            {{ $child['label'] }}
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @else
                            <a
                                href="{{ $item['url'] }}"
                                @if (! $item['available']) aria-disabled="true" @endif
                                title="{{ $item['label'] }}"
                                class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition {{ $item['active'] ? 'bg-primary-soft text-primary font-semibold' : 'text-gray-600 font-medium hover:bg-gray-100 hover:text-gray-900' }} {{ ! $item['available'] ? 'opacity-60 cursor-not-allowed' : '' }}"
                            >
                                <x-nav-icon :name="$item['icon']" class="w-5 h-5 shrink-0" />
                                <span x-show="!sidebarCollapsed" x-transition.opacity.duration.150ms class="truncate">
                                    {{ $item['label'] }}
                                </span>
                            </a>
                        @endif
                    @endforeach
                </div>
            </div>
        @endforeach
    </nav>

    <div class="p-3 border-t border-gray-200 space-y-2">
        <div x-show="!sidebarCollapsed" x-transition.opacity.duration.150ms class="px-3 py-1.5">
            <p class="text-xs font-bold text-gray-900 truncate">{{ auth()->user()->name }}</p>
            <p class="text-[11px] font-mono text-gray-500 truncate">{{ auth()->user()->kode_karyawan }}</p>
        </div>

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
                title="Keluar"
                class="w-full flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold text-danger bg-danger-soft/60 hover:bg-danger-soft transition"
            >
                <x-nav-icon name="logout" class="w-5 h-5 shrink-0" />
                <span x-show="!sidebarCollapsed" x-transition.opacity.duration.150ms>Keluar</span>
            </button>
        </form>
    </div>
</aside>
