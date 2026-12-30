<?php

namespace App\Services;

use App\Enums\PermitStatus;
use App\Enums\PermitType;
use App\Models\AssessmentSetting;
use App\Models\ExitPermit;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class AssessmentService
{
    /**
     * Evaluate a single user's personal exit permits for a given month.
     *
     * @return array{frekuensi: int, total_durasi_menit: int, jumlah_terlambat: int, pelanggaran: int, kategori: string}
     */
    public function evaluate(User $user, int $year, int $month, ?AssessmentSetting $setting = null): array
    {
        $setting ??= $this->currentSetting();

        $permits = ExitPermit::query()
            ->where('user_id', $user->id)
            ->where('jenis', PermitType::Pribadi->value)
            ->where('status', PermitStatus::Selesai->value)
            ->whereYear('aktual_keluar', $year)
            ->whereMonth('aktual_keluar', $month)
            ->get();

        return $this->calculateFromPermits($permits, $setting);
    }

    /**
     * Build the monthly personal-permit assessment recap for users visible to the viewer.
     *
     * @return Collection<int, array{user: User, division_name: string, frekuensi: int, total_durasi_menit: int, jumlah_terlambat: int, pelanggaran: int, kategori: string}>
     */
    public function monthlyRecap(User $viewer, int $year, int $month, ?int $divisionId = null): Collection
    {
        $setting = $this->currentSetting();
        $users = $this->visibleUsersForRecap($viewer, $divisionId);

        if ($users->isEmpty()) {
            return collect();
        }

        $permitsByUser = $this->completedPermitsByUser($viewer, $users, PermitType::Pribadi, $year, $month);

        return $users->map(function (User $user) use ($permitsByUser, $setting): array {
            $metrics = $this->calculateFromPermits(
                $permitsByUser->get($user->id, collect()),
                $setting
            );

            return [
                'user' => $user,
                'division_name' => $user->division?->nama ?? '-',
                ...$metrics,
            ];
        });
    }

    /**
     * Build the monthly duty-permit recap (separated from personal permits) for users visible to the viewer.
     *
     * @return Collection<int, array{user: User, division_name: string, frekuensi: int, total_durasi_menit: int}>
     */
    public function monthlyDutyRecap(User $viewer, int $year, int $month, ?int $divisionId = null): Collection
    {
        $users = $this->visibleUsersForRecap($viewer, $divisionId);

        if ($users->isEmpty()) {
            return collect();
        }

        $permitsByUser = $this->completedPermitsByUser($viewer, $users, PermitType::Tugas, $year, $month);

        return $users->map(function (User $user) use ($permitsByUser): array {
            $permits = $permitsByUser->get($user->id, collect());
            $totalDurasi = 0;

            foreach ($permits as $permit) {
                if ($permit->aktual_keluar !== null && $permit->aktual_kembali !== null) {
                    $totalDurasi += max(0, (int) $permit->aktual_keluar->diffInMinutes($permit->aktual_kembali));
                }
            }

            return [
                'user' => $user,
                'division_name' => $user->division?->nama ?? '-',
                'frekuensi' => $permits->count(),
                'total_durasi_menit' => $totalDurasi,
            ];
        });
    }

    /**
     * Build the monthly late-return violations recap for permits visible to the viewer.
     *
     * @return Collection<int, array{user: User, division_name: string, tanggal: string, rencana_kembali: string, aktual_kembali: string, terlambat_menit: int, tidak_kembali: bool, keterangan: string}>
     */
    public function monthlyLateRecap(User $viewer, int $year, int $month, ?int $divisionId = null): Collection
    {
        $setting = $this->currentSetting();
        $users = $this->visibleUsersForRecap($viewer, $divisionId);

        if ($users->isEmpty()) {
            return collect();
        }

        $permits = ExitPermit::query()
            ->visibleTo($viewer)
            ->with(['user:id,name,kode_karyawan', 'division:id,nama'])
            ->whereIn('user_id', $users->pluck('id'))
            ->where('jenis', PermitType::Pribadi->value)
            ->where('status', PermitStatus::Selesai->value)
            ->whereYear('aktual_keluar', $year)
            ->whereMonth('aktual_keluar', $month)
            ->orderByDesc('tanggal')
            ->get();

        return $permits
            ->filter(fn (ExitPermit $permit): bool => $this->isLate($permit, $setting->toleransi_menit))
            ->map(function (ExitPermit $permit): array {
                $plannedReturn = CarbonImmutable::parse(
                    $permit->tanggal->format('Y-m-d').' '.$permit->rencana_kembali,
                    config('app.timezone')
                );

                $lateMinutes = $permit->aktual_kembali !== null
                    ? max(0, (int) $plannedReturn->diffInMinutes($permit->aktual_kembali, false))
                    : 0;

                return [
                    'user' => $permit->user,
                    'division_name' => $permit->division?->nama ?? '-',
                    'tanggal' => $permit->tanggal->format('d/m/Y'),
                    'rencana_kembali' => substr($permit->rencana_kembali, 0, 5),
                    'aktual_kembali' => $permit->aktual_kembali?->format('H:i') ?? '-',
                    'terlambat_menit' => $lateMinutes,
                    'tidak_kembali' => $permit->tidak_kembali,
                    'keterangan' => $permit->keterangan_realisasi_kembali ?? '-',
                ];
            })
            ->values();
    }

    /**
     * Fetch active users scoped to the viewer's role and optional division filter.
     *
     * @return Collection<int, User>
     */
    private function visibleUsersForRecap(User $viewer, ?int $divisionId): Collection
    {
        $usersQuery = User::query()
            ->with('division:id,nama')
            ->where('is_active', true)
            ->orderBy('name');

        if ($viewer->hasRole('karyawan')) {
            $usersQuery->where('id', $viewer->id);
        } elseif ($viewer->hasRole('kepala_divisi')) {
            if ($viewer->division_id === null) {
                return collect();
            }

            $usersQuery->where('division_id', $viewer->division_id);
        } elseif ($divisionId !== null) {
            $usersQuery->where('division_id', $divisionId);
        }

        return $usersQuery->get();
    }

    /**
     * Fetch completed permits of a given type grouped by user ID for the given month.
     *
     * @param  Collection<int, User>  $users
     * @return Collection<int, Collection<int, ExitPermit>>
     */
    private function completedPermitsByUser(
        User $viewer,
        Collection $users,
        PermitType $type,
        int $year,
        int $month
    ): Collection {
        return ExitPermit::query()
            ->visibleTo($viewer)
            ->whereIn('user_id', $users->pluck('id'))
            ->where('jenis', $type->value)
            ->where('status', PermitStatus::Selesai->value)
            ->whereYear('aktual_keluar', $year)
            ->whereMonth('aktual_keluar', $month)
            ->get()
            ->groupBy('user_id');
    }

    /**
     * Calculate frequency, total duration, late count, and category from completed personal permits.
     *
     * @param  Collection<int, ExitPermit>  $permits
     * @return array{frekuensi: int, total_durasi_menit: int, jumlah_terlambat: int, pelanggaran: int, kategori: string}
     */
    private function calculateFromPermits(Collection $permits, AssessmentSetting $setting): array
    {
        $frekuensi = $permits->count();
        $totalDurasiMenit = 0;
        $jumlahTerlambat = 0;

        foreach ($permits as $permit) {
            if ($permit->aktual_keluar !== null && $permit->aktual_kembali !== null) {
                $totalDurasiMenit += max(0, (int) $permit->aktual_keluar->diffInMinutes($permit->aktual_kembali));
            }

            if ($this->isLate($permit, $setting->toleransi_menit)) {
                $jumlahTerlambat++;
            }
        }

        $pelanggaran = 0;

        if ($frekuensi > $setting->batas_frekuensi) {
            $pelanggaran++;
        }

        if ($totalDurasiMenit > $setting->batas_durasi_menit) {
            $pelanggaran++;
        }

        if ($jumlahTerlambat > $setting->batas_terlambat) {
            $pelanggaran++;
        }

        $kategori = match ($pelanggaran) {
            0 => 'Baik',
            1 => 'Perlu Perhatian',
            default => 'Perlu Evaluasi',
        };

        return [
            'frekuensi' => $frekuensi,
            'total_durasi_menit' => $totalDurasiMenit,
            'jumlah_terlambat' => $jumlahTerlambat,
            'pelanggaran' => $pelanggaran,
            'kategori' => $kategori,
        ];
    }

    /**
     * Determine whether a permit counts as late return.
     */
    private function isLate(ExitPermit $permit, int $toleranceMinutes): bool
    {
        if ($permit->tidak_kembali) {
            return true;
        }

        if ($permit->aktual_kembali === null) {
            return false;
        }

        $deadline = CarbonImmutable::parse(
            $permit->tanggal->format('Y-m-d').' '.$permit->rencana_kembali,
            config('app.timezone')
        )->addMinutes($toleranceMinutes);

        return $permit->aktual_kembali->greaterThan($deadline);
    }

    /**
     * Fetch the active assessment setting row or fall back to PRD defaults.
     */
    private function currentSetting(): AssessmentSetting
    {
        return AssessmentSetting::query()->firstOrCreate([], [
            'batas_frekuensi' => 3,
            'batas_durasi_menit' => 360,
            'toleransi_menit' => 15,
            'batas_terlambat' => 1,
        ]);
    }
}
