<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Audit extends Model
{
    protected $fillable = ['user_id', 'action', 'entity', 'entity_id', 'old_value', 'new_value', 'source', 'note'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
