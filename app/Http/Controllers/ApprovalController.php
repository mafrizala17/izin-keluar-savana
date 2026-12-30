<?php

namespace App\Http\Controllers;

use App\Enums\PermitStatus;
use App\Enums\PermitType;
use App\Http\Requests\Permit\ApprovePermitRequest;
use App\Http\Requests\Permit\RejectPermitRequest;
use App\Models\ExitPermit;
use App\Services\PermitWorkflowService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class ApprovalController extends Controller
{
    public function __construct(private readonly PermitWorkflowService $workflow) {}

    /**
     * Display the pending approvals list for division heads and HRD.
     */
    public function index(Request $request): View|JsonResponse
    {
        $user = $request->user();
        $targetStatus = $user->hasRole('kepala_divisi')
            ? PermitStatus::MenungguKadiv
            : PermitStatus::MenungguHrd;

        if ($request->ajax()) {
            $query = ExitPermit::query()
                ->visibleTo($user)
                ->where('status', $targetStatus->value)
                ->with(['user:id,name,kode_karyawan', 'division:id,nama']);

            return DataTables::eloquent($query)
                ->addColumn('employee_name', fn (ExitPermit $permit): string => $permit->user?->name ?? '-')
                ->addColumn('employee_code', fn (ExitPermit $permit): string => $permit->user?->kode_karyawan ?? '-')
                ->addColumn('division_name', fn (ExitPermit $permit): string => $permit->division?->nama ?? '-')
                ->addColumn('jenis_label', fn (ExitPermit $permit): string => $permit->jenis->label())
                ->addColumn('tanggal_formatted', fn (ExitPermit $permit): string => $permit->tanggal->format('d/m/Y'))
                ->addColumn('rencana_jam', fn (ExitPermit $permit): string => substr($permit->rencana_keluar, 0, 5).' - '.substr($permit->rencana_kembali, 0, 5))
                ->addColumn('show_url', fn (ExitPermit $permit): string => route('permits.show', $permit))
                ->addColumn('approve_url', fn (ExitPermit $permit): string => route('approvals.approve', $permit))
                ->toJson();
        }

        $dutyNotifications = $user->hasRole('hrd')
            ? ExitPermit::query()
                ->visibleTo($user)
                ->where('jenis', PermitType::Tugas->value)
                ->whereIn('status', [PermitStatus::Disetujui->value, PermitStatus::SedangKeluar->value])
                ->whereDate('tanggal', '>=', now()->toDateString())
                ->with(['user:id,name,kode_karyawan', 'division:id,nama'])
                ->latest('updated_at')
                ->limit(5)
                ->get()
            : collect();

        return view('approvals.index', compact('dutyNotifications'));
    }

    /**
     * Approve an exit permit at the current stage.
     */
    public function approve(ApprovePermitRequest $request, ExitPermit $permit): RedirectResponse
    {
        $this->authorize('decide', $permit);

        try {
            $this->workflow->approve(
                $permit,
                $request->user(),
                $request->validated('catatan'),
                $request->validated('signature_data')
            );
        } catch (DomainException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('approvals.index')
            ->with('status', 'Izin keluar berhasil disetujui.');
    }

    /**
     * Reject an exit permit at the current stage.
     */
    public function reject(RejectPermitRequest $request, ExitPermit $permit): RedirectResponse
    {
        $this->authorize('decide', $permit);

        try {
            $this->workflow->reject($permit, $request->user(), $request->validated('catatan'));
        } catch (DomainException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('approvals.index')
            ->with('status', 'Izin keluar berhasil ditolak.');
    }
}
