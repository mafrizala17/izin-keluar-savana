@extends('layouts.app')

@section('title', 'Detail Izin Keluar')

@section('content')
    <div class="max-w-3xl space-y-6">
        <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-5 sm:p-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">{{ $permit->jenis->label() }}</p>
                    <h1 class="text-xl font-bold text-slate-900 mt-1">{{ $permit->tujuan }}</h1>
                    <p class="text-sm text-slate-600 mt-0.5">
                        {{ $permit->user->name }} ({{ $permit->user->kode_karyawan }}) &middot; {{ $permit->division->nama }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <span class="inline-flex items-center rounded-full border border-slate-200 bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-800">
                        {{ $permit->status->label() }}
                    </span>
                    <a
                        href="{{ route('permits.pdf', $permit) }}"
                        class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition"
                    >
                        Unduh PDF
                    </a>
                    <a href="{{ route('permits.index') }}" class="text-sm font-medium text-slate-600 hover:text-slate-900">
                        Kembali
                    </a>
                </div>
            </div>

            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm border-t border-slate-100 pt-4">
                <div>
                    <dt class="text-slate-500">Tanggal</dt>
                    <dd class="font-medium text-slate-900 mt-0.5">{{ $permit->tanggal->format('d/m/Y') }}</dd>
                </div>
                <div>
                    <dt class="text-slate-500">Rencana Jam</dt>
                    <dd class="font-mono font-medium text-slate-900 mt-0.5">
                        {{ substr($permit->rencana_keluar, 0, 5) }} - {{ substr($permit->rencana_kembali, 0, 5) }}
                    </dd>
                </div>
                <div>
                    <dt class="text-slate-500">Aktual Keluar</dt>
                    <dd class="font-mono font-medium text-slate-900 mt-0.5">
                        {{ $permit->aktual_keluar?->format('d/m/Y H:i') ?? '-' }}
                    </dd>
                    @if ($permit->keterangan_realisasi_keluar)
                        <p class="text-xs text-slate-600 mt-1">Keterangan: {{ $permit->keterangan_realisasi_keluar }}</p>
                    @endif
                </div>
                <div>
                    <dt class="text-slate-500">Aktual Kembali</dt>
                    <dd class="font-mono font-medium text-slate-900 mt-0.5">
                        {{ $permit->aktual_kembali?->format('d/m/Y H:i') ?? '-' }}
                        @if ($permit->tidak_kembali)
                            <span class="ml-1 text-xs font-sans font-semibold text-red-600">(Tidak Kembali)</span>
                        @endif
                    </dd>
                    @if ($permit->konfirmasi_kembali_at)
                        <p class="text-xs text-sky-700 mt-1">Konfirmasi karyawan: {{ $permit->konfirmasi_kembali_at->format('d/m/Y H:i') }}</p>
                    @endif
                    @if ($permit->keterangan_realisasi_kembali)
                        <p class="text-xs text-slate-600 mt-1">Keterangan: {{ $permit->keterangan_realisasi_kembali }}</p>
                    @endif
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-slate-500">Alasan</dt>
                    <dd class="text-slate-900 mt-0.5 whitespace-pre-line">{{ $permit->alasan }}</dd>
                </div>
            </dl>

            <div class="mt-6 pt-4 border-t border-slate-100 flex flex-wrap gap-3">
                @can('requestReturn', $permit)
                    <form
                        method="POST"
                        action="{{ route('permits.request-return', $permit) }}"
                        data-confirm="Konfirmasikan bahwa Anda sudah kembali ke kantor? Admin akan memverifikasi jam kembali Anda."
                        data-confirm-title="Konfirmasi Kembali"
                        data-confirm-button="Ya, saya sudah kembali"
                    >
                        @csrf
                        @method('PATCH')
                        <button
                            type="submit"
                            class="rounded-lg bg-sky-600 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-700 transition"
                        >
                            Ajukan Konfirmasi Kembali
                        </button>
                    </form>
                @endcan

                @can('cancel', $permit)
                    <form
                        method="POST"
                        action="{{ route('permits.cancel', $permit) }}"
                        data-confirm="Izin keluar ini akan dibatalkan dan tidak dapat diajukan ulang dengan nomor yang sama."
                        data-confirm-title="Batalkan Izin Keluar"
                        data-confirm-button="Ya, batalkan"
                    >
                        @csrf
                        @method('PATCH')
                        <button
                            type="submit"
                            class="rounded-lg border border-red-300 px-4 py-2 text-sm font-semibold text-red-600 hover:bg-red-50 transition"
                        >
                            Batalkan Izin
                        </button>
                    </form>
                @endcan
            </div>
        </div>

        @can('decide', $permit)
            <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-5 sm:p-6">
                <h2 class="text-lg font-bold text-slate-900 mb-4">Keputusan Persetujuan</h2>

                <div class="grid gap-6 sm:grid-cols-2">
                    <form
                        id="approve-permit-form"
                        method="POST"
                        action="{{ route('approvals.approve', $permit) }}"
                        data-confirm="Setujui pengajuan izin keluar ini beserta tanda tangan digital Anda?"
                        data-confirm-title="Setujui Izin"
                        data-confirm-button="Ya, setujui"
                        class="space-y-3"
                    >
                        @csrf
                        <input type="hidden" id="signature_data" name="signature_data" value="{{ old('signature_data') }}">

                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="block text-xs font-medium text-slate-600">Tanda Tangan Digital (Wajib)</label>
                                <button type="button" id="clear-signature-btn" class="text-xs font-medium text-slate-500 hover:text-slate-800">
                                    Hapus
                                </button>
                            </div>
                            <canvas
                                id="approval-signature-canvas"
                                class="w-full h-36 rounded-lg border border-slate-300 bg-slate-50 touch-none cursor-crosshair"
                            ></canvas>
                            @error('signature_data')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="approve_catatan" class="block text-xs font-medium text-slate-600 mb-1">Catatan (Opsional)</label>
                            <textarea id="approve_catatan" name="catatan" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                        </div>
                        <button type="submit" class="w-full rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700 transition">
                            Setujui Izin
                        </button>
                    </form>

                    <form
                        method="POST"
                        action="{{ route('approvals.reject', $permit) }}"
                        data-confirm="Tolak pengajuan izin keluar ini?"
                        data-confirm-title="Tolak Izin"
                        data-confirm-button="Ya, tolak"
                        class="space-y-3"
                    >
                        @csrf
                        <div>
                            <label for="reject_catatan" class="block text-xs font-medium text-slate-600 mb-1">Alasan Penolakan (Wajib)</label>
                            <textarea id="reject_catatan" name="catatan" rows="4" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                            @error('catatan')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <button type="submit" class="w-full rounded-lg bg-red-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-red-700 transition">
                            Tolak Izin
                        </button>
                    </form>
                </div>
            </div>
        @endcan

        <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-5 sm:p-6">
            <h2 class="text-lg font-bold text-slate-900 mb-4">Riwayat Persetujuan</h2>

            @if ($permit->approvals->isEmpty())
                <p class="text-sm text-slate-500">Belum ada catatan persetujuan.</p>
            @else
                <ul class="space-y-3">
                    @foreach ($permit->approvals as $approval)
                        <li class="rounded-xl border border-slate-200 p-3.5 text-sm">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-semibold text-slate-900">
                                    {{ $approval->tahap->label() }} &middot; {{ ucfirst($approval->keputusan) }}
                                </span>
                                <span class="text-xs text-slate-500">{{ $approval->created_at?->format('d/m/Y H:i') }}</span>
                            </div>
                            <p class="text-xs text-slate-600 mt-1">Oleh: {{ $approval->approver->name }}</p>
                            @if ($approval->catatan)
                                <p class="text-slate-700 mt-1.5">{{ $approval->catatan }}</p>
                            @endif
                            @if ($approval->signature_data)
                                <div class="mt-3 pt-2 border-t border-slate-100">
                                    <p class="text-[11px] text-slate-500 mb-1">Tanda Tangan Digital:</p>
                                    <img
                                        src="{{ $approval->signature_data }}"
                                        alt="Tanda tangan digital {{ $approval->approver->name }}"
                                        class="h-20 rounded border border-slate-200 bg-white p-1"
                                    >
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
@endsection

@push('scripts')
<script type="module">
    window.addEventListener('DOMContentLoaded', () => {
        window.initSignaturePad?.('approval-signature-canvas', 'signature_data', 'clear-signature-btn');
    });
</script>
@endpush
