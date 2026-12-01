<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RetentionTask extends Model
{
    protected $fillable = ['retention_case_id', 'type', 'due_at', 'status'];

    protected function casts(): array
    {
        return [
            'due_at' => 'datetime',
        ];
    }

    public function retentionCase(): BelongsTo
    {
        return $this->belongsTo(RetentionCase::class);
    }
}
