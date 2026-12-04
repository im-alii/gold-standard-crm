<?php

namespace App\Services;

use App\Models\LoginActivity;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Throwable;

class LoginActivityRecorder
{
    /**
     * Record one login the moment it happens: IP, browser fingerprint
     * (user agent + screen + timezone), and location. Browser GPS
     * coordinates win when the login page captured them; otherwise the
     * city/country come from an IP lookup (cached per IP, so a repeat
     * IP never hits the lookup service twice).
     */
    public function record(Request $request, User $user): void
    {
        $ip = $request->ip() ?? 'unknown';
        $parsed = $this->parseUserAgent($request->userAgent() ?? '');
        $location = $this->resolveLocation($request, $ip);

        LoginActivity::create([
            'user_id' => $user->id,
            'ip_address' => $ip,
            'user_agent' => $request->userAgent(),
            'browser' => $parsed['browser'],
            'platform' => $parsed['platform'],
            'device' => $parsed['device'],
            'city' => $location['city'],
            'region' => $location['region'],
            'country' => $location['country'],
            'country_code' => $location['country_code'],
            'latitude' => $location['latitude'],
            'longitude' => $location['longitude'],
            'location_source' => $location['source'],
            'timezone' => $request->input('timezone'),
            'screen_resolution' => $request->input('screen_resolution'),
        ]);
    }

    /**
     * @return array{city: ?string, region: ?string, country: ?string, country_code: ?string, latitude: ?float, longitude: ?float, source: ?string}
     */
    private function resolveLocation(Request $request, string $ip): array
    {
        $empty = [
            'city' => null, 'region' => null, 'country' => null, 'country_code' => null,
            'latitude' => null, 'longitude' => null, 'source' => null,
        ];

        $browserLat = $this->numericInput($request->input('geo_lat'));
        $browserLng = $this->numericInput($request->input('geo_lng'));

        // Reuse the last known location for this IP so repeat logins
        // from the same place never call the lookup service again.
        $known = LoginActivity::query()
            ->where('ip_address', $ip)
            ->whereNotNull('city')
            ->latest('id')
            ->first(['city', 'region', 'country', 'country_code', 'latitude', 'longitude']);

        $location = $empty;

        if ($known !== null) {
            $location = [
                'city' => $known->city,
                'region' => $known->region,
                'country' => $known->country,
                'country_code' => $known->country_code,
                'latitude' => $known->latitude !== null ? (float) $known->latitude : null,
                'longitude' => $known->longitude !== null ? (float) $known->longitude : null,
                'source' => 'ip',
            ];
        } elseif ($this->isPublicIp($ip)) {
            $location = array_merge($empty, $this->lookupIp($ip));
        }

        // Browser GPS coordinates are the accurate position; they
        // override the IP-based coordinates but keep the IP city/country.
        if ($browserLat !== null && $browserLng !== null) {
            $location['latitude'] = $browserLat;
            $location['longitude'] = $browserLng;
            $location['source'] = 'browser';
        } elseif ($location['city'] !== null) {
            $location['source'] = 'ip';
        }

        return $location;
    }

    /**
     * Free IP lookup (no key): country, region, city, lat/lon, timezone.
     * City-level accuracy only — an IP never resolves to a street address.
     *
     * @return array{city: ?string, region: ?string, country: ?string, country_code: ?string, latitude: ?float, longitude: ?float}
     */
    private function lookupIp(string $ip): array
    {
        $empty = [
            'city' => null, 'region' => null, 'country' => null,
            'country_code' => null, 'latitude' => null, 'longitude' => null,
        ];

        try {
            $response = Http::timeout(3)->get('http://ip-api.com/json/'.$ip, [
                'fields' => 'status,country,countryCode,regionName,city,lat,lon,timezone',
            ]);

            if (! $response->successful()) {
                return $empty;
            }

            $data = $response->json();

            if (($data['status'] ?? null) !== 'success') {
                return $empty;
            }

            return [
                'city' => $data['city'] ?? null,
                'region' => $data['regionName'] ?? null,
                'country' => $data['country'] ?? null,
                'country_code' => $data['countryCode'] ?? null,
                'latitude' => isset($data['lat']) ? (float) $data['lat'] : null,
                'longitude' => isset($data['lon']) ? (float) $data['lon'] : null,
            ];
        } catch (Throwable) {
            return $empty;
        }
    }

    private function isPublicIp(string $ip): bool
    {
        return filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        ) !== false;
    }

    private function numericInput(mixed $value): ?float
    {
        return is_numeric($value) ? (float) $value : null;
    }

    /**
     * @return array{browser: string, platform: string, device: string}
     */
    private function parseUserAgent(string $userAgent): array
    {
        $browser = 'Unknown';

        if (str_contains($userAgent, 'Edg/')) {
            $browser = 'Edge';
        } elseif (str_contains($userAgent, 'OPR/') || str_contains($userAgent, 'Opera')) {
            $browser = 'Opera';
        } elseif (str_contains($userAgent, 'Chrome/')) {
            $browser = 'Chrome';
        } elseif (str_contains($userAgent, 'Firefox/')) {
            $browser = 'Firefox';
        } elseif (str_contains($userAgent, 'Safari/')) {
            $browser = 'Safari';
        }

        $platform = 'Unknown';

        if (str_contains($userAgent, 'Windows')) {
            $platform = 'Windows';
        } elseif (str_contains($userAgent, 'Android')) {
            $platform = 'Android';
        } elseif (str_contains($userAgent, 'iPhone') || str_contains($userAgent, 'iPad')) {
            $platform = 'iOS';
        } elseif (str_contains($userAgent, 'Mac OS X')) {
            $platform = 'macOS';
        } elseif (str_contains($userAgent, 'Linux')) {
            $platform = 'Linux';
        }

        $device = 'Desktop';

        if (str_contains($userAgent, 'Mobi') || str_contains($userAgent, 'iPhone')) {
            $device = 'Mobile';
        } elseif (str_contains($userAgent, 'iPad') || str_contains($userAgent, 'Tablet')) {
            $device = 'Tablet';
        }

        return ['browser' => $browser, 'platform' => $platform, 'device' => $device];
    }
}
