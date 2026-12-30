<?php

namespace App\Http\Controllers;

use App\Enums\PermitStatus;
use App\Enums\PermitType;
use App\Models\Division;
use App\Models\ExitPermit;
use App\Models\User;
use App\Services\AssessmentService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly AssessmentService $assessment) {}

    /**
     * Display the role-specific dashboard.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $now = now();

        $summary = match (true) {
            $user->hasRole('hrd') => [
                'role' => 'hrd',
                'today_total' => ExitPermit::query()->visibleTo($user)->whereDate('tanggal', $now->toDateString())->count(),
                'pending_hrd' => ExitPermit::query()->visibleTo($user)->where('status', PermitStatus::MenungguHrd->value)->count(),
                'completed_month' => ExitPermit::query()->visibleTo($user)->where('status', PermitStatus::Selesai->value)->whereYear('tanggal', $now->year)->whereMonth('tanggal', $now->month)->count(),
                'month_total' => ExitPermit::query()->visibleTo($user)->whereYear('tanggal', $now->year)->whereMonth('tanggal', $now->month)->count(),
                'top_durations' => $this->topPersonalDurations($user, $now->year, $now->month),
            ],
            $user->hasRole('kepala_divisi') => [
                'role' => 'kepala_divisi',
                'today_total' => ExitPermit::query()->visibleTo($user)->whereDate('tanggal', $now->toDateString())->count(),
                'pending_kadiv' => ExitPermit::query()->visibleTo($user)->where('status', PermitStatus::MenungguKadiv->value)->count(),
                'completed_month' => ExitPermit::query()->visibleTo($user)->where('status', PermitStatus::Selesai->value)->whereYear('tanggal', $now->year)->whereMonth('tanggal', $now->month)->count(),
                'month_total' => ExitPermit::query()->visibleTo($user)->whereYear('tanggal', $now->year)->whereMonth('tanggal', $now->month)->count(),
                'pending_list' => ExitPermit::query()
                    ->visibleTo($user)
                    ->where('status', PermitStatus::MenungguKadiv->value)
                    ->with('user:id,name,kode_karyawan')
                    ->latest()
                    ->limit(5)
                    ->get(),
            ],
            $user->hasRole('admin') => [
                'role' => 'admin',
                'today_total' => ExitPermit::query()->visibleTo($user)->whereDate('tanggal', $now->toDateString())->count(),
                'active_out' => ExitPermit::query()->visibleTo($user)->where('status', PermitStatus::SedangKeluar->value)->count(),
                'active_users' => User::query()->where('is_active', true)->count(),
                'inactive_users' => User::query()->where('is_active', false)->count(),
            ],
            default => [
                'role' => 'karyawan',
                'latest_permit' => ExitPermit::query()->visibleTo($user)->latest()->first(),
                'assessment' => $this->assessment->evaluate($user, $now->year, $now->month),
            ],
        };

        return view('dashboard.index', compact('summary'));
    }

    /**
     * Return Chart.js datasets for the authenticated user's role.
     */
    public function charts(Request $request): JsonResponse
    {
        $user = $request->user();
        $now = CarbonImmutable::now();

        if ($user->hasRole('hrd')) {
            return response()->json([
                'monthly_trend' => $this->monthlyTrend($user, $now),
                'type_split' => $this->typeSplit($user, $now),
                'by_division' => $this->byDivision($user, $now),
            ]);
        }

        if ($user->hasRole('kepala_divisi')) {
            return response()->json([
                'monthly_trend' => $this->monthlyTrend($user, $now),
                'member_comparison' => $this->memberComparison($user, $now),
            ]);
        }

        if ($user->hasRole('admin')) {
            return response()->json([
                'users_by_division' => $this->usersByDivision(),
                'account_status' => [
                    'labels' => ['Aktif', 'Nonaktif'],
                    'data' => [
                        User::query()->where('is_active', true)->count(),
                        User::query()->where('is_active', false)->count(),
                    ],
                ],
            ]);
        }

        return response()->json([
            'monthly_trend' => $this->monthlyTrend($user, $now),
        ]);
    }

    /**
     * Build a 6-month permit count trend scoped to the viewer.
     *
     * @return array{labels: array<int, string>, data: array<int, int>}
     */
    private function monthlyTrend(User $viewer, CarbonImmutable $now): array
    {
        $labels = [];
        $data = [];

        for ($i = 5; $i >= 0; $i--) {
            $month = $now->subMonths($i);
            $labels[] = $month->translatedFormat('M Y');
            $data[] = ExitPermit::query()
                ->visibleTo($viewer)
                ->whereYear('tanggal', $month->year)
                ->whereMonth('tanggal', $month->month)
                ->count();
        }

        return compact('labels', 'data');
    }

    /**
     * Build duty vs personal permit counts for the current month.
     *
     * @return array{labels: array<int, string>, data: array<int, int>}
     */
    private function typeSplit(User $viewer, CarbonImmutable $now): array
    {
        $tugas = ExitPermit::query()
            ->visibleTo($viewer)
            ->where('jenis', PermitType::Tugas->value)
            ->whereYear('tanggal', $now->year)
            ->whereMonth('tanggal', $now->month)
            ->count();

        $pribadi = ExitPermit::query()
            ->visibleTo($viewer)
            ->where('jenis', PermitType::Pribadi->value)
            ->whereYear('tanggal', $now->year)
            ->whereMonth('tanggal', $now->month)
            ->count();

        return [
            'labels' => ['Izin Tugas Keluar', 'Izin Keluar Pribadi'],
            'data' => [$tugas, $pribadi],
        ];
    }

    /**
     * Build current-month permit counts grouped by division.
     *
     * @return array{labels: array<int, string>, data: array<int, int>}
     */
    private function byDivision(User $viewer, CarbonImmutable $now): array
    {
        $divisions = Division::query()
            ->withCount(['exitPermits' => function ($query) use ($viewer, $now): void {
                $query->visibleTo($viewer)
                    ->whereYear('tanggal', $now->year)
                    ->whereMonth('tanggal', $now->month);
            }])
            ->orderBy('nama')
            ->get();

        return [
            'labels' => $divisions->pluck('nama')->all(),
            'data' => $divisions->pluck('exit_permits_count')->all(),
        ];
    }

    /**
     * Build current-month permit counts per division member for a division head.
     *
     * @return array{labels: array<int, string>, data: array<int, int>}
     */
    private function memberComparison(User $kadiv, CarbonImmutable $now): array
    {
        if ($kadiv->division_id === null) {
            return ['labels' => [], 'data' => []];
        }

        $members = User::query()
            ->where('division_id', $kadiv->division_id)
            ->where('is_active', true)
            ->withCount(['exitPermits' => function ($query) use ($now): void {
                $query->whereYear('tanggal', $now->year)
                    ->whereMonth('tanggal', $now->month);
            }])
            ->orderBy('name')
            ->get();

        return [
            'labels' => $members->pluck('name')->all(),
            'data' => $members->pluck('exit_permits_count')->all(),
        ];
    }

    /**
     * Build active user counts per division for Admin.
     *
     * @return array{labels: array<int, string>, data: array<int, int>}
     */
    private function usersByDivision(): array
    {
        $divisions = Division::query()
            ->withCount(['users' => fn ($query) => $query->where('is_active', true)])
            ->orderBy('nama')
            ->get();

        return [
            'labels' => $divisions->pluck('nama')->all(),
            'data' => $divisions->pluck('users_count')->all(),
        ];
    }

    /**
     * Get top 5 longest completed personal exit permits in the given month.
     *
     * @return array<int, array{name: string, division: string, tanggal: string, durasi_menit: int}>
     */
    private function topPersonalDurations(User $viewer, int $year, int $month): array
    {
        return ExitPermit::query()
            ->visibleTo($viewer)
            ->where('jenis', PermitType::Pribadi->value)
            ->where('status', PermitStatus::Selesai->value)
            ->whereNotNull('aktual_keluar')
            ->whereNotNull('aktual_kembali')
            ->whereYear('aktual_keluar', $year)
            ->whereMonth('aktual_keluar', $month)
            ->with(['user:id,name', 'division:id,nama'])
            ->get()
            ->map(fn (ExitPermit $permit): array => [
                'name' => $permit->user?->name ?? '-',
                'division' => $permit->division?->nama ?? '-',
                'tanggal' => $permit->tanggal->format('d/m/Y'),
                'durasi_menit' => max(0, (int) $permit->aktual_keluar->diffInMinutes($permit->aktual_kembali)),
            ])
            ->sortByDesc('durasi_menit')
            ->take(5)
            ->values()
            ->all();
    }
}
