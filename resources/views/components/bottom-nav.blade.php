@props(['items'])

@php
    $columnClass = count($items) === 4 ? 'grid-cols-4' : 'grid-cols-5';
@endphp

<nav
    aria-label="Navigasi bawah"
    class="lg:hidden fixed inset-x-0 bottom-0 z-40 bg-surface border-t border-gray-200 px-1 pb-[env(safe-area-inset-bottom)] shadow-[0_-4px_20px_rgba(17,24,39,0.06)]"
>
    <div class="grid {{ $columnClass }} h-16">
        @foreach ($items as $item)
            <a
                href="{{ $item['url'] }}"
                @if (! $item['available']) aria-disabled="true" @endif
                class="min-h-[44px] flex flex-col items-center justify-center gap-1 px-1 text-[11px] transition {{ $item['active'] ? 'text-primary font-bold' : 'text-gray-500 font-medium hover:text-gray-900' }} {{ ! $item['available'] ? 'opacity-60' : '' }}"
            >
                <x-nav-icon :name="$item['icon']" class="w-5 h-5 shrink-0" />
                <span class="truncate max-w-full leading-none">{{ $item['label'] }}</span>
            </a>
        @endforeach
    </div>
</nav>
