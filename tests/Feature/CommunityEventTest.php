<?php

namespace Tests\Feature;

use App\Models\CommunityEvent;
use App\Models\Event;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CommunityEventTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_the_board_groups_upcoming_events_and_hides_past_ones(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-09 12:00:00', 'Europe/Riga'));
        $host = User::factory()->create(['name' => 'Ada']);

        CommunityEvent::factory()->create([
            'user_id' => $host->id,
            'title' => 'Friday clinic',
            'type' => 'clinic',
            'sport' => 'tennis',
            'starts_at' => Carbon::parse('2026-12-11 18:00:00', 'Europe/Riga'),
        ]);
        CommunityEvent::factory()->create([
            'user_id' => $host->id,
            'title' => 'January social',
            'type' => 'social',
            'sport' => 'football',
            'starts_at' => Carbon::parse('2026-12-20 18:00:00', 'Europe/Riga'),
        ]);
        CommunityEvent::factory()->create([
            'user_id' => $host->id,
            'title' => 'Already over',
            'starts_at' => Carbon::parse('2026-12-08 18:00:00', 'Europe/Riga'),
        ]);

        $this->get(route('events.board'))
            ->assertOk()
            ->assertSee('This week')
            ->assertSee('Friday clinic')
            ->assertSee('Later')
            ->assertSee('January social')
            ->assertDontSee('Already over')
            ->assertSee('Post an event')
            ->assertSee('Tournaments, open courts, and socials near you.')
            ->assertSee(route('register', ['next' => '/events/new']), false)
            ->assertDontSee('Pro padel');

        $this->get(route('events.board', ['sport' => 'tennis']))
            ->assertOk()
            ->assertSee('Friday clinic')
            ->assertDontSee('January social');

        $this->get(route('events.board', ['type' => 'social']))
            ->assertOk()
            ->assertSee('January social')
            ->assertDontSee('Friday clinic');
    }

    public function test_a_player_can_post_edit_and_remove_their_event(): void
    {
        $player = User::factory()->create();
        $other = User::factory()->create();
        $venue = Venue::factory()->create(['name' => 'Arena hall', 'lat' => 56.95, 'lng' => 24.1]);

        $this->actingAs($player)
            ->post(route('community-events.store'), [
                'title' => 'Open court Sunday',
                'type' => 'open_court',
                'sport' => 'padel',
                'starts_at' => now()->addDays(2)->format('Y-m-d\TH:i'),
                'venue_id' => $venue->id,
                'price' => 'Free',
                'url' => 'https://example.com/court',
                'description' => 'Bring a racket.',
            ])
            ->assertRedirect();

        $event = CommunityEvent::query()->firstOrFail();
        $this->assertSame('open-court-sunday', $event->slug);
        $this->assertSame($venue->id, $event->venue_id);
        $this->assertEquals(56.95, (float) $event->latitude);

        $this->get(route('community-events.show', $event))
            ->assertOk()
            ->assertSee('Open court Sunday')
            ->assertSee('Arena hall')
            ->assertSee('property="og:title"', false)
            ->assertSee('Open court Sunday', false)
            ->assertSee(route('community-events.calendar', $event), false);

        $this->get(route('community-events.calendar', $event))
            ->assertOk()
            ->assertSee('BEGIN:VCALENDAR', false)
            ->assertSee('Open court Sunday', false);

        $this->actingAs($other)
            ->put(route('community-events.update', $event), [
                'title' => 'Taken over',
                'type' => 'social',
                'sport' => 'football',
                'starts_at' => now()->addDay()->format('Y-m-d\TH:i'),
            ])
            ->assertForbidden();

        $this->actingAs($other)
            ->delete(route('community-events.destroy', $event))
            ->assertForbidden();

        $this->actingAs($player)
            ->put(route('community-events.update', $event), [
                'title' => 'Open court Sunday',
                'type' => 'open_court',
                'sport' => 'multi',
                'starts_at' => now()->addDays(2)->format('Y-m-d\TH:i'),
                'url' => 'javascript:alert(1)',
            ])
            ->assertSessionHasErrors('url');

        config(['ejam.admin_emails' => ['admin@ejam.test']]);
        $admin = User::factory()->create(['email' => 'admin@ejam.test']);

        $this->actingAs($admin)
            ->delete(route('community-events.destroy', $event))
            ->assertRedirect(route('events.board'));

        $this->assertSame(0, CommunityEvent::query()->count());
    }

    public function test_posting_is_limited_to_five_a_day_and_guests_are_sent_to_sign_up(): void
    {
        $player = User::factory()->create();
        $payload = [
            'title' => 'Clinic',
            'type' => 'clinic',
            'sport' => 'tennis',
            'starts_at' => now()->addDay()->format('Y-m-d\TH:i'),
        ];

        foreach (range(1, 5) as $n) {
            $this->actingAs($player)
                ->post(route('community-events.store'), [...$payload, 'title' => 'Clinic '.$n])
                ->assertRedirect();
        }

        $this->actingAs($player)
            ->post(route('community-events.store'), [...$payload, 'title' => 'Clinic 6'])
            ->assertStatus(429);

        auth()->logout();

        $this->get(route('community-events.create'))
            ->assertRedirect(route('login'));
    }

    public function test_a_casual_game_route_still_works_and_padel_import_is_gone(): void
    {
        $game = Event::factory()->create([
            'title' => 'Thursday five-a-side',
            'visibility' => 'public',
        ]);

        $this->get(route('events.show', $game))
            ->assertOk()
            ->assertSee('Thursday five-a-side');

        $this->get(route('games.index'))
            ->assertOk()
            ->assertSee('Events →')
            ->assertSee('>Play<', false)
            ->assertDontSee('Pro padel');

        $this->assertFalse(Schema::hasTable('external_events'));
        $this->assertFalse(Schema::hasTable('external_rankings'));
        $this->assertTrue(Schema::hasTable('community_events'));
        $this->assertArrayNotHasKey('external:padel-api', Artisan::all());

        $entrypoint = file_get_contents(base_path('docker/entrypoint.sh'));
        $this->assertIsString($entrypoint);
        $this->assertStringNotContainsString('external:padel-api', $entrypoint);
        $this->assertStringNotContainsString('PADEL_API', (string) file_get_contents(base_path('.env.example')));

        $scheduled = collect(Schedule::events())
            ->first(fn ($event) => str_contains((string) $event->command, 'external:padel-api'));
        $this->assertNull($scheduled);

        $listed = CommunityEvent::factory()->create(['title' => 'Listed cup']);
        $base = rtrim((string) config('app.url'), '/');

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee('<loc>'.$base.'/happenings/'.$listed->slug.'</loc>', false);
    }
}
