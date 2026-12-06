<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use App\Models\UserBadge;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schedule;
use Tests\TestCase;

class BadgeTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_badges_come_from_attended_games_and_do_not_double_up(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-20 12:00:00', 'Europe/Riga'));

        $player = User::factory()->create(['name' => 'Ada']);
        $host = User::factory()->create();

        $this->attend($player, $host, Carbon::parse('2026-11-02 08:30:00', 'Europe/Riga'), 'football');
        $this->attend($player, $host, Carbon::parse('2026-11-03 18:00:00', 'Europe/Riga'), 'padel');
        $this->attend($player, $host, Carbon::parse('2026-11-04 18:00:00', 'Europe/Riga'), 'tennis');

        $unmarked = Event::factory()->create([
            'user_id' => $host->id,
            'event_date' => now()->subDay(),
            'sport' => 'bowling',
        ]);
        $unmarked->participants()->attach($player->id, ['status' => 'going', 'attended' => null]);

        $missed = Event::factory()->create([
            'user_id' => $host->id,
            'event_date' => now()->subDays(2),
            'sport' => 'football',
        ]);
        $missed->participants()->attach($player->id, ['status' => 'going', 'attended' => false]);

        $future = Event::factory()->create([
            'user_id' => $host->id,
            'event_date' => now()->addDay(),
            'sport' => 'football',
        ]);
        $future->participants()->attach($player->id, ['status' => 'going', 'attended' => true]);

        foreach (range(1, 4) as $day) {
            $this->attend($player, $host, now()->subDays(5 + $day), 'football');
        }

        $this->artisan('badges:sync')->assertSuccessful();
        $keys = $player->badges()->pluck('badge')->all();

        $this->assertContains('first_game', $keys);
        $this->assertNotContains('games_10', $keys);
        $this->assertContains('early_bird', $keys);
        $this->assertContains('multi_sport', $keys);
        $this->assertNotContains('games_25', $keys);
        $this->assertNotContains('always_shows_up', $keys);

        $count = UserBadge::query()->count();
        $this->artisan('badges:sync')->assertSuccessful();
        $this->assertSame($count, UserBadge::query()->count());

        $this->actingAs($player)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('First game')
            ->assertSee('8/10')
            ->assertSee('3/10')
            ->assertSee('How badges work')
            ->assertSee('This month\'s board', false)
            ->assertDontSee('Show-up')
            ->assertDontSee('Hosted');

        $new = User::factory()->create(['name' => 'Nia']);
        $game = Event::factory()->create([
            'user_id' => $host->id,
            'event_date' => now()->subHours(3),
        ]);
        $game->participants()->attach($new->id, ['status' => 'going']);

        $this->actingAs($host)
            ->post(route('events.roster.attendance', [$game, $new]), ['attended' => '1'])
            ->assertRedirect()
            ->assertSessionHas('status', fn (string $status) => str_contains($status, 'Marked as showed up.')
                && str_contains($status, 'Nia earned a badge: First game.'));
    }

    public function test_host_badges_count_games_that_already_happened(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-20 12:00:00', 'Europe/Riga'));
        $host = User::factory()->create();

        foreach (range(1, 5) as $day) {
            Event::factory()->create([
                'user_id' => $host->id,
                'event_date' => now()->subDays($day),
            ]);
        }

        Event::factory()->create([
            'user_id' => $host->id,
            'event_date' => now()->addDay(),
        ]);

        Event::factory()->create([
            'user_id' => $host->id,
            'event_date' => now()->subDay(),
            'schedule_type' => 'poll',
        ]);

        $this->artisan('badges:sync')->assertSuccessful();

        $this->assertTrue($host->badges()->where('badge', 'host_5')->exists());
        $this->assertFalse($host->badges()->where('badge', 'host_10')->exists());

        $newer = User::factory()->create();
        foreach (range(1, 2) as $day) {
            Event::factory()->create([
                'user_id' => $newer->id,
                'event_date' => now()->subDays($day),
            ]);
        }
        Event::factory()->create([
            'user_id' => $newer->id,
            'event_date' => now()->addDays(2),
        ]);

        $this->actingAs($newer)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('2/5')
            ->assertDontSee('Hosted');

        $upcoming = Event::factory()->create([
            'user_id' => $host->id,
            'event_date' => now()->addDay(),
            'visibility' => 'public',
            'title' => 'Saturday football',
        ]);

        $this->get(route('events.show', $upcoming))
            ->assertOk()
            ->assertSee('Host of 5');
    }

    public function test_always_shows_up_needs_ten_games_and_no_misses(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-20 12:00:00', 'Europe/Riga'));
        $player = User::factory()->create();
        $host = User::factory()->create();

        foreach (range(1, 10) as $day) {
            $this->attend($player, $host, now()->subDays($day), 'football');
        }

        $this->artisan('badges:sync')->assertSuccessful();
        $this->assertTrue($player->badges()->where('badge', 'always_shows_up')->exists());
    }

    public function test_a_game_at_nine_is_not_an_early_bird(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-20 12:00:00', 'Europe/Riga'));
        $player = User::factory()->create();
        $host = User::factory()->create();

        $this->attend($player, $host, Carbon::parse('2026-11-02 09:00:00', 'Europe/Riga'), 'football');
        $this->artisan('badges:sync')->assertSuccessful();

        $this->assertTrue($player->badges()->where('badge', 'first_game')->exists());
        $this->assertFalse($player->badges()->where('badge', 'early_bird')->exists());
    }

    public function test_badge_rules_are_public_and_the_sync_runs_overnight(): void
    {
        $this->get(route('badges'))
            ->assertOk()
            ->assertSee('First game')
            ->assertSee('Always shows up')
            ->assertSee('Champion · Nov 2026')
            ->assertSee('resets on the 1st')
            ->assertSee('If attendance was never marked')
            ->assertSee('A cancelled game does not count')
            ->assertSee('Microsoft Fluent');

        $event = collect(Schedule::events())
            ->first(fn ($scheduled) => str_contains((string) $scheduled->command, 'badges:sync'));

        $this->assertNotNull($event);
        $this->assertSame('15 3 * * *', $event->expression);
        $this->assertSame('Europe/Riga', $event->timezone);
    }

    public function test_an_unmarked_past_game_counts_and_a_no_show_does_not(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-20 12:00:00', 'Europe/Riga'));
        $host = User::factory()->create();
        $player = User::factory()->create();

        $past = Event::factory()->create([
            'user_id' => $host->id,
            'event_date' => now()->subDay(),
            'sport' => 'football',
        ]);
        $past->participants()->attach($player->id, ['status' => 'going', 'attended' => null]);

        $this->artisan('badges:sync')->assertSuccessful();
        $this->assertTrue($player->badges()->where('badge', 'first_game')->exists());

        $this->actingAs($player)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('1/10');

        $missed = User::factory()->create();
        $noShow = Event::factory()->create([
            'user_id' => $host->id,
            'event_date' => now()->subDay(),
        ]);
        $noShow->participants()->attach($missed->id, ['status' => 'going', 'attended' => false]);
        $future = Event::factory()->create([
            'user_id' => $host->id,
            'event_date' => now()->addDay(),
        ]);
        $future->participants()->attach($missed->id, ['status' => 'going', 'attended' => null]);

        $this->artisan('badges:sync')->assertSuccessful();
        $this->assertFalse($missed->badges()->where('badge', 'first_game')->exists());
    }

    public function test_each_badge_has_its_own_picture(): void
    {
        $html = $this->get(route('badges'))->assertOk()->getContent();
        $files = [
            'spark-ball' => 'running-shoe.webp',
            'streak-10' => 'fire.webp',
            'streak-25' => 'fire.webp',
            'streak-50' => 'fire.webp',
            'flag-5' => 'megaphone.webp',
            'flag-10' => 'megaphone.webp',
            'sunrise' => 'sunrise.webp',
            'balls' => 'soccer.webp',
            'shield-check' => 'check.webp',
            'trophy' => 'trophy.webp',
        ];

        foreach ($files as $icon => $file) {
            $this->assertFileExists(public_path('images/badges/'.$file));
            $this->assertMatchesRegularExpression(
                '/data-award-icon="'.preg_quote($icon, '/').'"[\s\S]{0,600}'.preg_quote($file, '/').'/',
                $html
            );
        }

        $this->assertStringContainsString('basketball.webp', $html);
        foreach (['>10<', '>25<', '>50<', '>5<'] as $number) {
            $this->assertStringContainsString($number, $html);
        }
    }

    private function attend(User $player, User $host, Carbon $when, string $sport): void
    {
        $event = Event::factory()->create([
            'user_id' => $host->id,
            'event_date' => $when,
            'sport' => $sport,
            'sport_type' => $sport,
        ]);
        $event->participants()->attach($player->id, [
            'status' => 'going',
            'attended' => true,
        ]);
    }
}
