<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DialLog extends Model
{
    protected $fillable = ['retention_case_id', 'officer_id', 'outcome', 'talk_seconds', 'caller_id_used', 'note'];

    public function retentionCase(): BelongsTo
    {
        return $this->belongsTo(RetentionCase::class);
    }

    public function officer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'officer_id');
    }
}
