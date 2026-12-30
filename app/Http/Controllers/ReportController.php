<?php

namespace App\Http\Controllers;

use App\Models\Division;
use App\Services\AssessmentService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Shuchkin\SimpleXLSXGen;
use Yajra\DataTables\Facades\DataTables;

class ReportController extends Controller
{
    public function __construct(private readonly AssessmentService $assessment) {}

    /**
     * Display the monthly recap and assessment view or DataTables JSON (separated by permit type).
     */
    public function index(Request $request): View|JsonResponse
    {
        [$bulan, $year, $month, $divisionId] = $this->resolveFilters($request);

        if ($request->ajax()) {
            $type = $request->string('type')->toString();
            $recap = match ($type) {
                'tugas' => $this->buildDutyRecap($request, $year, $month, $divisionId),
                'terlambat' => $this->assessment->monthlyLateRecap($request->user(), $year, $month, $divisionId),
                default => $this->buildPersonalRecap($request, $year, $month, $divisionId),
            };

            return DataTables::collection($recap)
                ->addColumn('kode_karyawan', fn (array $row): string => $row['user']->kode_karyawan ?? '-')
                ->addColumn('name', fn (array $row): string => $row['user']->name)
                ->toJson();
        }

        $divisions = $request->user()->hasAnyRole(['hrd', 'admin'])
            ? Division::query()->orderBy('nama')->get(['id', 'nama'])
            : collect();

        $activeTab = in_array($request->string('tab')->toString(), ['pribadi', 'tugas', 'terlambat'], true)
            ? $request->string('tab')->toString()
            : 'pribadi';

        return view('reports.index', compact('bulan', 'divisionId', 'divisions', 'activeTab'));
    }

    /**
     * Export the separated monthly recaps (personal and duty) to a 2-sheet Excel (.xlsx) file.
     */
    public function exportExcel(Request $request): Response
    {
        [$bulan, $year, $month, $divisionId] = $this->resolveFilters($request);
        $personalRecap = $this->buildPersonalRecap($request, $year, $month, $divisionId);
        $dutyRecap = $this->buildDutyRecap($request, $year, $month, $divisionId);

        $personalRows = [
            ['Kode Karyawan', 'Nama Karyawan', 'Divisi', 'Frekuensi Izin Pribadi', 'Total Durasi (Menit)', 'Terlambat Kembali', 'Kategori'],
        ];

        foreach ($personalRecap as $row) {
            $personalRows[] = [
                $row['user']->kode_karyawan ?? '-',
                $row['user']->name,
                $row['division_name'],
                $row['frekuensi'],
                $row['total_durasi_menit'],
                $row['jumlah_terlambat'],
                $row['kategori'],
            ];
        }

        $dutyRows = [
            ['Kode Karyawan', 'Nama Karyawan', 'Divisi', 'Frekuensi Izin Tugas', 'Total Durasi (Menit)'],
        ];

        foreach ($dutyRecap as $row) {
            $dutyRows[] = [
                $row['user']->kode_karyawan ?? '-',
                $row['user']->name,
                $row['division_name'],
                $row['frekuensi'],
                $row['total_durasi_menit'],
            ];
        }

        $xlsx = SimpleXLSXGen::fromArray($personalRows, 'Izin Pribadi')
            ->addSheet($dutyRows, 'Izin Tugas Keluar');

        $filename = "rekap-izin-keluar-{$bulan}.xlsx";

        return response((string) $xlsx, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    /**
     * Export the separated monthly recaps to a PDF file.
     */
    public function exportPdf(Request $request): Response
    {
        [$bulan, $year, $month, $divisionId] = $this->resolveFilters($request);
        $personalRecap = $this->buildPersonalRecap($request, $year, $month, $divisionId);
        $dutyRecap = $this->buildDutyRecap($request, $year, $month, $divisionId);

        $pdf = Pdf::loadView('reports.pdf', [
            'bulan' => $bulan,
            'personalRecap' => $personalRecap,
            'dutyRecap' => $dutyRecap,
        ])->setPaper('a4', 'landscape');

        return $pdf->download("rekap-izin-keluar-{$bulan}.pdf");
    }

    /**
     * Parse and sanitize the month and division filters.
     *
     * @return array{0: string, 1: int, 2: int, 3: ?int}
     */
    private function resolveFilters(Request $request): array
    {
        $bulanInput = $request->string('bulan')->toString();
        $date = preg_match('/^\d{4}-\d{2}$/', $bulanInput)
            ? CarbonImmutable::createFromFormat('Y-m', $bulanInput)->startOfMonth()
            : CarbonImmutable::now()->startOfMonth();

        $divisionId = $request->user()->hasAnyRole(['hrd', 'admin']) && $request->filled('division_id')
            ? (int) $request->input('division_id')
            : null;

        return [$date->format('Y-m'), $date->year, $date->month, $divisionId];
    }

    /**
     * Build the scoped personal-permit recap collection.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function buildPersonalRecap(Request $request, int $year, int $month, ?int $divisionId): Collection
    {
        return $this->assessment->monthlyRecap($request->user(), $year, $month, $divisionId);
    }

    /**
     * Build the scoped duty-permit recap collection.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function buildDutyRecap(Request $request, int $year, int $month, ?int $divisionId): Collection
    {
        return $this->assessment->monthlyDutyRecap($request->user(), $year, $month, $divisionId);
    }
}
