<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RetentionCase extends Model
{
    protected $fillable = ['policy_id', 'officer_id', 'risk_level', 'status'];

    public function policy(): BelongsTo
    {
        return $this->belongsTo(Policy::class);
    }

    public function officer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'officer_id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(RetentionTask::class);
    }

    public function dialLogs(): HasMany
    {
        return $this->hasMany(DialLog::class);
    }
}
