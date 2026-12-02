<?php

namespace App\Models;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;

class OwnerSetting extends Model
{
    protected $fillable = ['key', 'value'];

    /**
     * All values are stored encrypted, so reading the database alone never
     * exposes a credential (for example the OneTimeSecret API token).
     */
    protected function casts(): array
    {
        return [
            'value' => 'encrypted',
        ];
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        try {
            return static::where('key', $key)->first()?->value ?? $default;
        } catch (DecryptException) {
            // A row written before encryption (or under a rotated key)
            // reads as unset instead of breaking the request.
            return $default;
        }
    }

    public static function set(string $key, ?string $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
    }
}
