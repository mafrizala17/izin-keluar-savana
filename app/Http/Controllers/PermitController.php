<?php

namespace App\Http\Controllers;

use App\Enums\PermitStatus;
use App\Enums\PermitType;
use App\Http\Requests\Permit\RequestReturnPermitRequest;
use App\Http\Requests\Permit\StoreExitPermitRequest;
use App\Models\Division;
use App\Models\ExitPermit;
use App\Services\PermitWorkflowService;
use Barryvdh\DomPDF\Facade\Pdf;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class PermitController extends Controller
{
    public function __construct(private readonly PermitWorkflowService $workflow) {}

    /**
     * Display the exit permit history list or return DataTables JSON.
     */
    public function index(Request $request): View|JsonResponse
    {
        $this->authorize('viewAny', ExitPermit::class);

        $user = $request->user();

        if ($request->ajax()) {
            $query = ExitPermit::query()
                ->visibleTo($user)
                ->with(['user:id,name,kode_karyawan', 'division:id,nama']);

            if ($request->filled('tanggal_mulai')) {
                $query->whereDate('tanggal', '>=', $request->string('tanggal_mulai')->toString());
            }

            if ($request->filled('tanggal_selesai')) {
                $query->whereDate('tanggal', '<=', $request->string('tanggal_selesai')->toString());
            }

            if ($request->filled('jenis')) {
                $query->where('jenis', $request->string('jenis')->toString());
            }

            if ($request->filled('status')) {
                $query->where('status', $request->string('status')->toString());
            }

            if ($user->hasAnyRole(['hrd', 'admin']) && $request->filled('division_id')) {
                $query->where('division_id', (int) $request->input('division_id'));
            }

            return DataTables::eloquent($query)
                ->addColumn('employee_name', fn (ExitPermit $permit): string => $permit->user?->name ?? '-')
                ->addColumn('employee_code', fn (ExitPermit $permit): string => $permit->user?->kode_karyawan ?? '-')
                ->addColumn('division_name', fn (ExitPermit $permit): string => $permit->division?->nama ?? '-')
                ->addColumn('jenis_label', fn (ExitPermit $permit): string => $permit->jenis->label())
                ->addColumn('status_label', fn (ExitPermit $permit): string => $permit->status->label())
                ->addColumn('status_value', fn (ExitPermit $permit): string => $permit->status->value)
                ->addColumn('tanggal_formatted', fn (ExitPermit $permit): string => $permit->tanggal->format('d/m/Y'))
                ->addColumn('rencana_jam', fn (ExitPermit $permit): string => substr($permit->rencana_keluar, 0, 5).' - '.substr($permit->rencana_kembali, 0, 5))
                ->addColumn('rencana_keluar_hhmm', fn (ExitPermit $permit): string => substr($permit->rencana_keluar, 0, 5))
                ->addColumn('rencana_kembali_hhmm', fn (ExitPermit $permit): string => substr($permit->rencana_kembali, 0, 5))
                ->addColumn('default_aktual_keluar', fn (ExitPermit $permit): string => $permit->aktual_keluar?->format('H:i') ?? substr($permit->rencana_keluar, 0, 5))
                ->addColumn('default_aktual_kembali', fn (ExitPermit $permit): string => now()->format('H:i'))
                ->addColumn('can_request_return', fn (ExitPermit $permit): bool => $user->can('requestReturn', $permit))
                ->addColumn('request_return_url', fn (ExitPermit $permit): string => route('permits.request-return', $permit))
                ->addColumn('show_url', fn (ExitPermit $permit): string => route('permits.show', $permit))
                ->toJson();
        }

        $divisions = $user->hasAnyRole(['hrd', 'admin'])
            ? Division::query()->orderBy('nama')->get(['id', 'nama'])
            : collect();

        $permitTypes = PermitType::cases();
        $permitStatuses = PermitStatus::cases();

        return view('permits.index', compact('divisions', 'permitTypes', 'permitStatuses'));
    }

    /**
     * Show the form for submitting a new exit permit.
     */
    public function create(): View
    {
        $this->authorize('create', ExitPermit::class);

        $permitTypes = PermitType::cases();

        return view('permits.create', compact('permitTypes'));
    }

    /**
     * Store a newly submitted exit permit.
     */
    public function store(StoreExitPermitRequest $request): RedirectResponse
    {
        try {
            $permit = $this->workflow->submit($request->user(), $request->validated());
        } catch (DomainException $exception) {
            return back()
                ->withInput()
                ->withErrors(['rencana_keluar' => $exception->getMessage()]);
        }

        return redirect()
            ->route('permits.show', $permit)
            ->with('status', 'Pengajuan izin keluar berhasil dikirim.');
    }

    /**
     * Display the specified exit permit details.
     */
    public function show(ExitPermit $permit): View
    {
        $this->authorize('view', $permit);

        $permit->load(['user:id,name,kode_karyawan', 'division:id,nama', 'approvals.approver:id,name']);

        return view('permits.show', compact('permit'));
    }

    /**
     * Cancel an exit permit owned by the authenticated employee.
     */
    public function cancel(Request $request, ExitPermit $permit): RedirectResponse
    {
        $this->authorize('cancel', $permit);

        try {
            $this->workflow->cancel($permit, $request->user());
        } catch (DomainException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('permits.show', $permit)
            ->with('status', 'Izin keluar berhasil dibatalkan.');
    }

    /**
     * Request return confirmation from Admin/supervisor after the employee arrives back at the office.
     */
    public function requestReturn(RequestReturnPermitRequest $request, ExitPermit $permit): RedirectResponse
    {
        $this->authorize('requestReturn', $permit);

        try {
            $this->workflow->requestReturn(
                $permit,
                $request->user(),
                $request->validated('aktual_keluar'),
                $request->validated('aktual_kembali'),
                $request->validated('keterangan')
            );
        } catch (DomainException $exception) {
            return back()
                ->withInput()
                ->withErrors(['keterangan' => $exception->getMessage()])
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('permits.index')
            ->with('status', 'Konfirmasi kembali berhasil dikirim.');
    }

    /**
     * Download the permit detail and digital signatures as PDF.
     */
    public function downloadPdf(ExitPermit $permit): Response
    {
        $this->authorize('view', $permit);

        $permit->load(['user:id,name,kode_karyawan', 'division:id,nama', 'approvals.approver:id,name']);

        $pdf = Pdf::loadView('permits.pdf', compact('permit'))->setPaper('a4', 'portrait');

        return $pdf->download("izin-keluar-{$permit->id}.pdf");
    }
}
