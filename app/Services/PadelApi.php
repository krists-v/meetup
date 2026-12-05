<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PadelApi
{
    public function enabled(): bool
    {
        return filled(config('services.padelapi.key'));
    }

    /**
     * @return array<string, mixed>|null
     */
    public function tournaments(string $afterDate, string $beforeDate, bool $fresh = false): ?array
    {
        $first = $this->get('/tournaments', [
            'after_date' => $afterDate,
            'before_date' => $beforeDate,
            'sort_by' => 'start_date',
            'order_by' => 'asc',
            'per_page' => 50,
            'page' => 1,
        ], $fresh);

        if ($first === null) {
            return null;
        }

        $lastPage = (int) ($first['meta']['last_page'] ?? 1);

        if ($lastPage < 2) {
            return $first;
        }

        $second = $this->get('/tournaments', [
            'after_date' => $afterDate,
            'before_date' => $beforeDate,
            'sort_by' => 'start_date',
            'order_by' => 'asc',
            'per_page' => 50,
            'page' => 2,
        ], $fresh);

        if ($second === null) {
            return $first;
        }

        $first['data'] = array_merge($first['data'] ?? [], $second['data'] ?? []);

        return $first;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function rankings(string $category, bool $fresh = false): ?array
    {
        return $this->get('/rankings', [
            'type' => 'official',
            'category' => $category,
            'sort_by' => 'ranking',
            'order_by' => 'asc',
            'per_page' => 10,
        ], $fresh);
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>|null
     */
    private function get(string $path, array $query, bool $fresh): ?array
    {
        $cacheKey = 'padelapi:'.md5($path.'|'.json_encode($query));

        if (! $fresh && Cache::has($cacheKey)) {
            $cached = Cache::get($cacheKey);

            return is_array($cached) ? $cached : null;
        }

        try {
            $response = Http::withToken((string) config('services.padelapi.key'))
                ->acceptJson()
                ->timeout(10)
                ->get(rtrim((string) config('services.padelapi.url'), '/').$path, $query);
        } catch (ConnectionException $exception) {
            Log::warning('Padel API request failed.', [
                'path' => $path,
                'message' => $exception->getMessage(),
            ]);

            return null;
        }

        if (! $response->successful()) {
            Log::warning('Padel API returned an error.', [
                'path' => $path,
                'status' => $response->status(),
            ]);

            return null;
        }

        $json = $response->json();

        if (! is_array($json)) {
            return null;
        }

        Cache::put($cacheKey, $json, now()->addHours(12));

        return $json;
    }
}
