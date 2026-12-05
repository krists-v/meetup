<?php

namespace Tests\Feature;

use App\Console\Commands\ImportGoogleVenues;
use App\Models\Event;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class VenuesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_sees_the_invite_and_no_map_key(): void
    {
        config([
            'services.google.maps_browser_key' => 'browser-key-secret',
            'services.google.places_key' => 'server-key-secret',
        ]);
        Venue::factory()->create(['name' => 'Secret Court']);
        Http::preventStrayRequests();

        $this->get(route('venues.index'))
            ->assertOk()
            ->assertSee('See every court in Riga')
            ->assertSee('Create account')
            ->assertSee('Log in')
            ->assertSee('images/venues-map.svg')
            ->assertSee(route('venues.index'))
            ->assertDontSee('id="venues-map"', false)
            ->assertDontSee('maps.googleapis.com')
            ->assertDontSee('browser-key-secret')
            ->assertDontSee('server-key-secret')
            ->assertDontSee('Secret Court')
            ->assertSee('name="mobile-web-app-capable" content="yes"', false)
            ->assertSee("location.pathname === '/venues'", false)
            ->assertSee('fonts/anton-400.woff2', false)
            ->assertSee('as="font"', false)
            ->assertSee('fonts/dm-sans-700.woff2', false);
    }

    public function test_logged_in_user_sees_the_map_and_visible_courts(): void
    {
        config([
            'services.google.maps_browser_key' => 'browser-key-secret',
            'services.google.places_key' => 'server-key-secret',
        ]);
        $user = User::factory()->create();
        Venue::factory()->create(['name' => 'Centre Court', 'sports' => ['tennis']]);
        Venue::factory()->create(['name' => 'Hidden Club', 'is_visible' => false]);
        Http::preventStrayRequests();

        $page = $this->actingAs($user)
            ->get(route('venues.index'))
            ->assertOk()
            ->assertSee('id="venues-map"', false)
            ->assertSee('maps.googleapis.com/maps/api/js?key=browser-key-secret', false)
            ->assertSee('Centre Court')
            ->assertSee('Places to play in Riga.')
            ->assertSee('Has upcoming games')
            ->assertSee('All sports')
            ->assertSee('role="switch"', false)
            ->assertSee('venues-sport-icon', false)
            ->assertSee('backdrop-blur-xl', false)
            ->assertSee('tennis.webp')
            ->assertDontSee('page-band', false)
            ->assertDontSee('See every court in Riga')
            ->assertDontSee('Hidden Club')
            ->assertDontSee('server-key-secret')
            ->assertDontSee('images/sports/other.svg');

        foreach (Event::SPORTS as $sport => $label) {
            if ($sport === 'other') {
                continue;
            }

            $page->assertSee($label);
        }
    }

    public function test_every_visible_court_stays_on_the_map_and_the_selected_card_can_show_details(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 18) as $number) {
            Venue::factory()->create([
                'name' => sprintf('Court %02d', $number),
            ]);
        }

        Venue::factory()->create([
            'name' => 'Hidden Shed',
            'is_visible' => false,
        ]);
        Http::preventStrayRequests();

        $page = $this->actingAs($user)
            ->get(route('venues.index'))
            ->assertOk()
            ->assertSee('venue in cards()', false)
            ->assertSee('loading="lazy"', false)
            ->assertSee('venues-rail-skel', false)
            ->assertSee('card.address', false)
            ->assertSee('telHref(card.phone)', false)
            ->assertSee('aria-label="Website"', false)
            ->assertSee('aria-label="Previous places"', false)
            ->assertSee('aria-label="Next places"', false)
            ->assertDontSee('Hidden Shed');

        foreach (range(1, 18) as $number) {
            $page->assertSee(sprintf('Court %02d', $number));
        }

        Http::assertNothingSent();
    }

    public function test_map_script_falls_back_to_the_places_key(): void
    {
        config([
            'services.google.maps_browser_key' => '',
            'services.google.places_key' => 'server-key-secret',
        ]);

        $this->actingAs(User::factory()->create())
            ->get(route('venues.index'))
            ->assertOk()
            ->assertSee('key=server-key-secret', false);
    }

    public function test_guest_cannot_open_a_venue_card(): void
    {
        $venue = Venue::factory()->create();
        Http::preventStrayRequests();

        $this->get(route('venues.details', $venue))->assertRedirect(route('login'));
    }

    public function test_hidden_venue_card_returns_404(): void
    {
        $venue = Venue::factory()->create(['is_visible' => false]);
        Http::preventStrayRequests();

        $this->actingAs(User::factory()->create())
            ->getJson(route('venues.details', $venue))
            ->assertNotFound();
    }

    public function test_venue_card_loads_live_details_and_three_photos(): void
    {
        config(['services.google.places_key' => 'server-key-secret']);
        $user = User::factory()->create();
        $venue = Venue::factory()->create([
            'google_place_id' => 'ChIJpadelcourt',
            'name' => 'Riga Padel Club',
            'sports' => ['padel'],
        ]);
        Event::factory()->create([
            'title' => 'Thursday padel',
            'place_id' => 'ChIJpadelcourt',
            'event_date' => now()->addDay(),
        ]);
        Event::factory()->private()->create([
            'user_id' => $user->id,
            'title' => 'My closed hit',
            'place_id' => null,
            'place_name' => 'Riga Padel Club',
            'event_date' => now()->addDays(2),
        ]);
        Event::factory()->private()->create([
            'title' => 'Private hit',
            'place_id' => 'ChIJpadelcourt',
            'event_date' => now()->addDays(3),
        ]);

        Http::fake([
            'https://places.googleapis.com/v1/places/*/photos/*/media*' => function ($request) {
                $this->assertStringContainsString('maxWidthPx=800', $request->url());
                $this->assertStringContainsString('skipHttpRedirect=true', $request->url());

                return Http::response([
                    'photoUri' => 'https://photos.test/'.substr(md5($request->url()), 0, 8).'.jpg',
                ]);
            },
            'https://places.googleapis.com/v1/places/*' => Http::response([
                'formattedAddress' => 'Brivibas 1, Riga',
                'rating' => 4.6,
                'userRatingCount' => 12,
                'regularOpeningHours' => [
                    'openNow' => true,
                    'weekdayDescriptions' => ['Monday: 8:00 – 22:00'],
                ],
                'nationalPhoneNumber' => '67 000 000',
                'websiteUri' => 'https://club.test',
                'googleMapsUri' => 'https://maps.google.com/?cid=1',
                'photos' => [
                    [
                        'name' => 'places/ChIJpadelcourt/photos/One',
                        'authorAttributions' => [[
                            'displayName' => 'Anna Court',
                            'uri' => 'https://maps.google.com/maps/contrib/1',
                        ]],
                    ],
                    ['name' => 'places/ChIJpadelcourt/photos/Two', 'authorAttributions' => []],
                    ['name' => 'places/ChIJpadelcourt/photos/Three', 'authorAttributions' => []],
                    ['name' => 'places/ChIJpadelcourt/photos/Four', 'authorAttributions' => []],
                ],
            ]),
        ]);

        $this->actingAs($user)
            ->get(route('venues.index'))
            ->assertOk()
            ->assertDontSee('photos.test')
            ->assertDontSee('Brivibas 1, Riga');

        Http::assertNothingSent();

        $this->actingAs($user)
            ->getJson(route('venues.details', $venue))
            ->assertOk()
            ->assertJsonPath('name', 'Riga Padel Club')
            ->assertJsonPath('address', 'Brivibas 1, Riga')
            ->assertJsonPath('rating', 4.6)
            ->assertJsonPath('rating_count', 12)
            ->assertJsonPath('open_now', true)
            ->assertJsonPath('hours.0', 'Monday: 8:00 – 22:00')
            ->assertJsonPath('phone', '67 000 000')
            ->assertJsonPath('website', 'https://club.test')
            ->assertJsonPath('maps_url', 'https://maps.google.com/?cid=1')
            ->assertJsonCount(3, 'photos')
            ->assertJsonPath('photos.0.authors.0.name', 'Anna Court')
            ->assertJsonPath('photos.0.authors.0.uri', 'https://maps.google.com/maps/contrib/1')
            ->assertJsonPath('games.0.title', 'Thursday padel')
            ->assertJsonPath('games.1.title', 'My closed hit')
            ->assertJsonCount(2, 'games');

        $media = collect(Http::recorded())->filter(
            fn (array $pair): bool => str_contains($pair[0]->url(), '/media'),
        );

        $this->assertCount(3, $media);
        $this->assertFalse($media->contains(fn (array $pair): bool => str_contains($pair[0]->url(), '/photos/Four/')));
        Http::assertSent(function ($request): bool {
            $mask = $request->header('X-Goog-FieldMask')[0] ?? '';

            return str_contains($request->url(), '/places/ChIJpadelcourt')
                && ! str_contains($request->url(), '/media')
                && str_contains($mask, 'photos')
                && str_contains($mask, 'nationalPhoneNumber')
                && str_contains($mask, 'formattedAddress');
        });

        $this->actingAs($user)->getJson(route('venues.details', $venue))->assertOk();
        $this->assertCount(8, Http::recorded());

        $this->assertFalse(Schema::hasColumn('venues', 'address'));
        $this->assertFalse(Schema::hasColumn('venues', 'rating'));
        $this->assertStringNotContainsString('photos.test', (string) json_encode($venue->fresh()?->getAttributes()));
    }

    public function test_non_admin_cannot_review_venues(): void
    {
        config(['ejam.admin_emails' => ['admin@ejam.test']]);
        Venue::factory()->create();

        $this->get(route('admin.venues.index'))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())
            ->get(route('admin.venues.index'))
            ->assertForbidden();
    }

    public function test_admin_can_hide_and_show_a_venue(): void
    {
        config(['ejam.admin_emails' => ['admin@ejam.test']]);
        $admin = User::factory()->create(['email' => 'Admin@ejam.test']);
        $venue = Venue::factory()->create(['name' => 'Centre Court', 'is_visible' => true]);

        $this->actingAs($admin)
            ->get(route('admin.venues.index'))
            ->assertOk()
            ->assertSee('Centre Court')
            ->assertSee('Hide');

        $this->actingAs($admin)
            ->patch(route('admin.venues.update', $venue), ['is_visible' => '0'])
            ->assertRedirect();

        $this->assertFalse($venue->fresh()->is_visible);

        $this->actingAs($admin)
            ->patch(route('admin.venues.update', $venue), ['is_visible' => '1'])
            ->assertRedirect();

        $this->assertTrue($venue->fresh()->is_visible);
    }

    public function test_non_admin_cannot_test_or_import_google(): void
    {
        config(['ejam.admin_emails' => ['admin@ejam.test']]);

        $this->post(route('admin.venues.test'))->assertRedirect(route('login'));
        $this->post(route('admin.venues.import'))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())
            ->post(route('admin.venues.test'))
            ->assertForbidden();

        $this->actingAs(User::factory()->create())
            ->post(route('admin.venues.import'))
            ->assertForbidden();
    }

    public function test_admin_can_test_google_and_see_the_outcome(): void
    {
        config([
            'ejam.admin_emails' => ['admin@ejam.test'],
            'services.google.places_key' => 'places-key-ZZ99',
            'services.google.maps_browser_key' => '',
        ]);
        $admin = User::factory()->create(['email' => 'admin@ejam.test']);
        Venue::factory()->create(['is_visible' => true]);
        Venue::factory()->create(['is_visible' => false]);

        $this->actingAs($admin)
            ->get(route('admin.venues.index'))
            ->assertOk()
            ->assertSee('···ZZ99', false)
            ->assertSee('Using the places key')
            ->assertSee('1 on the map')
            ->assertSee('1 hidden')
            ->assertSee('Test Google')
            ->assertSee('Import now')
            ->assertDontSee('places-key-ZZ99');

        Http::fake(['*' => Http::response([
            'places' => [
                $this->place('ChIJone', 'Court A'),
                $this->place('ChIJtwo', 'Court B'),
            ],
        ])]);

        $this->actingAs($admin)
            ->followingRedirects()
            ->post(route('admin.venues.test'))
            ->assertOk()
            ->assertSee('HTTP 200')
            ->assertSee('2 places')
            ->assertDontSee('places-key-ZZ99');
    }

    public function test_admin_sees_a_google_test_error(): void
    {
        config([
            'ejam.admin_emails' => ['admin@ejam.test'],
            'services.google.places_key' => 'places-key-ZZ99',
        ]);
        $admin = User::factory()->create(['email' => 'admin@ejam.test']);
        Http::fake(['*' => Http::response([
            'error' => [
                'status' => 'PERMISSION_DENIED',
                'message' => 'Places API has not been used in this project.',
                'details' => [['reason' => 'SERVICE_DISABLED']],
            ],
        ], 403)]);

        $this->actingAs($admin)
            ->from(route('admin.venues.index'))
            ->followingRedirects()
            ->post(route('admin.venues.test'))
            ->assertOk()
            ->assertSee('403')
            ->assertSee('PERMISSION_DENIED')
            ->assertSee('SERVICE_DISABLED')
            ->assertSee('Places API has not been used in this project.')
            ->assertDontSee('places-key-ZZ99');
    }

    public function test_admin_import_shows_each_search_and_keeps_hidden_courts_hidden(): void
    {
        config([
            'ejam.admin_emails' => ['admin@ejam.test'],
            'services.google.places_key' => 'places-key-ZZ99',
        ]);
        $admin = User::factory()->create(['email' => 'admin@ejam.test']);
        $hidden = Venue::factory()->create([
            'name' => 'Stay Hidden',
            'is_visible' => false,
            'google_place_id' => 'ChIJstayhidden',
        ]);
        Http::fake(fn () => Http::response([
            'places' => [$this->place('ChIJimportone', 'Imported Court')],
        ]));

        $this->actingAs($admin)
            ->from(route('admin.venues.index'))
            ->followingRedirects()
            ->post(route('admin.venues.import'))
            ->assertOk()
            ->assertSee('Import finished.')
            ->assertSee('padel Riga')
            ->assertSee('tennis court Riga')
            ->assertSee('Imported Court')
            ->assertDontSee('places-key-ZZ99');

        $this->assertDatabaseHas('venues', [
            'google_place_id' => 'ChIJimportone',
            'name' => 'Imported Court',
            'is_visible' => true,
        ]);
        $this->assertFalse($hidden->fresh()->is_visible);
        $this->assertNotNull(cache(ImportGoogleVenues::REPORT_CACHE_KEY));
    }

    public function test_admin_import_shows_a_google_error(): void
    {
        config([
            'ejam.admin_emails' => ['admin@ejam.test'],
            'services.google.places_key' => 'places-key-ZZ99',
        ]);
        $admin = User::factory()->create(['email' => 'admin@ejam.test']);
        Http::fake(['*' => Http::response([
            'error' => [
                'status' => 'PERMISSION_DENIED',
                'message' => 'Blocked by Google.',
            ],
        ], 403)]);

        $this->actingAs($admin)
            ->from(route('admin.venues.index'))
            ->followingRedirects()
            ->post(route('admin.venues.import'))
            ->assertOk()
            ->assertSee('Some searches failed.')
            ->assertSee('403')
            ->assertSee('PERMISSION_DENIED')
            ->assertSee('Blocked by Google.')
            ->assertDontSee('places-key-ZZ99');

        $this->assertSame(0, Venue::query()->count());
    }

    public function test_google_admin_actions_are_throttled(): void
    {
        config([
            'ejam.admin_emails' => ['admin@ejam.test'],
            'services.google.places_key' => 'places-key-ZZ99',
        ]);
        $admin = User::factory()->create(['email' => 'admin@ejam.test']);
        Http::fake(['*' => Http::response(['places' => []], 200)]);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->actingAs($admin)->post(route('admin.venues.test'))->assertRedirect();
        }

        $this->actingAs($admin)->post(route('admin.venues.test'))->assertStatus(429);
    }

    /**
     * @return array{id: string, displayName: array{text: string}, location: array{latitude: float, longitude: float}}
     */
    private function place(string $id, string $name): array
    {
        return [
            'id' => $id,
            'displayName' => ['text' => $name],
            'location' => ['latitude' => 56.95, 'longitude' => 24.1],
        ];
    }

    public function test_import_upserts_venues_and_keeps_a_hidden_court_hidden(): void
    {
        config(['services.google.places_key' => 'server-key-secret']);

        Http::fake(function ($request) {
            $query = $request['textQuery'] ?? '';
            $places = match ($query) {
                'padel Riga' => [[
                    'id' => 'ChIJpadelcourt',
                    'displayName' => ['text' => 'Riga Padel Club'],
                    'location' => ['latitude' => 56.95, 'longitude' => 24.10],
                ]],
                'tennis court Riga' => [[
                    'id' => 'ChIJpadelcourt',
                    'displayName' => ['text' => 'Riga Padel Club'],
                    'location' => ['latitude' => 57.01, 'longitude' => 24.20],
                ], [
                    'id' => 'ChIJtenniscourt',
                    'displayName' => ['text' => 'Centre Court'],
                    'location' => ['latitude' => 56.97, 'longitude' => 24.12],
                ]],
                default => [],
            };

            return Http::response(['places' => $places]);
        });

        $this->artisan('venues:import-google')->assertSuccessful();

        $this->assertSame(2, Venue::query()->count());
        $club = Venue::query()->where('google_place_id', 'ChIJpadelcourt')->firstOrFail();
        $this->assertSame(['padel', 'tennis'], $club->sports);
        $this->assertEqualsWithDelta(56.95, (float) $club->lat, 0.0001);
        $this->assertTrue($club->is_visible);

        $club->forceFill([
            'is_visible' => false,
            'lat' => 11.1,
            'coords_refreshed_at' => now(),
        ])->save();

        $this->artisan('venues:import-google')->assertSuccessful();

        $club->refresh();
        $this->assertFalse($club->is_visible);
        $this->assertSame(['padel', 'tennis'], $club->sports);
        $this->assertEqualsWithDelta(11.1, (float) $club->lat, 0.0001);
        $this->assertSame(count(ImportGoogleVenues::QUERIES) * 2, Http::recorded()->count());

        $tagged = array_values(ImportGoogleVenues::QUERIES);

        foreach (array_keys(Event::SPORTS) as $sport) {
            if ($sport === 'other') {
                $this->assertNotContains($sport, $tagged);

                continue;
            }

            $this->assertContains($sport, $tagged);
        }

        $this->assertNotContains('park Riga', array_keys(ImportGoogleVenues::QUERIES));

        Http::assertSent(function ($request): bool {
            if (! str_contains($request->url(), 'searchText')) {
                return false;
            }

            return ($request->header('X-Goog-FieldMask')[0] ?? '') === 'places.id,places.displayName,places.location';
        });
    }

    public function test_import_if_empty_skips_when_venues_exist(): void
    {
        config(['services.google.places_key' => 'server-key-secret']);
        Venue::factory()->create(['name' => 'Kept Court', 'is_visible' => false]);
        Http::preventStrayRequests();

        $this->artisan('venues:import-google', ['--if-empty' => true])->assertSuccessful();

        $this->assertSame(1, Venue::query()->count());
        $this->assertFalse(Venue::query()->first()->is_visible);
        Http::assertNothingSent();
    }

    public function test_import_if_empty_imports_when_the_table_is_empty(): void
    {
        config(['services.google.places_key' => 'server-key-secret']);
        Http::fake(fn () => Http::response([
            'places' => [[
                'id' => 'ChIJemptyimport',
                'displayName' => ['text' => 'New Court'],
                'location' => ['latitude' => 56.95, 'longitude' => 24.1],
            ]],
        ]));

        $this->artisan('venues:import-google', ['--if-empty' => true])->assertSuccessful();

        $this->assertDatabaseHas('venues', [
            'google_place_id' => 'ChIJemptyimport',
            'is_visible' => true,
        ]);
    }

    public function test_venue_import_runs_weekly_on_monday_morning(): void
    {
        $event = collect(Schedule::events())
            ->first(fn ($scheduled) => str_contains((string) $scheduled->command, 'venues:import-google'));

        $this->assertNotNull($event);
        $this->assertSame('30 5 * * 1', $event->expression);
        $this->assertSame('Europe/Riga', $event->timezone);
    }

    public function test_import_exits_cleanly_when_the_places_key_is_missing(): void
    {
        config(['services.google.places_key' => '']);
        Http::preventStrayRequests();

        $this->artisan('venues:import-google')->assertSuccessful();
        $this->assertSame(0, Venue::query()->count());
    }

    public function test_import_exits_cleanly_when_google_fails(): void
    {
        config(['services.google.places_key' => 'server-key-secret']);
        Http::fake(['*' => Http::response([], 500)]);

        $this->artisan('venues:import-google')->assertSuccessful();
        $this->assertSame(0, Venue::query()->count());
    }

    public function test_refresh_updates_only_stale_coordinates(): void
    {
        config(['services.google.places_key' => 'server-key-secret']);
        $stale = Venue::factory()->create([
            'google_place_id' => 'ChIJstalevenue',
            'lat' => 1,
            'lng' => 2,
            'coords_refreshed_at' => now()->subDays(31),
        ]);
        $fresh = Venue::factory()->create([
            'google_place_id' => 'ChIJfreshvenue',
            'lat' => 3,
            'lng' => 4,
            'coords_refreshed_at' => now()->subDays(5),
        ]);
        $broken = Venue::factory()->create([
            'google_place_id' => 'ChIJbrokenvenue',
            'lat' => 9,
            'lng' => 8,
            'coords_refreshed_at' => now()->subDays(40),
        ]);

        Http::fake(function ($request) {
            if (str_contains($request->url(), 'ChIJbrokenvenue')) {
                return Http::response([], 404);
            }

            return Http::response([
                'location' => ['latitude' => 56.95, 'longitude' => 24.1],
            ]);
        });

        $this->artisan('venues:refresh-coords')->assertSuccessful();

        $this->assertEqualsWithDelta(56.95, (float) $stale->fresh()->lat, 0.0001);
        $this->assertEqualsWithDelta(24.1, (float) $stale->fresh()->lng, 0.0001);
        $this->assertTrue($stale->fresh()->coords_refreshed_at->greaterThan(now()->subMinute()));
        $this->assertEqualsWithDelta(3.0, (float) $fresh->fresh()->lat, 0.0001);
        $this->assertEqualsWithDelta(9.0, (float) $broken->fresh()->lat, 0.0001);
        $this->assertSame(2, Http::recorded()->count());
        Http::assertSent(function ($request): bool {
            return ($request->header('X-Goog-FieldMask')[0] ?? '') === 'location';
        });
    }
}
