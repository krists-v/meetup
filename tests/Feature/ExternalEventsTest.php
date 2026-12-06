<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\ExternalEvent;
use App\Models\ExternalRanking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schedule;
use Tests\TestCase;

class ExternalEventsTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_events_page_shows_this_week_the_later_list_and_rankings(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-05 12:00:00', 'Europe/Riga'));
        $this->fakePadelApi();

        $this->artisan('external:padel-api')->assertSuccessful();
        $this->artisan('external:padel-api')->assertSuccessful();

        Http::assertSentCount(3);
        Http::assertSent(function ($request): bool {
            $url = $request->url();

            return str_contains($url, '/tournaments')
                && str_contains($url, 'after_date=2026-12-05')
                && str_contains($url, 'before_date=2027-01-04')
                && str_contains($url, 'per_page=50')
                && $request->hasHeader('Authorization', 'Bearer test-key');
        });

        $this->assertSame(1, ExternalEvent::query()->where('title', 'Riga P1')->count());
        $this->assertTrue(ExternalEvent::query()->where('title', 'Riga P1')->firstOrFail()->is_live);
        $this->assertSame('skipped', ExternalEvent::query()->where('source_id', '9')->value('status'));
        $this->assertSame(6, ExternalRanking::query()->where('gender', 'men')->count());

        $host = User::factory()->create();
        Event::factory()->create([
            'user_id' => $host->id,
            'sport' => 'padel',
            'visibility' => 'public',
            'event_date' => now()->addDay(),
        ]);

        $this->get(route('events.board'))
            ->assertOk()
            ->assertSee('Pro padel this week')
            ->assertSee('Riga P1')
            ->assertSee('LIVE')
            ->assertSee('Official site →')
            ->assertSee('World ranking')
            ->assertSee('Arturo Coello')
            ->assertSee('▲ 2')
            ->assertSee('Gemma Triay')
            ->assertSee('▼ 1')
            ->assertSee('Data: padelapi.org')
            ->assertSee('Play padel in Riga this week')
            ->assertSee('1 open game')
            ->assertSee('Find a game')
            ->assertSee('Coming up')
            ->assertSee('Madrid Open')
            ->assertDontSee('Sixth man')
            ->assertDontSee('Cancelled Cup');

        $this->actingAs($host)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Pro padel this week')
            ->assertSee('Riga P1')
            ->assertDontSee('Madrid Open');

        $this->get(route('games.index'))
            ->assertOk()
            ->assertSee('Pro padel events')
            ->assertDontSee('Pro padel this week');

        $this->get(route('events.board'))
            ->assertSee(route('events.board'), false);
    }

    public function test_events_page_has_a_line_when_there_is_no_data(): void
    {
        $this->get(route('events.board'))
            ->assertOk()
            ->assertSee('PRO PADEL')
            ->assertSee('images/marketing/padel.webp', false)
            ->assertSee('Pro padel tournaments and rankings.')
            ->assertSee('No pro padel on yet.')
            ->assertSee("See what's on", false)
            ->assertDontSee('Pro padel this week')
            ->assertDontSee('Play padel in Riga this week');

        $user = User::factory()->create();

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Pro padel this week');
    }

    public function test_import_does_nothing_when_the_key_is_missing_or_the_api_fails(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-05 12:00:00', 'Europe/Riga'));
        config(['services.padelapi.key' => null]);
        Http::preventStrayRequests();

        $this->artisan('external:padel-api')->assertSuccessful();
        Http::assertNothingSent();

        config([
            'services.padelapi.key' => 'test-key',
            'services.padelapi.url' => 'https://padelapi.org/api',
        ]);
        Http::fake([
            'https://padelapi.org/*' => Http::response(['message' => 'nope'], 500),
        ]);

        $this->artisan('external:padel-api', ['--fresh' => true])->assertSuccessful();
        $this->assertSame(0, ExternalEvent::query()->count());
        $this->assertSame(0, ExternalRanking::query()->count());
    }

    public function test_import_skips_when_external_events_already_exist_and_stays_on_the_daily_schedule(): void
    {
        ExternalEvent::query()->create([
            'source' => 'padel_api',
            'source_id' => 'already',
            'title' => 'Already imported',
            'starts_at' => now(),
        ]);
        config(['services.padelapi.key' => 'test-key']);
        Http::preventStrayRequests();

        $this->artisan('external:padel-api', ['--if-empty' => true])->assertSuccessful();
        Http::assertNothingSent();

        $entrypoint = file_get_contents(base_path('docker/entrypoint.sh'));

        $this->assertIsString($entrypoint);
        $this->assertStringContainsString('php artisan external:padel-api --if-empty --no-interaction || true &', $entrypoint);

        $event = collect(Schedule::events())
            ->first(fn ($scheduled) => str_contains((string) $scheduled->command, 'external:padel-api'));

        $this->assertNotNull($event);
        $this->assertSame('0 6 * * *', $event->expression);
        $this->assertSame('Europe/Riga', $event->timezone);
    }

    private function fakePadelApi(): void
    {
        config([
            'services.padelapi.key' => 'test-key',
            'services.padelapi.url' => 'https://padelapi.org/api',
        ]);

        Http::preventStrayRequests();
        Http::fake(function ($request) {
            $url = $request->url();

            if (! str_contains($url, 'padelapi.org/api')) {
                return Http::response('', 404);
            }

            if ($request->header('Authorization') !== ['Bearer test-key']) {
                return Http::response('', 401);
            }

            if (str_contains($url, '/tournaments')) {
                return Http::response([
                    'data' => [
                        [
                            'id' => 1,
                            'name' => 'Riga P1',
                            'url' => 'https://padelapi.org/tournaments/1',
                            'location' => 'Riga',
                            'venue' => ['name' => 'Padel City'],
                            'country' => 'LV',
                            'level' => 'p1',
                            'status' => 'live',
                            'start_date' => '2026-12-05',
                            'end_date' => '2026-12-06',
                        ],
                        [
                            'id' => 2,
                            'name' => 'Madrid Open',
                            'url' => 'https://padelapi.org/tournaments/2',
                            'location' => 'Madrid',
                            'country' => 'ES',
                            'level' => 'fip_gold',
                            'status' => 'pending',
                            'start_date' => '2026-12-20',
                            'end_date' => '2026-12-22',
                        ],
                        [
                            'id' => 9,
                            'name' => 'Cancelled Cup',
                            'url' => 'https://padelapi.org/tournaments/9',
                            'location' => 'Riga',
                            'country' => 'LV',
                            'status' => 'cancelled',
                            'start_date' => '2026-12-08',
                            'end_date' => '2026-12-08',
                        ],
                    ],
                    'meta' => ['current_page' => 1, 'last_page' => 1],
                ]);
            }

            if (str_contains($url, 'category=women')) {
                return Http::response([
                    'data' => [[
                        'name' => 'Gemma Triay',
                        'nationality' => 'ES',
                        'ranking' => 1,
                        'ranking_diff' => -1,
                        'points' => 9200,
                    ]],
                ]);
            }

            $men = [];

            for ($rank = 1; $rank <= 6; $rank++) {
                $men[] = [
                    'name' => match ($rank) {
                        1 => 'Arturo Coello',
                        6 => 'Sixth man',
                        default => 'Player '.$rank,
                    },
                    'nationality' => 'ES',
                    'ranking' => $rank,
                    'ranking_diff' => $rank === 1 ? 2 : 0,
                    'points' => 15000 - $rank,
                ];
            }

            return Http::response(['data' => $men]);
        });
    }
}
