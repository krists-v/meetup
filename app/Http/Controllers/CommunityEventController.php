<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCommunityEventRequest;
use App\Http\Requests\UpdateCommunityEventRequest;
use App\Models\CommunityEvent;
use App\Models\Venue;
use App\Support\AvatarStore;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CommunityEventController extends Controller
{
    public function index(Request $request): View
    {
        $sport = $this->filter($request->query('sport'), CommunityEvent::sports());
        $type = $this->filter($request->query('type'), CommunityEvent::TYPES);

        $events = CommunityEvent::query()
            ->upcoming()
            ->with(['organizer.badges', 'venue'])
            ->when($sport !== null, fn ($query) => $query->where('sport', $sport))
            ->when($type !== null, fn ($query) => $query->where('type', $type))
            ->orderBy('starts_at')
            ->orderBy('id')
            ->get();

        $weekEnd = now('Europe/Riga')->endOfWeek(Carbon::SUNDAY);

        return view('community-events.index', [
            'thisWeek' => $events->filter(fn (CommunityEvent $event): bool => $event->starts_at->lte($weekEnd))->values(),
            'later' => $events->filter(fn (CommunityEvent $event): bool => $event->starts_at->gt($weekEnd))->values(),
            'sport' => $sport,
            'type' => $type,
            'postUrl' => $request->user() === null
                ? route('register', ['next' => '/events/new'])
                : route('community-events.create'),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', CommunityEvent::class);

        return view('community-events.form', [
            'event' => new CommunityEvent,
            'venues' => $this->venues(),
        ]);
    }

    public function store(StoreCommunityEventRequest $request): RedirectResponse
    {
        $event = new CommunityEvent($request->safe()->except(['cover', 'remove_cover']));
        $event->user_id = $request->user()->id;
        $this->applyVenue($event);
        $event->save();
        $this->storeCover($request, $event);

        return redirect()
            ->route('community-events.show', $event)
            ->with('status', 'Your event is up.');
    }

    public function show(CommunityEvent $communityEvent): View
    {
        $communityEvent->load(['organizer.badges', 'venue']);

        $place = $communityEvent->placeLabel();
        $description = $communityEvent->typeLabel().' · '.$communityEvent->sportLabel().' · '.$communityEvent->whenLabel();

        if ($place !== null) {
            $description .= ' · '.$place;
        }

        return view('community-events.show', [
            'event' => $communityEvent,
            'description' => $description.'. In Riga.',
        ]);
    }

    public function edit(CommunityEvent $communityEvent): View
    {
        $this->authorize('update', $communityEvent);

        return view('community-events.form', [
            'event' => $communityEvent,
            'venues' => $this->venues(),
        ]);
    }

    public function update(UpdateCommunityEventRequest $request, CommunityEvent $communityEvent): RedirectResponse
    {
        $communityEvent->fill($request->safe()->except(['cover', 'remove_cover']));
        $this->applyVenue($communityEvent);
        $communityEvent->save();
        $this->storeCover($request, $communityEvent);

        return redirect()
            ->route('community-events.show', $communityEvent)
            ->with('status', 'Saved.');
    }

    public function destroy(CommunityEvent $communityEvent): RedirectResponse
    {
        $this->authorize('delete', $communityEvent);
        $communityEvent->delete();

        return redirect()
            ->route('events.board')
            ->with('status', 'That event is removed.');
    }

    public function calendar(CommunityEvent $communityEvent): Response
    {
        return response($communityEvent->ics(), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="ejam-event.ics"',
        ]);
    }

    public function cover(CommunityEvent $communityEvent): StreamedResponse
    {
        abort_unless(
            filled($communityEvent->cover_path) && Storage::disk('photos')->exists($communityEvent->cover_path),
            404,
        );

        return Storage::disk('photos')->response($communityEvent->cover_path, null, [
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    /**
     * @param  array<string, string>  $allowed
     */
    private function filter(mixed $value, array $allowed): ?string
    {
        return is_string($value) && array_key_exists($value, $allowed) ? $value : null;
    }

    /**
     * @return Collection<int, Venue>
     */
    private function venues(): Collection
    {
        return Venue::query()->where('is_visible', true)->orderBy('name')->get(['id', 'name', 'lat', 'lng']);
    }

    private function applyVenue(CommunityEvent $event): void
    {
        if ($event->venue_id === null) {
            return;
        }

        $venue = Venue::query()->find($event->venue_id);

        if ($venue === null) {
            return;
        }

        if (blank($event->location)) {
            $event->location = $venue->name;
        }

        if ($event->latitude === null && $event->longitude === null) {
            $event->latitude = $venue->lat;
            $event->longitude = $venue->lng;
        }
    }

    private function storeCover(Request $request, CommunityEvent $event): void
    {
        if ($request->hasFile('cover')) {
            $previous = $event->cover_path;

            if (filled($previous) && CommunityEvent::query()->where('cover_path', $previous)->whereKeyNot($event->id)->exists()) {
                $previous = null;
            }

            $event->cover_path = app(AvatarStore::class)->storeOnDisk(
                $request->file('cover'),
                'photos',
                'event-'.$event->id,
                $previous,
                1600,
            );
            $event->save();

            return;
        }

        if ($request->boolean('remove_cover')) {
            $event->deleteCoverFile();
            $event->cover_path = null;
            $event->save();
        }
    }
}
