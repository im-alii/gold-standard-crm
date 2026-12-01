<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Commission extends Model
{
    protected $fillable = ['policy_id', 'projected_amount', 'received_amount', 'status'];

    protected function casts(): array
    {
        return [
            'projected_amount' => 'decimal:2',
            'received_amount' => 'decimal:2',
        ];
    }

    public function policy(): BelongsTo
    {
        return $this->belongsTo(Policy::class);
    }
}
