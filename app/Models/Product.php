<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Product extends Model
{
    protected $fillable = ['carrier_id', 'name', 'code', 'status'];

    public function carrier(): BelongsTo
    {
        return $this->belongsTo(Carrier::class);
    }
}
