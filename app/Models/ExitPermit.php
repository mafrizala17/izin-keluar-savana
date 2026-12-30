<?php

namespace App\Models;

use App\Enums\PermitStatus;
use App\Enums\PermitType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'division_id', 'jenis', 'tanggal', 'tujuan', 'alasan', 'rencana_keluar', 'rencana_kembali', 'tidak_kembali'])]
class ExitPermit extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jenis' => PermitType::class,
            'status' => PermitStatus::class,
            'tanggal' => 'date',
            'aktual_keluar' => 'datetime',
            'aktual_kembali' => 'datetime',
            'konfirmasi_kembali_at' => 'datetime',
            'tidak_kembali' => 'boolean',
        ];
    }

    /**
     * Get the employee who submitted this permit.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the division snapshot recorded when this permit was submitted.
     */
    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    /**
     * Get the approval decisions for this permit.
     */
    public function approvals(): HasMany
    {
        return $this->hasMany(PermitApproval::class);
    }

    /**
     * Scope exit permits visible to the given user based on role and division.
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->hasAnyRole(['hrd', 'admin'])) {
            return $query;
        }

        if ($user->hasRole('kepala_divisi')) {
            if ($user->division_id === null) {
                return $query->whereRaw('1 = 0');
            }

            return $query->where('exit_permits.division_id', $user->division_id);
        }

        return $query->where('exit_permits.user_id', $user->id);
    }
}
