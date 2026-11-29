<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PlaceTest extends TestCase
{
    use RefreshDatabase;

    private const SESSION = '11111111-1111-4111-8111-111111111111';

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        config(['services.google.places_key' => 'test-key']);
    }

    public function test_guests_cannot_search_places(): void
    {
        $this->get(route('places.search', ['q' => 'arena']))
            ->assertRedirect(route('login'));
    }

    public function test_search_returns_a_place_name(): void
    {
        Http::fake([
            'places.googleapis.com/v1/places:autocomplete' => Http::response([
                'suggestions' => [[
                    'placePrediction' => [
                        'placeId' => 'ChIJarena',
                        'structuredFormat' => [
                            'mainText' => ['text' => 'Arena Riga'],
                            'secondaryText' => ['text' => 'Riga, Latvia'],
                        ],
                    ],
                ]],
            ]),
        ]);

        $this->actingAs(User::factory()->create())
            ->getJson(route('places.search', ['q' => 'arena', 'session' => self::SESSION]))
            ->assertOk()
            ->assertJsonPath('0.name', 'Arena Riga')
            ->assertJsonPath('0.address', 'Riga, Latvia');

        Http::assertSent(function ($request): bool {
            return $request->url() === 'https://places.googleapis.com/v1/places:autocomplete'
                && $request['includedRegionCodes'] === ['lv']
                && $request['sessionToken'] === self::SESSION
                && $request->hasHeader('X-Goog-Api-Key', 'test-key');
        });
    }

    public function test_search_returns_an_empty_list_without_a_key(): void
    {
        config(['services.google.places_key' => null]);
        Http::fake();

        $this->actingAs(User::factory()->create())
            ->getJson(route('places.search', ['q' => 'arena', 'session' => self::SESSION]))
            ->assertOk()
            ->assertExactJson([]);

        Http::assertNothingSent();
    }

    public function test_saving_a_game_with_a_place_stores_the_venue(): void
    {
        Http::fake([
            'places.googleapis.com/*' => Http::response($this->detailsPayload()),
        ]);

        $user = User::factory()->create();

        $this->actingAs($user)->post(route('events.store'), $this->payload([
            'location' => 'typed over',
            'place_id' => 'ChIJarena',
            'place_session' => self::SESSION,
        ]))->assertRedirect();

        $event = Event::first();

        $this->assertNotNull($event);
        $this->assertSame('ChIJarena', $event->place_id);
        $this->assertSame('Arena Riga', $event->place_name);
        $this->assertSame('Skanstes iela 21, Riga', $event->place_address);
        $this->assertSame('Arena Riga, Skanstes iela 21, Riga', $event->location);
        $this->assertSame('https://maps.google.com/?cid=1', $event->place_maps_url);
        $this->assertSame('https://arenariga.lv', $event->place_website);
        $this->assertSame('67000000', $event->place_phone);
        $this->assertSame('4.6', $event->place_rating);
        $this->assertSame(120, $event->place_rating_count);

        $this->actingAs($user)
            ->get(route('events.show', $event))
            ->assertOk()
            ->assertSee('Arena Riga')
            ->assertSee('Directions')
            ->assertSee('Website')
            ->assertSee('Powered by Google')
            ->assertSee('4.6')
            ->assertSee('Open 9:00–17:00');

        $this->get(route('events.show', $event))
            ->assertOk()
            ->assertSee('Powered by Google')
            ->assertSee('Directions');
    }

    public function test_saving_a_game_without_a_place_keeps_the_typed_location(): void
    {
        Http::fake();

        $user = User::factory()->create();

        $this->actingAs($user)->post(route('events.store'), $this->payload([
            'location' => 'Park pitch',
        ]))->assertRedirect();

        $event = Event::first();

        $this->assertNotNull($event);
        $this->assertSame('Park pitch', $event->location);
        $this->assertNull($event->place_id);
        $this->assertNull($event->place_name);
        Http::assertNothingSent();

        $this->actingAs($user)
            ->get(route('events.show', $event))
            ->assertOk()
            ->assertSee('Park pitch')
            ->assertDontSee('Powered by Google')
            ->assertDontSee('venue-fold', false)
            ->assertSee('https://www.google.com/maps/dir/?api=1&amp;destination=Park%20pitch', false);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Saturday padel',
            'sport' => 'padel',
            'event_date' => now()->addDays(2)->format('Y-m-d\TH:i'),
            'location' => 'Park pitch',
            'visibility' => 'public',
        ], $overrides);
    }

    /**
     * @return array<string, mixed>
     */
    private function detailsPayload(): array
    {
        return [
            'id' => 'ChIJarena',
            'displayName' => ['text' => 'Arena Riga'],
            'formattedAddress' => 'Skanstes iela 21, Riga',
            'location' => ['latitude' => 56.968, 'longitude' => 24.121],
            'googleMapsUri' => 'https://maps.google.com/?cid=1',
            'websiteUri' => 'https://arenariga.lv',
            'nationalPhoneNumber' => '67000000',
            'regularOpeningHours' => [
                'weekdayDescriptions' => array_fill(0, 7, 'Open 9:00–17:00'),
            ],
            'rating' => 4.6,
            'userRatingCount' => 120,
        ];
    }
}
