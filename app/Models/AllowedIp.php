<?php

namespace App\Models;

use Database\Factories\AllowedIpFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AllowedIp extends Model
{
    /** @use HasFactory<AllowedIpFactory> */
    use HasFactory;

    protected $fillable = [
        'ip_address', 'label', 'is_active', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * The login gate. While no IP is active the list is off and every IP
     * may log in — otherwise the very first login after enabling it would
     * lock everyone out with no way to add an IP. The moment one active
     * IP exists, only active listed IPs may log in: a valid password
     * from any other IP is refused before it is even checked.
     */
    public static function allowsIp(string $ip): bool
    {
        $allowed = static::where('is_active', true)->pluck('ip_address')->all();

        if ($allowed === []) {
            return true;
        }

        return in_array($ip, $allowed, true);
    }
}
