<?php

namespace App\Http\Controllers\Admin;

use App\Console\Commands\ImportGoogleVenues;
use App\Http\Controllers\Controller;
use App\Models\Venue;
use App\Services\GooglePlaces;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class VenueController extends Controller
{
    public function index(): View
    {
        $placesKey = trim((string) config('services.google.places_key'));
        $browserKey = trim((string) config('services.google.maps_browser_key'));

        return view('admin.venues', [
            'venues' => Venue::query()->orderBy('name')->get(),
            'visibleCount' => Venue::query()->where('is_visible', true)->count(),
            'hiddenCount' => Venue::query()->where('is_visible', false)->count(),
            'placesKeyLine' => $this->keyLine($placesKey),
            'mapKeyLine' => $browserKey !== '' ? $this->keyLine($browserKey) : ($placesKey !== '' ? 'Using the places key' : 'No'),
            'report' => $this->report(Cache::get(ImportGoogleVenues::REPORT_CACHE_KEY)),
            'importResult' => $this->report(session('google_import')),
            'testResult' => session('google_test'),
        ]);
    }

    public function test(GooglePlaces $places): RedirectResponse
    {
        $places->searchText('padel Riga');

        return back()->with('google_test', $places->lastSearch());
    }

    public function import(): RedirectResponse
    {
        Artisan::call('venues:import-google');

        return back()->with('google_import', Cache::get(ImportGoogleVenues::REPORT_CACHE_KEY));
    }

    public function update(Request $request, Venue $venue): RedirectResponse
    {
        $visible = $request->boolean('is_visible');

        $venue->is_visible = $visible;
        $venue->save();

        return back()->with('status', $visible ? $venue->name.' is on the map.' : $venue->name.' is hidden.');
    }

    private function keyLine(string $key): string
    {
        if ($key === '') {
            return 'No';
        }

        if (strlen($key) <= 4) {
            return 'Yes';
        }

        return 'Yes ···'.substr($key, -4);
    }

    /**
     * @return array{at: string, failed: int, saved: int, queries: list<array<string, mixed>>}|null
     */
    private function report(mixed $report): ?array
    {
        if (! is_array($report) || ! is_array($report['queries'] ?? null)) {
            return null;
        }

        $queries = array_values(array_filter($report['queries'], 'is_array'));

        return [
            'at' => is_string($report['at'] ?? null) ? $report['at'] : '',
            'failed' => count(array_filter($queries, fn (array $query): bool => ($query['ok'] ?? false) !== true)),
            'saved' => array_sum(array_map(fn (array $query): int => (int) ($query['saved'] ?? 0), $queries)),
            'queries' => $queries,
        ];
    }
}
