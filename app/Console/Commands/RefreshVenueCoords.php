<?php

namespace App\Console\Commands;

use App\Models\Venue;
use App\Services\GooglePlaces;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class RefreshVenueCoords extends Command
{
    protected $signature = 'venues:refresh-coords';

    protected $description = 'Refresh venue coordinates that are older than 30 days';

    public function handle(GooglePlaces $places): int
    {
        if (! $places->ready()) {
            Log::warning('GOOGLE_PLACES_API_KEY is missing. Skipping venues:refresh-coords.');
            $this->warn('GOOGLE_PLACES_API_KEY is not set.');

            return self::SUCCESS;
        }

        $updated = 0;

        Venue::query()
            ->where(function ($query): void {
                $query->whereNull('coords_refreshed_at')
                    ->orWhere('coords_refreshed_at', '<=', now()->subDays(30));
            })
            ->orderBy('id')
            ->each(function (Venue $venue) use ($places, &$updated): void {
                $coords = $places->coordinates($venue->google_place_id);

                if ($coords === null) {
                    $failure = $places->lastFailure();
                    Log::warning('Venue coordinate refresh failed.', [
                        'place_id' => $venue->google_place_id,
                        'status' => $failure['status'],
                        'google_status' => $failure['google_status'],
                        'reason' => $failure['reason'],
                        'message' => $failure['message'],
                    ]);

                    return;
                }

                $venue->lat = $coords['lat'];
                $venue->lng = $coords['lng'];
                $venue->coords_refreshed_at = now();
                $venue->save();
                $updated++;
            });

        $this->info('Refreshed '.$updated.' venues.');

        return self::SUCCESS;
    }
}
