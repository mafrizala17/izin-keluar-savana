<?php

namespace App\Policies;

use App\Enums\PermitStatus;
use App\Models\ExitPermit;
use App\Models\User;

class ExitPermitPolicy
{
    /**
     * Determine whether the user can view any exit permits.
     */
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    /**
     * Determine whether the user can view the exit permit.
     */
    public function view(User $user, ExitPermit $exitPermit): bool
    {
        if ($user->hasAnyRole(['hrd', 'admin'])) {
            return true;
        }

        if ($user->hasRole('kepala_divisi')) {
            return $user->division_id !== null && $exitPermit->division_id === $user->division_id;
        }

        return $exitPermit->user_id === $user->id;
    }

    /**
     * Determine whether the user can create exit permits.
     */
    public function create(User $user): bool
    {
        return $user->hasRole('karyawan') && $user->can('permit.create');
    }

    /**
     * Determine whether the user can cancel the exit permit.
     */
    public function cancel(User $user, ExitPermit $exitPermit): bool
    {
        return $user->hasRole('karyawan')
            && $exitPermit->user_id === $user->id
            && in_array($exitPermit->status, [
                PermitStatus::MenungguKadiv,
                PermitStatus::MenungguHrd,
                PermitStatus::Disetujui,
            ], true);
    }

    /**
     * Determine whether the user can approve or reject at the division head stage.
     */
    public function approveDivision(User $user, ExitPermit $exitPermit): bool
    {
        return $user->hasRole('kepala_divisi')
            && $user->can('permit.approve.division')
            && $user->division_id !== null
            && $exitPermit->division_id === $user->division_id
            && $exitPermit->status === PermitStatus::MenungguKadiv;
    }

    /**
     * Determine whether the user can approve or reject at the HRD stage.
     */
    public function approveHrd(User $user, ExitPermit $exitPermit): bool
    {
        return $user->hasRole('hrd')
            && $user->can('permit.approve.hrd')
            && $exitPermit->status === PermitStatus::MenungguHrd;
    }

    /**
     * Determine whether the user can approve or reject at the permit's current stage.
     */
    public function decide(User $user, ExitPermit $exitPermit): bool
    {
        return $this->approveDivision($user, $exitPermit)
            || $this->approveHrd($user, $exitPermit);
    }

    /**
     * Determine whether the user can request return confirmation.
     */
    public function requestReturn(User $user, ExitPermit $exitPermit): bool
    {
        return $user->hasRole('karyawan')
            && $exitPermit->user_id === $user->id
            && in_array($exitPermit->status, [
                PermitStatus::Disetujui,
                PermitStatus::SedangKeluar,
            ], true);
    }

    /**
     * Determine whether the user can record actual departure or return times.
     */
    public function recordTime(User $user, ExitPermit $exitPermit): bool
    {
        return $user->hasRole('admin')
            && $user->can('permit.record-time')
            && in_array($exitPermit->status, [
                PermitStatus::Disetujui,
                PermitStatus::SedangKeluar,
                PermitStatus::MenungguKonfirmasiKembali,
            ], true);
    }
}
