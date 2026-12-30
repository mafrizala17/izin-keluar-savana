<?php

namespace App\Services;

use App\Enums\ApprovalStage;
use App\Enums\PermitStatus;
use App\Enums\PermitType;
use App\Models\AssessmentSetting;
use App\Models\ExitPermit;
use App\Models\PermitApproval;
use App\Models\User;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Support\Facades\DB;

class PermitWorkflowService
{
    /**
     * Submit a new exit permit request for an employee.
     *
     * @param  array{jenis: string|PermitType, tanggal: string, rencana_keluar: string, rencana_kembali: string, tujuan: string, alasan: string}  $data
     */
    public function submit(User $user, array $data): ExitPermit
    {
        if (! $user->hasRole('karyawan')) {
            throw new DomainException('Hanya karyawan yang dapat mengajukan izin keluar.');
        }

        if ($user->division_id === null) {
            throw new DomainException('Akun Anda belum terdaftar pada divisi mana pun. Hubungi Admin.');
        }

        return DB::transaction(function () use ($user, $data): ExitPermit {
            $hasOverlap = ExitPermit::query()
                ->where('user_id', $user->id)
                ->whereDate('tanggal', $data['tanggal'])
                ->whereIn('status', [
                    PermitStatus::MenungguKadiv->value,
                    PermitStatus::MenungguHrd->value,
                    PermitStatus::Disetujui->value,
                    PermitStatus::SedangKeluar->value,
                    PermitStatus::MenungguKonfirmasiKembali->value,
                ])
                ->where('rencana_keluar', '<', $data['rencana_kembali'])
                ->where('rencana_kembali', '>', $data['rencana_keluar'])
                ->lockForUpdate()
                ->exists();

            if ($hasOverlap) {
                throw new DomainException('Anda sudah memiliki izin aktif pada rentang jam yang sama.');
            }

            $permit = new ExitPermit([
                'user_id' => $user->id,
                'division_id' => $user->division_id,
                'jenis' => $data['jenis'],
                'tanggal' => $data['tanggal'],
                'tujuan' => $data['tujuan'],
                'alasan' => $data['alasan'],
                'rencana_keluar' => $data['rencana_keluar'],
                'rencana_kembali' => $data['rencana_kembali'],
                'tidak_kembali' => false,
            ]);

            $permit->forceFill([
                'status' => PermitStatus::MenungguKadiv,
            ])->save();

            return $permit;
        });
    }

    /**
     * Approve an exit permit at its current workflow stage.
     */
    public function approve(ExitPermit $permit, User $approver, ?string $catatan = null, ?string $signatureData = null): ExitPermit
    {
        if ($signatureData !== null && $signatureData !== '' && ! str_starts_with($signatureData, 'data:image/png;base64,')) {
            throw new DomainException('Format tanda tangan digital tidak valid.');
        }

        return DB::transaction(function () use ($permit, $approver, $catatan, $signatureData): ExitPermit {
            $locked = ExitPermit::query()->lockForUpdate()->findOrFail($permit->id);

            [$stage, $nextStatus] = match ($locked->status) {
                PermitStatus::MenungguKadiv => [
                    ApprovalStage::Kadiv,
                    PermitStatus::Disetujui,
                ],
                PermitStatus::MenungguHrd => [
                    ApprovalStage::Hrd,
                    PermitStatus::Disetujui,
                ],
                default => throw new DomainException('Status izin tidak valid untuk disetujui.'),
            };

            $this->assertApproverCanDecide($locked, $approver, $stage);

            $locked->forceFill(['status' => $nextStatus])->save();

            PermitApproval::query()->create([
                'exit_permit_id' => $locked->id,
                'approver_id' => $approver->id,
                'tahap' => $stage,
                'keputusan' => 'disetujui',
                'catatan' => $catatan,
                'signature_data' => $signatureData !== '' ? $signatureData : null,
                'created_at' => now(),
            ]);

            return $locked->fresh();
        });
    }

    /**
     * Reject an exit permit at its current workflow stage with a required reason.
     */
    public function reject(ExitPermit $permit, User $approver, string $catatan): ExitPermit
    {
        if (trim($catatan) === '') {
            throw new DomainException('Alasan penolakan wajib diisi.');
        }

        return DB::transaction(function () use ($permit, $approver, $catatan): ExitPermit {
            $locked = ExitPermit::query()->lockForUpdate()->findOrFail($permit->id);

            $stage = match ($locked->status) {
                PermitStatus::MenungguKadiv => ApprovalStage::Kadiv,
                PermitStatus::MenungguHrd => ApprovalStage::Hrd,
                default => throw new DomainException('Status izin tidak valid untuk ditolak.'),
            };

            $this->assertApproverCanDecide($locked, $approver, $stage);

            $locked->forceFill(['status' => PermitStatus::Ditolak])->save();

            PermitApproval::query()->create([
                'exit_permit_id' => $locked->id,
                'approver_id' => $approver->id,
                'tahap' => $stage,
                'keputusan' => 'ditolak',
                'catatan' => $catatan,
                'created_at' => now(),
            ]);

            return $locked->fresh();
        });
    }

