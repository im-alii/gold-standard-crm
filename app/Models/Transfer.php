<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Transfer extends Model
{
    protected $fillable = [
        'lead_id', 'vendor_id', 'agent_id', 'shared_did', 'status',
        'external_call_id', 'failure_reason', 'reserved_at', 'answered_at', 'ended_at',
    ];

    protected function casts(): array
    {
        return [
            'reserved_at' => 'datetime',
            'answered_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class);
    }

    public function callLegs(): HasMany
    {
        return $this->hasMany(CallLeg::class);
    }

    public function callLogs(): HasMany
    {
        return $this->hasMany(CallLog::class);
    }

    public function queueEntry(): HasOne
    {
        return $this->hasOne(QueueEntry::class);
    }

    public function oneTimeSecretRecord(): HasOne
    {
        return $this->hasOne(OneTimeSecretRecord::class);
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            'answered', 'joined' => 'badge-status-active',
            'failed' => 'badge-status-danger',
            'disconnected', 'cancelled' => 'badge-status-muted',
            default => 'badge-status-info',
        };
    }
}
