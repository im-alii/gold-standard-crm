<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecoveryCase extends Model
{
    protected $fillable = [
        'policy_id', 'chargeback_id', 'assigned_officer_id', 'state',
        'verified_by_id', 'verified_at', 'verification_note',
    ];

    protected function casts(): array
    {
        return [
            'verified_at' => 'datetime',
        ];
    }

    public function policy(): BelongsTo
    {
        return $this->belongsTo(Policy::class);
    }

    public function chargeback(): BelongsTo
    {
        return $this->belongsTo(Chargeback::class);
    }

    public function assignedOfficer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_officer_id');
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by_id');
    }

    public function isSaved(): bool
    {
        return $this->state === 'Recovery Confirmed / Saved';
    }
}