    /**
     * Cancel an exit permit by its owner before departure.
     */
    public function cancel(ExitPermit $permit, User $owner): ExitPermit
    {
        return DB::transaction(function () use ($permit, $owner): ExitPermit {
            $locked = ExitPermit::query()->lockForUpdate()->findOrFail($permit->id);

            if ($locked->user_id !== $owner->id) {
                throw new DomainException('Anda tidak berhak membatalkan izin ini.');
            }

            if (! in_array($locked->status, [
                PermitStatus::MenungguKadiv,
                PermitStatus::MenungguHrd,
                PermitStatus::Disetujui,
            ], true)) {
                throw new DomainException('Izin yang sudah berjalan atau selesai tidak dapat dibatalkan.');
            }

            $locked->forceFill(['status' => PermitStatus::Dibatalkan])->save();

            return $locked->fresh();
        });
    }

    /**
     * Record the server-side actual departure time for an approved permit.
     */
    public function recordOut(ExitPermit $permit, ?string $keterangan = null): ExitPermit
    {
        return DB::transaction(function () use ($permit, $keterangan): ExitPermit {
            $locked = ExitPermit::query()->lockForUpdate()->findOrFail($permit->id);

            if ($locked->status !== PermitStatus::Disetujui) {
                throw new DomainException('Hanya izin berstatus disetujui yang dapat dicatat jam keluarnya.');
            }

            $actualOut = CarbonImmutable::now();
            $plannedOut = CarbonImmutable::parse(
                $locked->tanggal->format('Y-m-d').' '.$locked->rencana_keluar,
                config('app.timezone')
            );

            $cleanNote = $this->normalizeNote($keterangan);
            if ($this->differsFromPlan($plannedOut, $actualOut) && $cleanNote === null) {
                throw new DomainException('Keterangan realisasi wajib diisi karena jam keluar aktual berbeda dari rencana.');
            }

            $locked->forceFill([
                'aktual_keluar' => $actualOut,
                'keterangan_realisasi_keluar' => $cleanNote,
                'status' => PermitStatus::SedangKeluar,
            ])->save();

            return $locked->fresh();
        });
    }

    /**
     * Allow the employee to request return confirmation after arriving back at the office.
     */
    public function requestReturn(
        ExitPermit $permit,
        User $owner,
        ?string $aktualKeluar = null,
        ?string $aktualKembali = null,
        ?string $keterangan = null
    ): ExitPermit {
        return DB::transaction(function () use ($permit, $owner, $aktualKeluar, $aktualKembali, $keterangan): ExitPermit {
            $locked = ExitPermit::query()->lockForUpdate()->findOrFail($permit->id);

            if ($locked->user_id !== $owner->id) {
                throw new DomainException('Anda tidak berhak mengonfirmasi kepulangan izin ini.');
            }

            if (! in_array($locked->status, [
                PermitStatus::Disetujui,
                PermitStatus::SedangKeluar,
            ], true)) {
                throw new DomainException('Konfirmasi kembali hanya dapat diajukan saat status disetujui atau sedang keluar.');
            }

            $datePrefix = $locked->tanggal->format('Y-m-d');
            $timezone = config('app.timezone');

            $resolvedOut = $aktualKeluar !== null && $aktualKeluar !== ''
                ? CarbonImmutable::parse("{$datePrefix} {$aktualKeluar}", $timezone)
                : ($locked->aktual_keluar !== null ? CarbonImmutable::instance($locked->aktual_keluar) : null);

            $resolvedIn = $aktualKembali !== null && $aktualKembali !== ''
                ? CarbonImmutable::parse("{$datePrefix} {$aktualKembali}", $timezone)
                : null;

            $plannedOut = CarbonImmutable::parse("{$datePrefix} {$locked->rencana_keluar}", $timezone);
            $plannedIn = CarbonImmutable::parse("{$datePrefix} {$locked->rencana_kembali}", $timezone);

            $outDeviates = $resolvedOut !== null && $this->differsFromPlan($plannedOut, $resolvedOut);
            $inDeviates = $resolvedIn !== null && $this->differsFromPlan($plannedIn, $resolvedIn);
            $cleanNote = $this->normalizeNote($keterangan);

            if (($outDeviates || $inDeviates) && $cleanNote === null) {
                throw new DomainException('Keterangan wajib diisi karena waktu keluar atau kembali aktual di luar rencana.');
            }

            $locked->forceFill([
                'aktual_keluar' => $resolvedOut ?? $locked->aktual_keluar,
                'aktual_kembali' => $resolvedIn ?? $locked->aktual_kembali,
                'keterangan_realisasi_kembali' => $cleanNote ?? $locked->keterangan_realisasi_kembali,
                'konfirmasi_kembali_at' => now(),
                'status' => PermitStatus::MenungguKonfirmasiKembali,
            ])->save();

            return $locked->fresh();
        });
    }

