<?php

namespace App\Console\Commands;

use App\Models\ExternalEvent;
use App\Models\ExternalRanking;
use App\Services\ExternalEvents\ExternalEventStore;
use App\Services\PadelApi;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class ImportPadelApi extends Command
{
    protected $signature = 'external:padel-api {--fresh : Skip the 12 hour cache} {--if-empty : Import only when no external events are stored}';

    protected $description = 'Import padel tournaments for the next 30 days and the top 10 rankings';

    public function handle(PadelApi $api, ExternalEventStore $store): int
    {
        if ($this->option('if-empty') && ExternalEvent::query()->exists()) {
            return self::SUCCESS;
        }

        if (! $api->enabled()) {
            Log::warning('Padel API key is missing. Skipping external:padel-api.');
            $this->warn('PADEL_API_KEY is not set.');

            return self::SUCCESS;
        }

        try {
            $count = $this->import($api, $store, (bool) $this->option('fresh'));
        } catch (Throwable $exception) {
            Log::warning('Padel API import failed.', ['message' => $exception->getMessage()]);
            $this->warn($exception->getMessage());

            return self::SUCCESS;
        }

        if ($count === null) {
            $this->warn('The API did not return tournaments.');

            return self::SUCCESS;
        }

        $this->info('Imported '.$count.' tournaments.');

        return self::SUCCESS;
    }

    private function import(PadelApi $api, ExternalEventStore $store, bool $fresh): ?int
    {
        $today = now()->timezone('Europe/Riga')->toDateString();
        $until = now()->timezone('Europe/Riga')->addDays(30)->toDateString();
        $payload = $api->tournaments($today, $until, $fresh);

        if ($payload === null) {
            return null;
        }

        $rows = is_array($payload['data'] ?? null) ? $payload['data'] : [];
        $count = 0;

        foreach ($rows as $row) {
            if (! is_array($row) || ! isset($row['id'], $row['name'], $row['start_date'])) {
                continue;
            }

            $status = ($row['status'] ?? '') === 'cancelled' ? 'skipped' : 'published';
            $venue = is_array($row['venue'] ?? null) ? ($row['venue']['name'] ?? null) : null;

            $store->upsert([
                'source' => 'padel_api',
                'source_id' => (string) $row['id'],
                'title' => (string) $row['name'],
                'sport' => 'padel',
                'category' => isset($row['level']) ? (string) $row['level'] : null,
                'starts_at' => ExternalEventStore::day((string) $row['start_date']),
                'ends_at' => isset($row['end_date']) ? ExternalEventStore::day((string) $row['end_date']) : null,
                'city' => isset($row['location']) ? (string) $row['location'] : null,
                'country' => isset($row['country']) ? (string) $row['country'] : null,
                'venue' => is_string($venue) ? $venue : null,
                'url' => $this->url($row),
                'raw' => $row,
            ], $status);

            $count++;
        }

        $store->refreshLiveFlags();
        $this->rankings($api, 'men', $fresh);
        $this->rankings($api, 'women', $fresh);

        return $count;
    }

    private function rankings(PadelApi $api, string $gender, bool $fresh): void
    {
        $payload = $api->rankings($gender, $fresh);

        if ($payload === null || ! is_array($payload['data'] ?? null)) {
            Log::warning('Padel API rankings were unavailable.', ['gender' => $gender]);

            return;
        }

        ExternalRanking::query()->where('source', 'padel_api')->where('gender', $gender)->delete();

        $fetched = now();

        foreach (array_slice($payload['data'], 0, 10) as $row) {
            if (! is_array($row) || ! isset($row['name'])) {
                continue;
            }

            $rank = $this->number($row['ranking'] ?? null);

            if ($rank === null) {
                continue;
            }

            ExternalRanking::query()->create([
                'source' => 'padel_api',
                'gender' => $gender,
                'rank' => $rank,
                'player_name' => (string) $row['name'],
                'country' => isset($row['nationality']) ? (string) $row['nationality'] : null,
                'points' => $this->number($row['points'] ?? null),
                'movement' => $this->number($row['ranking_diff'] ?? null),
                'fetched_at' => $fetched,
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function url(array $row): ?string
    {
        $url = $row['url'] ?? null;

        if (is_string($url) && str_starts_with($url, 'http')) {
            return $url;
        }

        $self = $row['self'] ?? null;

        if (is_string($self) && str_starts_with($self, 'http')) {
            return $self;
        }

        if (is_string($self) && str_starts_with($self, '/')) {
            return 'https://padelapi.org'.$self;
        }

        return null;
    }

    private function number(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value;
        }

        if (is_string($value) && preg_match('/^-?\d+$/', $value) === 1) {
            return (int) $value;
        }

        return null;
    }
}
