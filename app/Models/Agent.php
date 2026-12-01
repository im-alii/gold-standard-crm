<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Agent extends Model
{
    protected $fillable = ['user_id', 'team_id', 'status', 'queue_open', 'queue_capacity'];

    protected function casts(): array
    {
        return [
            'queue_open' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function licenses(): HasMany
    {
        return $this->hasMany(AgentLicense::class);
    }

    public function transfers(): HasMany
    {
        return $this->hasMany(Transfer::class);
    }

    public function queueEntries(): HasMany
    {
        return $this->hasMany(QueueEntry::class);
    }

    public function policies(): HasMany
    {
        return $this->hasMany(Policy::class);
    }

    public function isAvailable(): bool
    {
        return $this->status === 'Available';
    }

    /** Agents licensed for a state (+ optional carrier), not suspended or expired. */
    public function scopeLicensedFor($query, string $state, ?int $carrierId = null)
    {
        return $query->whereHas('licenses', function ($q) use ($state, $carrierId) {
            $q->where('state', strtoupper($state))
                ->where('suspended', false)
                ->where(function ($q) {
                    $q->whereNull('expires_at')->orWhere('expires_at', '>=', now()->toDateString());
                });
            if ($carrierId !== null) {
                $q->where('carrier_id', $carrierId);
            }
        });
    }
}