    /**
     * Record the server-side actual return time for an active out or pending-return permit.
     */
    public function recordIn(ExitPermit $permit, ?string $keterangan = null): ExitPermit
    {
        return DB::transaction(function () use ($permit, $keterangan): ExitPermit {
            $locked = ExitPermit::query()->lockForUpdate()->findOrFail($permit->id);

            if (! in_array($locked->status, [
                PermitStatus::SedangKeluar,
                PermitStatus::MenungguKonfirmasiKembali,
            ], true)) {
                throw new DomainException('Hanya izin berstatus sedang keluar atau menunggu konfirmasi kembali yang dapat dicatat jam kembalinya.');
            }

            $actualIn = CarbonImmutable::now();
            $plannedIn = CarbonImmutable::parse(
                $locked->tanggal->format('Y-m-d').' '.$locked->rencana_kembali,
                config('app.timezone')
            );

            $cleanNote = $this->normalizeNote($keterangan);
            if ($this->differsFromPlan($plannedIn, $actualIn) && $cleanNote === null) {
                throw new DomainException('Keterangan realisasi wajib diisi karena jam kembali aktual berbeda dari rencana.');
            }

            $locked->forceFill([
                'aktual_kembali' => $actualIn,
                'keterangan_realisasi_kembali' => $cleanNote,
                'tidak_kembali' => false,
                'status' => PermitStatus::Selesai,
            ])->save();

            return $locked->fresh();
        });
    }

    /**
     * Close an active permit when the employee did not return, using end-of-workday time.
     */
    public function markNotReturned(ExitPermit $permit, ?string $keterangan = null): ExitPermit
    {
        return DB::transaction(function () use ($permit, $keterangan): ExitPermit {
            $locked = ExitPermit::query()->lockForUpdate()->findOrFail($permit->id);

            if (! in_array($locked->status, [
                PermitStatus::SedangKeluar,
                PermitStatus::MenungguKonfirmasiKembali,
            ], true)) {
                throw new DomainException('Hanya izin berstatus sedang keluar atau menunggu konfirmasi kembali yang dapat ditandai tidak kembali.');
            }

            $workEnd = CarbonImmutable::parse($locked->tanggal->format('Y-m-d').' 17:00:00', config('app.timezone'));

            $locked->forceFill([
                'aktual_kembali' => $workEnd,
                'keterangan_realisasi_kembali' => $this->normalizeNote($keterangan),
                'tidak_kembali' => true,
                'status' => PermitStatus::Selesai,
            ])->save();

            return $locked->fresh();
        });
    }

    /**
     * Mark overdue unprocessed or unused permits as expired.
     */
    public function expireOverdue(): int
    {
        return ExitPermit::query()
            ->whereDate('tanggal', '<', now()->toDateString())
            ->whereIn('status', [
                PermitStatus::MenungguKadiv->value,
                PermitStatus::MenungguHrd->value,
                PermitStatus::Disetujui->value,
            ])
            ->update([
                'status' => PermitStatus::Kedaluwarsa->value,
                'updated_at' => now(),
            ]);
    }

    /**
     * Check whether the actual timestamp deviates from the planned timestamp beyond the configured tolerance.
     */
    private function differsFromPlan(CarbonImmutable $planned, CarbonImmutable $actual): bool
    {
        $tolerance = AssessmentSetting::query()->value('toleransi_menit') ?? 15;

        return abs($planned->diffInMinutes($actual)) > $tolerance;
    }

    /**
     * Trim an optional realization note to null when empty.
     */
    private function normalizeNote(?string $note): ?string
    {
        $trimmed = trim((string) $note);

        return $trimmed === '' ? null : $trimmed;
    }

    /**
     * Ensure the approver is authorized for the given stage and permit.
     */
    private function assertApproverCanDecide(ExitPermit $permit, User $approver, ApprovalStage $stage): void
    {
        if ($stage === ApprovalStage::Kadiv) {
            if (! $approver->hasRole('kepala_divisi') || $approver->division_id === null || $permit->division_id !== $approver->division_id) {
                throw new DomainException('Anda tidak berwenang memproses izin divisi ini.');
            }

            return;
        }

        if (! $approver->hasRole('hrd')) {
            throw new DomainException('Hanya HRD yang berwenang memproses tahap ini.');
        }
    }
}
