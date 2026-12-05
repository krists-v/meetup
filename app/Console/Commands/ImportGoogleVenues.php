<?php

namespace App\Console\Commands;

use App\Models\Venue;
use App\Services\GooglePlaces;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ImportGoogleVenues extends Command
{
    protected $signature = 'venues:import-google {--if-empty : Import only when no venues are stored}';

    protected $description = 'Import Riga venues from Google Places';

    /**
     * Park-wide queries are skipped. They drown the list in places that are not venues.
     *
     * @var array<string, string>
     */
    public const QUERIES = [
        'padel Riga' => 'padel',
        'tennis court Riga' => 'tennis',
        'tennis club Riga' => 'tennis',
        'football pitch Riga' => 'football',
        'basketball court Riga' => 'basketball',
        'volleyball court Riga' => 'volleyball',
        'ice rink Riga' => 'hockey',
        'table tennis club Riga' => 'table-tennis',
        'bowling alley Riga' => 'bowling',
        'climbing gym Riga' => 'climbing',
        'bouldering Riga' => 'climbing',
        'athletics track Riga' => 'running',
        'cycling track Riga' => 'cycling',
        'hiking trail Riga' => 'hiking',
    ];

    public function handle(GooglePlaces $places): int
    {
        if ($this->option('if-empty') && Venue::query()->exists()) {
            $this->info('Venues already imported.');

            return self::SUCCESS;
        }

        if (! $places->ready()) {
            Log::warning('GOOGLE_PLACES_API_KEY is missing. Skipping venues:import-google.');
            $this->warn('GOOGLE_PLACES_API_KEY is not set.');

            return self::SUCCESS;
        }

        $saved = 0;

        foreach (self::QUERIES as $query => $sport) {
            $rows = $places->searchText($query);

            if ($rows === null) {
                $failure = $places->lastFailure();
                Log::warning('Google venue search failed.', [
                    'query' => $query,
                    'status' => $failure['status'],
                    'google_status' => $failure['google_status'],
                    'message' => $failure['message'],
                ]);
                $this->warn('Google search failed for '.$query.'.');

                continue;
            }

            foreach ($rows as $row) {
                $this->upsert($row, $sport);
                $saved++;
            }
        }

        $this->info('Saved '.$saved.' venue matches.');

        return self::SUCCESS;
    }

    /**
     * @param  array{id: string, name: string, lat: float, lng: float}  $row
     */
    private function upsert(array $row, string $sport): void
    {
        $venue = Venue::query()->firstOrNew(['google_place_id' => $row['id']]);
        $sports = array_values(array_unique([...($venue->sports ?? []), $sport]));

        $venue->name = $row['name'];
        $venue->sports = $sports;

        if (! $venue->exists || $venue->coordsAreStale()) {
            $venue->lat = $row['lat'];
            $venue->lng = $row['lng'];
            $venue->coords_refreshed_at = now();
        }

        if (! $venue->exists) {
            $venue->is_visible = true;
        }

        $venue->save();
    }
}
