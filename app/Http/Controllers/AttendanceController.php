<?php

namespace App\Http\Controllers;

use App\Enums\PermitStatus;
use App\Http\Requests\Permit\RecordAttendanceRequest;
use App\Models\ExitPermit;
use App\Services\PermitWorkflowService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class AttendanceController extends Controller
{
    public function __construct(private readonly PermitWorkflowService $workflow) {}

    /**
     * Display approved, active-out, and pending-return permits for Admin time recording.
     */
    public function index(Request $request): View|JsonResponse
    {
        $user = $request->user();

        if ($request->ajax()) {
            $query = ExitPermit::query()
                ->visibleTo($user)
                ->whereIn('status', [
                    PermitStatus::Disetujui->value,
                    PermitStatus::SedangKeluar->value,
                    PermitStatus::MenungguKonfirmasiKembali->value,
                ])
                ->with(['user:id,name,kode_karyawan', 'division:id,nama']);

            return DataTables::eloquent($query)
                ->addColumn('employee_name', fn (ExitPermit $permit): string => $permit->user?->name ?? '-')
                ->addColumn('employee_code', fn (ExitPermit $permit): string => $permit->user?->kode_karyawan ?? '-')
                ->addColumn('division_name', fn (ExitPermit $permit): string => $permit->division?->nama ?? '-')
                ->addColumn('jenis_label', fn (ExitPermit $permit): string => $permit->jenis->label())
                ->addColumn('status_label', fn (ExitPermit $permit): string => $permit->status->label())
                ->addColumn('status_value', fn (ExitPermit $permit): string => $permit->status->value)
                ->addColumn('tanggal_formatted', fn (ExitPermit $permit): string => $permit->tanggal->format('d/m/Y'))
                ->addColumn('rencana_jam', fn (ExitPermit $permit): string => substr($permit->rencana_keluar, 0, 5).' - '.substr($permit->rencana_kembali, 0, 5))
                ->addColumn('aktual_keluar_formatted', fn (ExitPermit $permit): string => $permit->aktual_keluar?->format('H:i') ?? '-')
                ->addColumn('konfirmasi_kembali_formatted', fn (ExitPermit $permit): string => $permit->konfirmasi_kembali_at?->format('H:i') ?? '-')
                ->addColumn('out_url', fn (ExitPermit $permit): string => route('attendance.out', $permit))
                ->addColumn('in_url', fn (ExitPermit $permit): string => route('attendance.in', $permit))
                ->addColumn('not_returned_url', fn (ExitPermit $permit): string => route('attendance.not-returned', $permit))
                ->toJson();
        }

        return view('attendance.index');
    }

    /**
     * Record server-side actual departure time.
     */
    public function recordOut(RecordAttendanceRequest $request, ExitPermit $permit): RedirectResponse
    {
        $this->authorize('recordTime', $permit);

        try {
            $this->workflow->recordOut($permit, $request->validated('keterangan'));
        } catch (DomainException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('attendance.index')
            ->with('status', 'Jam keluar berhasil dicatat.');
    }

    /**
     * Record server-side actual return time.
     */
    public function recordIn(RecordAttendanceRequest $request, ExitPermit $permit): RedirectResponse
    {
        $this->authorize('recordTime', $permit);

        try {
            $this->workflow->recordIn($permit, $request->validated('keterangan'));
        } catch (DomainException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('attendance.index')
            ->with('status', 'Jam kembali berhasil dicatat.');
    }

    /**
     * Close an active permit when the employee did not return.
     */
    public function markNotReturned(RecordAttendanceRequest $request, ExitPermit $permit): RedirectResponse
    {
        $this->authorize('recordTime', $permit);

        try {
            $this->workflow->markNotReturned($permit, $request->validated('keterangan'));
        } catch (DomainException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('attendance.index')
            ->with('status', 'Izin ditutup dan ditandai tidak kembali.');
    }
}
