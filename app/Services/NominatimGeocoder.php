<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class NominatimGeocoder
{
    /**
     * Look up one address.
     *
     * A coordinate pair means a hit. An empty array means Nominatim answered and found nothing.
     * Null means the lookup did not finish, so the caller should try again later.
     *
     * @return array{lat: float, lng: float}|array{}|null
     */
    public function search(string $query): ?array
    {
        $query = trim($query);

        if ($query === '' || ! config('services.nominatim.enabled')) {
            return null;
        }

        $key = 'nominatim:'.sha1(mb_strtolower($query));

        if (Cache::has($key)) {
            $cached = Cache::get($key);

            return is_array($cached) ? $cached : null;
        }

        try {
            $response = Http::withHeaders([
                'User-Agent' => (string) config('services.nominatim.user_agent'),
                'Accept' => 'application/json',
            ])
                ->connectTimeout(2)
                ->timeout(4)
                ->get('https://nominatim.openstreetmap.org/search', [
                    'q' => $query,
                    'format' => 'jsonv2',
                    'limit' => 1,
                ]);
        } catch (\Throwable) {
            return null;
        }

        if (! $response->successful()) {
            return null;
        }

        $row = $response->json()[0] ?? null;
        $coords = is_array($row) && isset($row['lat'], $row['lon'])
            ? ['lat' => (float) $row['lat'], 'lng' => (float) $row['lon']]
            : [];

        Cache::put($key, $coords, now()->addDays(30));

        return $coords;
    }
}
