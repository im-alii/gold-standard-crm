<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommissionRate extends Model
{
    protected $fillable = [
        'carrier_id', 'product_id', 'payee', 'percentage', 'fixed_amount',
        'advance_rules', 'draft_conditions', 'pay_cycle', 'starts_at', 'ends_at',
    ];

    protected function casts(): array
    {
        return [
            'percentage' => 'decimal:3',
            'fixed_amount' => 'decimal:2',
            'starts_at' => 'date',
            'ends_at' => 'date',
        ];
    }

    public function carrier(): BelongsTo
    {
        return $this->belongsTo(Carrier::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
