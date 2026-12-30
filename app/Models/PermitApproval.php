<?php

namespace App\Models;

use App\Enums\ApprovalStage;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['exit_permit_id', 'approver_id', 'tahap', 'keputusan', 'catatan', 'signature_data', 'created_at'])]
class PermitApproval extends Model
{
    public const UPDATED_AT = null;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tahap' => ApprovalStage::class,
            'created_at' => 'datetime',
        ];
    }

    /**
     * Get the exit permit associated with this approval record.
     */
    public function exitPermit(): BelongsTo
    {
        return $this->belongsTo(ExitPermit::class);
    }

    /**
     * Get the user who made this approval decision.
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approver_id');
    }
}
