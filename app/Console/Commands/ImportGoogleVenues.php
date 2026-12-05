<?php

namespace App\Console\Commands;

use App\Models\Venue;
use App\Services\GooglePlaces;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ImportGoogleVenues extends Command
{
    protected $signature = 'venues:import-google';

    protected $description = 'Import Riga tennis and padel venues from Google Places';

    /**
     * @var array<string, string>
     */
    private const QUERIES = [
        'padel Riga' => 'padel',
        'tennis court Riga' => 'tennis',
        'tennis club Riga' => 'tennis',
    ];

    public function handle(GooglePlaces $places): int
    {
        if (! $places->ready()) {
            Log::warning('GOOGLE_PLACES_API_KEY is missing. Skipping venues:import-google.');
            $this->warn('GOOGLE_PLACES_API_KEY is not set.');

            return self::SUCCESS;
        }

        $saved = 0;

        foreach (self::QUERIES as $query => $sport) {
            $rows = $places->searchText($query);

            if ($rows === null) {
                Log::warning('Google venue search failed.', ['query' => $query]);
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
