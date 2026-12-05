<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Venue;
use App\Services\GooglePlaces;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class VenueController extends Controller
{
    public function index(): View
    {
        $pins = [];

        if (auth()->check()) {
            $events = $this->upcomingEvents();
            $pins = Venue::query()
                ->where('is_visible', true)
                ->orderBy('name')
                ->get()
                ->map(fn (Venue $venue): array => [
                    'id' => $venue->id,
                    'name' => $venue->name,
                    'sports' => $venue->sports ?? [],
                    'labels' => $venue->sportLabels(),
                    'icons' => $this->sportIcons($venue->sports ?? []),
                    'image' => $this->marketingImage($venue->sports ?? []),
                    'lat' => (float) $venue->lat,
                    'lng' => (float) $venue->lng,
                    'games' => $this->gameCount($venue, $events),
                ])
                ->values()
                ->all();
        }

        return view('venues.index', [
            'pins' => $pins,
            'sports' => $this->sportFilters(),
            'sportMarks' => $this->sportMarks(),
            'mapsKey' => auth()->check() ? $this->mapsKey() : '',
        ]);
    }

    /**
     * @return list<array{id: string, label: string, icon: string}>
     */
    private function sportFilters(): array
    {
        $sports = [];

        foreach (Event::SPORTS as $id => $label) {
            if ($id === 'other' || ! is_file(public_path('images/sports/'.$id.'.svg'))) {
                continue;
            }

            $sports[] = [
                'id' => $id,
                'label' => $label,
                'icon' => asset('images/sports/'.$id.'.svg'),
            ];
        }

        return $sports;
    }

    /**
     * @return array<string, string>
     */
    private function sportMarks(): array
    {
        $marks = [];

        foreach (array_keys(Event::SPORTS) as $id) {
            if ($id === 'other') {
                continue;
            }

            $marks[$id] = trim(Blade::render('<x-sport-icon sport="'.$id.'" class="venues-pill-icon" />'));
        }

        return $marks;
    }

    /**
     * @param  list<string>  $sports
     * @return list<string>
     */
    private function sportIcons(array $sports): array
    {
        $icons = [];

        foreach ($sports as $sport) {
            if (! is_string($sport) || ! is_file(public_path('images/sports/'.$sport.'.svg'))) {
                continue;
            }

            $icons[] = asset('images/sports/'.$sport.'.svg');
        }

        return $icons;
    }

    /**
     * @param  list<string>  $sports
     */
    private function marketingImage(array $sports): string
    {
        foreach ($sports as $sport) {
            if (is_string($sport) && is_file(public_path('images/marketing/'.$sport.'.webp'))) {
                return asset('images/marketing/'.$sport.'.webp');
            }
        }

        return asset('images/marketing/tennis.webp');
    }

    /**
     * @return Collection<int, Event>
     */
    private function upcomingEvents(): Collection
    {
        $user = request()->user();

        if ($user === null) {
            return collect();
        }

        return Event::query()
            ->upcoming()
            ->where(function ($query) use ($user): void {
                $query->where('visibility', 'public')
                    ->orWhere('user_id', $user->id)
                    ->orWhereHas('participants', fn ($players) => $players->where('users.id', $user->id));
            })
            ->get(['id', 'place_id', 'place_name']);
    }

    /**
     * @param  Collection<int, Event>  $events
     */
    private function gameCount(Venue $venue, Collection $events): int
    {
        $name = mb_strtolower($venue->name);

        return $events->filter(function (Event $event) use ($venue, $name): bool {
            if (filled($event->place_id) && $event->place_id === $venue->google_place_id) {
                return true;
            }

            return $name !== '' && mb_strtolower(trim((string) $event->place_name)) === $name;
        })->count();
    }

    public function details(Venue $venue, GooglePlaces $places): JsonResponse
    {
        if (! $venue->is_visible) {
            abort(404);
        }

        $card = $places->liveCard($venue->google_place_id);
        $user = request()->user();

        $games = Event::query()
            ->upcoming()
            ->where(function ($query) use ($user): void {
                $query->where('visibility', 'public')
                    ->orWhere('user_id', $user->id)
                    ->orWhereHas('participants', fn ($players) => $players->where('users.id', $user->id));
            })
            ->where(function ($query) use ($venue): void {
                $query->where('place_id', $venue->google_place_id);

                if ($venue->name !== '') {
                    $query->orWhereRaw('lower(place_name) = ?', [mb_strtolower($venue->name)]);
                }
            })
            ->orderBy('event_date')
            ->limit(5)
            ->get();

        return response()->json([
            'id' => $venue->id,
            'name' => $venue->name,
            'sports' => $venue->sportLabels(),
            'address' => $card['address'] ?? null,
            'rating' => $card['rating'] ?? null,
            'rating_count' => $card['rating_count'] ?? null,
            'open_now' => $card['open_now'] ?? null,
            'hours' => $card['hours'] ?? [],
            'phone' => $card['phone'] ?? null,
            'website' => $card['website'] ?? null,
            'maps_url' => $card['maps_url'] ?? null,
            'photos' => $card['photos'] ?? [],
            'games' => $games->map(fn (Event $event): array => [
                'title' => $event->title,
                'when' => $event->whenLabel(),
                'url' => route('events.show', $event),
            ])->values()->all(),
        ]);
    }

    public function mapError(): Response
    {
        Log::warning('Google map failed.', [
            'status' => null,
            'google_status' => null,
            'reason' => null,
            'message' => 'Google Maps rejected the browser key.',
        ]);

        return response()->noContent();
    }

    private function mapsKey(): string
    {
        $browser = trim((string) config('services.google.maps_browser_key'));

        if ($browser !== '') {
            return $browser;
        }

        return trim((string) config('services.google.places_key'));
    }
}
