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
     * (user agent + screen + timezone), and location. The exact GPS
     * coordinates are reverse-geocoded into city/region/country + the
     * full street address, so the place is complete on any IP — even
     * localhost/private IPs where an IP lookup can return nothing.
     * A repeat login from the same place reuses the saved place and
     * never calls a lookup service again.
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
            'address' => $location['address'],
            'location_source' => $location['source'],
            'timezone' => $request->input('timezone'),
            'screen_resolution' => $request->input('screen_resolution'),
        ]);
    }

    /**
     * @return array{city: ?string, region: ?string, country: ?string, country_code: ?string, latitude: ?float, longitude: ?float, address: ?string, source: ?string}
     */
    private function resolveLocation(Request $request, string $ip): array
    {
        $empty = [
            'city' => null, 'region' => null, 'country' => null, 'country_code' => null,
            'latitude' => null, 'longitude' => null, 'address' => null, 'source' => null,
        ];

        $browserLat = $this->numericInput($request->input('geo_lat'));
        $browserLng = $this->numericInput($request->input('geo_lng'));

        // Last known place for this IP, reused only while the user is
        // still in the same place (GPS within 1 km) — repeat logins from
        // the same place never call a lookup service again.
        $known = LoginActivity::query()
            ->where('ip_address', $ip)
            ->whereNotNull('city')
            ->latest('id')
            ->first(['city', 'region', 'country', 'country_code', 'latitude', 'longitude', 'address']);

        $location = $empty;

        if ($known !== null && $this->samePlace($known, $browserLat, $browserLng)) {
            $location = [
                'city' => $known->city,
                'region' => $known->region,
                'country' => $known->country,
                'country_code' => $known->country_code,
                'latitude' => $known->latitude !== null ? (float) $known->latitude : null,
                'longitude' => $known->longitude !== null ? (float) $known->longitude : null,
                'address' => $known->address,
                'source' => 'ip',
            ];
        }

        // No saved place (or the user moved): exact GPS first — reverse-geocode
        // the coordinates into city/region/country + the full street address.
        // This works on any IP, even localhost/private IPs where an IP lookup
        // can never return a place.
        if ($location['city'] === null && $browserLat !== null && $browserLng !== null) {
            $location = array_merge($empty, $this->reverseGeocode($browserLat, $browserLng));
        }

        // Last resort: IP lookup for a public IP (fills any fields still empty).
        if ($location['city'] === null && $this->isPublicIp($ip)) {
            foreach ($this->lookupIp($ip) as $key => $value) {
                $location[$key] ??= $value;
            }
        }

        // Browser GPS coordinates are the accurate position; they override
        // any IP-based coordinates.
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
     * Free reverse geocoding (OpenStreetMap Nominatim, no key): turns exact
     * GPS coordinates into city/region/country + the full street address.
     *
     * @return array{city: ?string, region: ?string, country: ?string, country_code: ?string, address: ?string}
     */
    private function reverseGeocode(float $lat, float $lng): array
    {
        $empty = [
            'city' => null, 'region' => null, 'country' => null,
            'country_code' => null, 'address' => null,
        ];

        try {
            $response = Http::timeout(3)
                ->withHeaders(['User-Agent' => 'TheGoldStandardCRM/1.0'])
                ->get('https://nominatim.openstreetmap.org/reverse', [
                    'format' => 'jsonv2',
                    'lat' => $lat,
                    'lon' => $lng,
                    'zoom' => 18,
                    'addressdetails' => 1,
                    'accept-language' => 'en',
                ]);

            if (! $response->successful()) {
                return $empty;
            }

            $address = $response->json('address');

            if (! is_array($address)) {
                return $empty;
            }

            return [
                'city' => $address['city'] ?? $address['town'] ?? $address['village'] ?? $address['municipality'] ?? $address['county'] ?? null,
                'region' => $address['state'] ?? null,
                'country' => $address['country'] ?? null,
                'country_code' => isset($address['country_code']) ? strtoupper($address['country_code']) : null,
                'address' => $response->json('display_name'),
            ];
        } catch (Throwable) {
            return $empty;
        }
    }

    /**
     * Same place as the saved record? No GPS (defensive path only — login
     * now requires it) reuses the saved place; with GPS, within 1 km counts
     * as the same place, further away means the user moved.
     */
    private function samePlace(LoginActivity $known, ?float $lat, ?float $lng): bool
    {
        if ($lat === null || $lng === null) {
            return true;
        }

        if ($known->latitude === null || $known->longitude === null) {
            return false;
        }

        return $this->distanceKm((float) $known->latitude, (float) $known->longitude, $lat, $lng) < 1;
    }

    private function distanceKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadiusKm = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 2 * $earthRadiusKm * asin(min(1, sqrt($a)));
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
