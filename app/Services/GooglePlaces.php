<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class GooglePlaces
{
    private const AUTOCOMPLETE_URL = 'https://places.googleapis.com/v1/places:autocomplete';

    /**
     * @var array{status: int|null, google_status: string|null, reason: string|null, message: string|null}
     */
    private array $lastFailure = [
        'status' => null,
        'google_status' => null,
        'reason' => null,
        'message' => null,
    ];

    /**
     * @var array{status: int|null, google_status: string|null, reason: string|null, message: string|null, places: int}
     */
    private array $lastSearch = [
        'status' => null,
        'google_status' => null,
        'reason' => null,
        'message' => null,
        'places' => 0,
    ];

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
     * Text Search (New). Returns place id, name, and coordinates only.
     *
     * @return list<array{id: string, name: string, lat: float, lng: float}>|null
     */
    public function searchText(string $query): ?array
    {
        $this->clearFailure();

        if (! $this->enabled()) {
            $this->lastFailure['message'] = 'Places key is missing.';
            $this->noteSearch(null, 0);

            return null;
        }

        try {
            $response = Http::timeout(10)
                ->withHeaders([
                    'X-Goog-Api-Key' => $this->key(),
                    'X-Goog-FieldMask' => 'places.id,places.displayName,places.location',
                ])
                ->acceptJson()
                ->post('https://places.googleapis.com/v1/places:searchText', [
                    'textQuery' => $query,
                    'regionCode' => 'lv',
                    'pageSize' => 20,
                    'locationBias' => [
                        'circle' => [
                            'center' => ['latitude' => 56.9496, 'longitude' => 24.1052],
                            'radius' => 25000.0,
                        ],
                    ],
                ]);
        } catch (ConnectionException $exception) {
            $this->rememberFailure($exception);
            $this->noteSearch(null, 0);
            $this->logFailure('Google venue search failed.', ['query' => $query]);

            return null;
        }

        if (! $response->successful()) {
            $this->rememberFailure($response);
            $this->noteSearch($response->status(), 0);
            $this->logFailure('Google venue search failed.', ['query' => $query]);

            return null;
        }

        $places = $response->json('places');
        $this->noteSearch($response->status(), is_array($places) ? count($places) : 0);

        if (! is_array($places)) {
            return [];
        }

        $rows = [];

        foreach ($places as $place) {
            if (! is_array($place)) {
                continue;
            }

            $id = is_string($place['id'] ?? null) ? $place['id'] : '';
            $name = is_string($place['displayName']['text'] ?? null) ? $place['displayName']['text'] : '';
            $lat = $place['location']['latitude'] ?? null;
            $lng = $place['location']['longitude'] ?? null;

            if (! $this->validPlaceId($id) || $name === '' || ! is_numeric($lat) || ! is_numeric($lng)) {
                continue;
            }

            $rows[] = [
                'id' => $id,
                'name' => mb_substr($name, 0, 255),
                'lat' => (float) $lat,
                'lng' => (float) $lng,
            ];
        }

        return $rows;
    }

    /**
     * Live Place Details for a venue card. Not stored and not cached.
     *
     * @return array<string, mixed>|null
     */
    public function liveCard(string $placeId): ?array
    {
        $this->clearFailure();

        if (! $this->enabled() || ! $this->validPlaceId($placeId)) {
            return null;
        }

        try {
            $response = Http::timeout(10)
                ->withHeaders([
                    'X-Goog-Api-Key' => $this->key(),
                    'X-Goog-FieldMask' => 'formattedAddress,rating,userRatingCount,regularOpeningHours,nationalPhoneNumber,websiteUri,googleMapsUri,photos',
                ])
                ->acceptJson()
                ->get('https://places.googleapis.com/v1/places/'.rawurlencode($placeId));
        } catch (ConnectionException $exception) {
            $this->rememberFailure($exception);
            $this->logFailure('Google venue details failed.', ['place_id' => $placeId]);

            return null;
        }

        if (! $response->successful()) {
            $this->rememberFailure($response);
            $this->logFailure('Google venue details failed.', ['place_id' => $placeId]);

            return null;
        }

        $place = $response->json();

        if (! is_array($place)) {
            return null;
        }

        $hours = $place['regularOpeningHours']['weekdayDescriptions'] ?? [];

        return [
            'address' => is_string($place['formattedAddress'] ?? null) ? $place['formattedAddress'] : null,
            'rating' => is_numeric($place['rating'] ?? null) ? (float) $place['rating'] : null,
            'rating_count' => is_numeric($place['userRatingCount'] ?? null) ? (int) $place['userRatingCount'] : null,
            'open_now' => is_bool($place['regularOpeningHours']['openNow'] ?? null) ? $place['regularOpeningHours']['openNow'] : null,
            'hours' => is_array($hours) ? array_values(array_filter($hours, 'is_string')) : [],
            'phone' => is_string($place['nationalPhoneNumber'] ?? null) ? $place['nationalPhoneNumber'] : null,
            'website' => is_string($place['websiteUri'] ?? null) ? $place['websiteUri'] : null,
            'maps_url' => is_string($place['googleMapsUri'] ?? null) ? $place['googleMapsUri'] : null,
            'photos' => $this->livePhotos(is_array($place['photos'] ?? null) ? $place['photos'] : []),
        ];
    }

    /**
     * Fresh coordinates only. Used by the monthly refresh.
     *
     * @return array{lat: float, lng: float}|null
     */
    public function coordinates(string $placeId): ?array
    {
        $this->clearFailure();

        if (! $this->enabled() || ! $this->validPlaceId($placeId)) {
            return null;
        }

        try {
            $response = Http::timeout(10)
                ->withHeaders([
                    'X-Goog-Api-Key' => $this->key(),
                    'X-Goog-FieldMask' => 'location',
                ])
                ->acceptJson()
                ->get('https://places.googleapis.com/v1/places/'.rawurlencode($placeId));
        } catch (ConnectionException $exception) {
            $this->rememberFailure($exception);

            return null;
        }

        if (! $response->successful()) {
            $this->rememberFailure($response);

            return null;
        }

        $lat = $response->json('location.latitude');
        $lng = $response->json('location.longitude');

        if (! is_numeric($lat) || ! is_numeric($lng)) {
            return null;
        }

        return ['lat' => (float) $lat, 'lng' => (float) $lng];
    }

    public function ready(): bool
    {
        return $this->enabled();
    }

    /**
     * Up to three keyless photo URIs. Not stored.
     *
     * @param  list<mixed>  $photos
     * @return list<array{uri: string, authors: list<array{name: string, uri: ?string}>}>
     */
    private function livePhotos(array $photos): array
    {
        $ready = [];

        foreach ($photos as $photo) {
            if (count($ready) === 3) {
                break;
            }

            if (! is_array($photo)) {
                continue;
            }

            $name = is_string($photo['name'] ?? null) ? $photo['name'] : '';

            if (preg_match('#^places/[A-Za-z0-9_-]+/photos/[A-Za-z0-9_-]+$#', $name) !== 1) {
                continue;
            }

            $uri = $this->photoUri($name);

            if ($uri === null) {
                continue;
            }

            $ready[] = [
                'uri' => $uri,
                'authors' => $this->photoAuthors($photo['authorAttributions'] ?? []),
            ];
        }

        return $ready;
    }

    private function photoUri(string $name): ?string
    {
        try {
            $response = Http::timeout(10)
                ->withHeaders(['X-Goog-Api-Key' => $this->key()])
                ->acceptJson()
                ->get('https://places.googleapis.com/v1/'.$name.'/media', [
                    'maxWidthPx' => 800,
                    'skipHttpRedirect' => 'true',
                ]);
        } catch (ConnectionException $exception) {
            $this->rememberFailure($exception);
            $this->logFailure('Google venue photo failed.', ['photo' => $name]);

            return null;
        }

        if (! $response->successful()) {
            $this->rememberFailure($response);
            $this->logFailure('Google venue photo failed.', ['photo' => $name]);

            return null;
        }

        $uri = $response->json('photoUri');

        return is_string($uri) && str_starts_with($uri, 'https://') ? $uri : null;
    }

    /**
     * @return list<array{name: string, uri: ?string}>
     */
    private function photoAuthors(mixed $attributions): array
    {
        if (! is_array($attributions)) {
            return [];
        }

        $authors = [];

        foreach ($attributions as $author) {
            if (! is_array($author)) {
                continue;
            }

            $name = is_string($author['displayName'] ?? null) ? trim($author['displayName']) : '';

            if ($name === '') {
                continue;
            }

            $uri = $author['uri'] ?? null;

            $authors[] = [
                'name' => $name,
                'uri' => is_string($uri) && str_starts_with($uri, 'https://') ? $uri : null,
            ];
        }

        return $authors;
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
        } catch (ConnectionException $exception) {
            $this->rememberFailure($exception);
            $this->logFailure('Google place details failed.', ['place_id' => $placeId]);

            return null;
        }

        if (! $response->successful()) {
            $this->rememberFailure($response);
            $this->logFailure('Google place details failed.', ['place_id' => $placeId]);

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

    /**
     * @return array{status: int|null, google_status: string|null, reason: string|null, message: string|null}
     */
    public function lastFailure(): array
    {
        return $this->lastFailure;
    }

    /**
     * @return array{status: int|null, google_status: string|null, reason: string|null, message: string|null, places: int}
     */
    public function lastSearch(): array
    {
        return $this->lastSearch;
    }

    private function clearFailure(): void
    {
        $this->lastFailure = [
            'status' => null,
            'google_status' => null,
            'reason' => null,
            'message' => null,
        ];
    }

    private function rememberFailure(Response|ConnectionException $result): void
    {
        $status = null;
        $googleStatus = null;
        $reason = null;
        $message = null;

        if ($result instanceof Response) {
            $status = $result->status();
            $errorStatus = $result->json('error.status');
            $errorMessage = $result->json('error.message');
            $googleStatus = is_string($errorStatus) ? $errorStatus : null;
            $reason = $this->googleReason($result);
            $message = is_string($errorMessage) ? $errorMessage : null;
        } else {
            $message = $result->getMessage();
        }

        $this->lastFailure = [
            'status' => $status,
            'google_status' => $googleStatus,
            'reason' => $reason,
            'message' => $this->redact($message),
        ];
    }

    private function noteSearch(?int $status, int $places): void
    {
        $this->lastSearch = [
            'status' => $status,
            'google_status' => $this->lastFailure['google_status'],
            'reason' => $this->lastFailure['reason'],
            'message' => $this->lastFailure['message'],
            'places' => $places,
        ];
    }

    private function googleReason(Response $response): ?string
    {
        $direct = $response->json('error.reason');

        if (is_string($direct) && $direct !== '') {
            return $direct;
        }

        $details = $response->json('error.details');

        if (! is_array($details)) {
            return null;
        }

        foreach ($details as $detail) {
            if (! is_array($detail)) {
                continue;
            }

            $reason = $detail['reason'] ?? null;

            if (is_string($reason) && $reason !== '') {
                return $reason;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function logFailure(string $message, array $context): void
    {
        Log::warning($message, [...$context, ...$this->lastFailure]);
    }

    private function redact(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $key = $this->key();

        if ($key !== '') {
            $value = str_replace($key, '[redacted]', $value);
        }

        return Str::limit($value, 500, '');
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
