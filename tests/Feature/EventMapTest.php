<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    public function test_event_page_shows_one_map_and_hides_it_without_a_key(): void
    {
        $event = Event::factory()->create([
            'user_id' => User::factory(),
            'visibility' => 'public',
            'location' => 'Park pitch',
        ]);

        $page = $this->get(route('events.show', $event))->assertOk();
        $page->assertSee('pointer-events-none', false);
        $page->assertSee('loading="lazy"', false);
        $page->assertSee('referrerpolicy="no-referrer-when-downgrade"', false);
        $page->assertSee('title="Map of Park pitch"', false);
        $page->assertSee('h-[180px] w-full border-0 sm:h-[220px]', false);
        $this->assertSame(1, substr_count($page->getContent(), 'maps/embed/v1/place'));

        $this->actingAs($event->creator)
            ->get(route('events.show', $event))
            ->assertOk()
            ->assertSee('maps/embed/v1/place', false);

        config(['services.google.places_key' => null]);

        $this->get(route('events.show', $event))
            ->assertOk()
            ->assertDontSee('maps/embed', false)
            ->assertDontSee('<iframe', false);
    }

    public function test_a_saved_place_shows_the_map_inside_the_venue_card(): void
    {
        $event = Event::factory()->create([
            'user_id' => User::factory(),
            'visibility' => 'public',
            'place_id' => 'ChIJarena',
            'place_name' => 'Arena Riga',
            'place_address' => 'Skanstes iela 21, Riga',
            'location' => 'Arena Riga, Skanstes iela 21, Riga',
        ]);

        $page = $this->get(route('events.show', $event))->assertOk();
        $page->assertSee('q=place_id%3AChIJarena', false);
        $page->assertSee('title="Map of Arena Riga"', false);
        $page->assertSee('Powered by Google');
        $this->assertSame(1, substr_count($page->getContent(), 'maps/embed/v1/place'));
    }
}
