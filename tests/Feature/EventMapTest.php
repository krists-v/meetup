<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class EventMapTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.google.places_key' => 'test-key']);
    }

    public function test_embed_url_uses_the_place_id_first(): void
    {
        $event = new Event([
            'place_id' => 'ChIJarena',
            'place_lat' => '56.1000000',
            'place_lng' => '24.2000000',
            'location' => 'Park pitch',
        ]);

        $this->assertSame(
            'https://www.google.com/maps/embed/v1/place?key=test-key&q=place_id%3AChIJarena',
            $event->mapEmbedUrl(),
        );
    }

    public function test_embed_url_uses_coordinates_when_there_is_no_place_id(): void
    {
        $event = new Event([
            'place_lat' => '56.1000000',
            'place_lng' => '24.2000000',
            'location' => 'Park pitch',
        ]);

        $this->assertSame(
            'https://www.google.com/maps/embed/v1/place?key=test-key&q='.rawurlencode($event->place_lat.','.$event->place_lng),
            $event->mapEmbedUrl(),
        );
    }

    public function test_embed_url_uses_the_location_text_as_a_fallback(): void
    {
        $event = new Event([
            'location' => 'Park pitch',
        ]);

        $this->assertSame(
            'https://www.google.com/maps/embed/v1/place?key=test-key&q=Park%20pitch',
            $event->mapEmbedUrl(),
        );
    }

    public function test_embed_url_is_empty_without_a_key_or_a_location(): void
    {
        config(['services.google.places_key' => null]);

        $this->assertNull((new Event(['location' => 'Park pitch']))->mapEmbedUrl());

        config(['services.google.places_key' => 'test-key']);

        $this->assertNull((new Event(['location' => '']))->mapEmbedUrl());
        $this->assertNull((new Event)->mapEmbedUrl());
    }

    public function test_event_page_shows_one_open_map_when_it_has_coordinates(): void
    {
        $event = Event::factory()->create([
            'user_id' => User::factory(),
            'visibility' => 'public',
            'location' => 'Park pitch',
            'place_lat' => '56.1000000',
            'place_lng' => '24.2000000',
        ]);

        $page = $this->get(route('events.show', $event))->assertOk();
        $page->assertSee('aria-label="Map of Park pitch"', false);
        $page->assertSee('OpenStreetMap', false);
        $page->assertSee('Directions');
        $page->assertSee('https://www.google.com/maps/search/?api=1&amp;query=Park%20pitch', false);
        $this->assertSame(1, substr_count($page->getContent(), 'data-map'));
        $page->assertDontSee('<iframe', false);
        $page->assertDontSee('maps/embed', false);
        $page->assertDontSee('<summary>Map</summary>', false);

        $this->actingAs($event->creator)
            ->get(route('events.show', $event))
            ->assertOk()
            ->assertSee('data-map', false)
            ->assertDontSee('<iframe', false);

        $event->update([
            'place_lat' => null,
            'place_lng' => null,
        ]);

        $this->get(route('events.show', $event))
            ->assertOk()
            ->assertDontSee('data-map', false)
            ->assertDontSee('<iframe', false);
    }

    public function test_a_saved_place_shows_the_open_map(): void
    {
        $event = Event::factory()->create([
            'user_id' => User::factory(),
            'visibility' => 'public',
            'place_id' => 'ChIJarena',
            'place_name' => 'Arena Riga',
            'place_address' => 'Skanstes iela 21, Riga',
            'location' => 'Arena Riga, Skanstes iela 21, Riga',
            'place_lat' => '56.9677000',
            'place_lng' => '24.1052000',
        ]);

        $page = $this->get(route('events.show', $event))->assertOk();
        $page->assertSee('aria-label="Map of Arena Riga"', false);
        $page->assertSee('Powered by Google');
        $page->assertSee('https://www.openstreetmap.org/copyright', false);
        $this->assertSame(1, substr_count($page->getContent(), 'data-map'));
        $page->assertDontSee('maps/embed', false);
        $page->assertDontSee('<iframe', false);
    }

    public function test_a_venue_without_coordinates_is_geocoded_once(): void
    {
        config(['services.nominatim.enabled' => true]);
        Http::preventStrayRequests();
        Http::fake([
            'nominatim.openstreetmap.org/*' => Http::response([
                ['lat' => '56.9496', 'lon' => '24.1052'],
            ], 200),
        ]);

        $event = Event::factory()->create([
            'user_id' => User::factory(),
            'visibility' => 'public',
            'location' => 'Park pitch, Riga',
        ]);

        $this->get(route('events.show', $event))
            ->assertOk()
            ->assertSee('data-map', false);

        $event->refresh();
        $this->assertEqualsWithDelta(56.9496, (float) $event->place_lat, 0.0000001);
        $this->assertEqualsWithDelta(24.1052, (float) $event->place_lng, 0.0000001);
        $this->assertNotNull($event->place_geocoded_at);

        Http::assertSent(function ($request): bool {
            $agent = $request->header('User-Agent')[0] ?? '';

            return str_contains($request->url(), 'nominatim.openstreetmap.org')
                && str_contains($agent, 'EJAM')
                && $request['q'] === 'Park pitch, Riga';
        });
        Http::assertSentCount(1);

        $this->get(route('events.show', $event))->assertOk();

        Http::assertSentCount(1);
    }

    public function test_an_empty_geocode_is_remembered(): void
    {
        config(['services.nominatim.enabled' => true]);
        Http::preventStrayRequests();
        Http::fake([
            'nominatim.openstreetmap.org/*' => Http::response([], 200),
        ]);

        $event = Event::factory()->create([
            'user_id' => User::factory(),
            'visibility' => 'public',
            'location' => 'Nowhere in particular',
        ]);

        $this->get(route('events.show', $event))
            ->assertOk()
            ->assertDontSee('data-map', false);

        $event->refresh();
        $this->assertNull($event->place_lat);
        $this->assertNotNull($event->place_geocoded_at);
        Http::assertSentCount(1);

        $this->get(route('events.show', $event))->assertOk();

        Http::assertSentCount(1);
    }

    public function test_a_failed_geocode_is_not_stored(): void
    {
        config(['services.nominatim.enabled' => true]);
        Http::preventStrayRequests();
        Http::fake([
            'nominatim.openstreetmap.org/*' => Http::response([], 503),
        ]);

        $event = Event::factory()->create([
            'user_id' => User::factory(),
            'visibility' => 'public',
            'location' => 'Park pitch, Riga',
        ]);

        $this->get(route('events.show', $event))
            ->assertOk()
            ->assertDontSee('data-map', false);

        $event->refresh();
        $this->assertNull($event->place_lat);
        $this->assertNull($event->place_geocoded_at);
        Http::assertSentCount(1);
    }

    public function test_known_coordinates_do_not_call_nominatim(): void
    {
        config(['services.nominatim.enabled' => true]);
        Http::preventStrayRequests();

        $event = Event::factory()->create([
            'user_id' => User::factory(),
            'visibility' => 'public',
            'location' => 'Park pitch',
            'place_lat' => '56.1000000',
            'place_lng' => '24.2000000',
        ]);

        $this->get(route('events.show', $event))
            ->assertOk()
            ->assertSee('data-map', false);

        Http::assertNothingSent();
    }
}
