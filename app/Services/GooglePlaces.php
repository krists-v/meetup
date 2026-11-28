<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class GooglePlaces
{
    private const AUTOCOMPLETE_URL = 'https://places.googleapis.com/v1/places:autocomplete';

    private const FIELD_MASK = 'id,displayName,formattedAddress,location,googleMapsUri,websiteUri,nationalPhoneNumber,regularOpeningHours,rating,userRatingCount';

    /**
     * @return list<array{id: string, name: string, address: string}>
     */
    public function autocomplete(string $query, string $sessionToken): array
    {
        $query = trim($query);

        if (! $this->enabled() || mb_strlen($query) < 3) {
            return [];
        }

        $body = [
            'input' => $query,
            'includedRegionCodes' => ['lv'],
            'locationBias' => [
                'circle' => [
                    'center' => [
                        'latitude' => 56.9496,
                        'longitude' => 24.1052,
                    ],
                    'radius' => 50000.0,
                ],
            ],
        ];

        if ($this->validSession($sessionToken)) {
            $body['sessionToken'] = $sessionToken;
        }

        try {
            $response = Http::timeout(5)
                ->withHeaders(['X-Goog-Api-Key' => $this->key()])
                ->acceptJson()
                ->post(self::AUTOCOMPLETE_URL, $body);
        } catch (ConnectionException) {
            return [];
        }

        if (! $response->successful()) {
            return [];
        }

        $results = [];

        foreach ($response->json('suggestions') ?? [] as $suggestion) {
            $prediction = $suggestion['placePrediction'] ?? null;

            if (! is_array($prediction)) {
                continue;
            }

            $id = $prediction['placeId'] ?? null;
            $name = $prediction['structuredFormat']['mainText']['text'] ?? null;
            $address = $prediction['structuredFormat']['secondaryText']['text'] ?? '';

            if (! is_string($id) || ! $this->validPlaceId($id) || ! is_string($name) || $name === '') {
                continue;
            }

            $results[] = [
                'id' => $id,
                'name' => $name,
                'address' => is_string($address) ? $address : '',
            ];
        }

        return $results;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function details(string $placeId, string $sessionToken): ?array
    {
        if (! $this->enabled() || ! $this->validPlaceId($placeId)) {
            return null;
        }

        $cacheKey = 'places.details.'.$placeId;
        $cached = Cache::get($cacheKey);

        if (is_array($cached)) {
            return $cached;
        }

        $fresh = $this->fetchDetails($placeId, $sessionToken);

        if ($fresh === null) {
            return null;
        }

        Cache::put($cacheKey, $fresh, now()->addDays(7));

        return $fresh;
    }

    /**
     * Columns to merge onto an event. Location is included only when details succeed.
     *
     * @return array<string, mixed>
     */
    public function columnsForSave(?string $placeId, ?string $sessionToken): array
    {
        if (! filled($placeId)) {
            return self::blank();
        }

        return $this->details($placeId, (string) $sessionToken) ?? self::blank();
    }

    /**
     * @return array<string, null>
     */
    public static function blank(): array
    {
        return [
            'place_id' => null,
            'place_name' => null,
            'place_address' => null,
            'place_lat' => null,
            'place_lng' => null,
            'place_maps_url' => null,
            'place_website' => null,
            'place_phone' => null,
            'place_rating' => null,
            'place_rating_count' => null,
            'place_hours' => null,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function fetchDetails(string $placeId, string $sessionToken): ?array
    {
        $url = 'https://places.googleapis.com/v1/places/'.rawurlencode($placeId);

        if ($this->validSession($sessionToken)) {
            $url .= '?sessionToken='.rawurlencode($sessionToken);
        }

        try {
            $response = Http::timeout(5)
                ->withHeaders([
                    'X-Goog-Api-Key' => $this->key(),
                    'X-Goog-FieldMask' => self::FIELD_MASK,
                ])
                ->acceptJson()
                ->get($url);
        } catch (ConnectionException) {
            return null;
        }

        if (! $response->successful()) {
            return null;
        }

        $name = $response->json('displayName.text');

        if (! is_string($name) || $name === '') {
            return null;
        }

        $address = $response->json('formattedAddress');
        $address = is_string($address) ? $address : '';
        $hours = $response->json('regularOpeningHours');
        $rating = $response->json('rating');
        $count = $response->json('userRatingCount');
        $latitude = $response->json('location.latitude');
        $longitude = $response->json('location.longitude');

        return [
            'place_id' => $placeId,
            'place_name' => Str::limit($name, 255, ''),
            'place_address' => Str::limit($address, 255, ''),
            'place_lat' => is_numeric($latitude) ? $latitude : null,
            'place_lng' => is_numeric($longitude) ? $longitude : null,
            'place_maps_url' => $this->stringOrNull($response->json('googleMapsUri')),
            'place_website' => $this->stringOrNull($response->json('websiteUri')),
            'place_phone' => $this->stringOrNull($response->json('nationalPhoneNumber')),
            'place_rating' => is_numeric($rating) ? $rating : null,
            'place_rating_count' => is_numeric($count) ? (int) $count : null,
            'place_hours' => is_array($hours) ? $hours : null,
            'location' => $this->locationLine($name, $address),
        ];
    }

    private function locationLine(string $name, string $address): string
    {
        $line = trim($address === '' ? $name : $name.', '.$address);

        return Str::limit($line, 255, '');
    }

    private function stringOrNull(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        return Str::limit(trim($value), 2048, '');
    }

    private function enabled(): bool
    {
        return $this->key() !== '';
    }

    private function key(): string
    {
        return trim((string) config('services.google.places_key'));
    }

    private function validPlaceId(string $placeId): bool
    {
        return preg_match('/^[A-Za-z0-9_-]{1,255}$/', $placeId) === 1;
    }

    private function validSession(string $sessionToken): bool
    {
        return Str::isUuid($sessionToken);
    }
}
