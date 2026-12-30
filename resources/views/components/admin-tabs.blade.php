<div class="mb-6 border-b border-slate-200">
    <nav aria-label="Menu Master Data" class="flex gap-2 overflow-x-auto pb-px">
        <a
            href="{{ route('admin.users.index') }}"
            class="shrink-0 px-4 py-2.5 text-sm font-semibold border-b-2 transition {{ request()->routeIs('admin.users.*') ? 'border-primary text-primary' : 'border-transparent text-gray-500 hover:text-gray-900' }}"
        >
            Pengguna
        </a>
        <a
            href="{{ route('admin.divisions.index') }}"
            class="shrink-0 px-4 py-2.5 text-sm font-semibold border-b-2 transition {{ request()->routeIs('admin.divisions.*') ? 'border-primary text-primary' : 'border-transparent text-gray-500 hover:text-gray-900' }}"
        >
            Divisi
        </a>
        <a
            href="{{ route('admin.assessment-settings.edit') }}"
            class="shrink-0 px-4 py-2.5 text-sm font-semibold border-b-2 transition {{ request()->routeIs('admin.assessment-settings.*') ? 'border-primary text-primary' : 'border-transparent text-gray-500 hover:text-gray-900' }}"
        >
            Batas Penilaian
        </a>
    </nav>
</div>
