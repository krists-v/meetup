<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use App\Models\UserBadge;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schedule;
use Tests\TestCase;

class LeaderboardTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_the_board_ranks_this_month_and_close_awards_champions_once(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-20 15:00:00', 'Europe/Riga'));

        $ada = User::factory()->create(['name' => 'Ada']);
        $bo = User::factory()->create(['name' => 'Bo']);
        $host = User::factory()->create(['name' => 'Host']);

        $this->played($ada, $host, 'Arena', 2);
        $this->played($bo, $host, 'Park', 1);

        Event::factory()->create([
            'user_id' => $host->id,
            'location' => 'Arena',
            'event_date' => Carbon::parse('2026-11-18 18:00:00', 'Europe/Riga'),
        ]);

        Event::factory()->create([
            'user_id' => $ada->id,
            'location' => 'Later',
            'event_date' => Carbon::parse('2026-11-28 18:00:00', 'Europe/Riga'),
        ]);

        $missed = Event::factory()->create([
            'user_id' => $host->id,
            'location' => 'Arena',
            'event_date' => Carbon::parse('2026-11-10 18:00:00', 'Europe/Riga'),
        ]);
        $missed->participants()->attach($bo->id, ['status' => 'going', 'attended' => false]);

        $open = Event::factory()->create([
            'user_id' => $host->id,
            'location' => 'Park',
            'event_date' => Carbon::parse('2026-11-12 18:00:00', 'Europe/Riga'),
        ]);
        $open->participants()->attach($ada->id, ['status' => 'going', 'attended' => null]);

        $this->actingAs($bo)
            ->get(route('leaderboard'))
            ->assertOk()
            ->assertSee('November 2026')
            ->assertSee('Ada')
            ->assertSee('You are #2')
            ->assertSee('3 games')
            ->assertSee('Arena')
            ->assertSee('Host');

        Carbon::setTestNow(Carbon::parse('2026-12-01 00:20:00', 'Europe/Riga'));

        $this->artisan('leaderboard:close')->assertSuccessful();
        $this->artisan('leaderboard:close')->assertSuccessful();

        $this->assertSame(1, UserBadge::query()->where('badge', 'champion_played')->where('period', '2026-11')->count());
        $this->assertSame(1, UserBadge::query()->where('badge', 'champion_host')->where('period', '2026-11')->count());
        $this->assertSame(1, UserBadge::query()->where('badge', 'champion_venue')->where('period', '2026-11')->count());
        $this->assertSame($ada->id, UserBadge::query()->where('badge', 'champion_played')->value('user_id'));
        $this->assertSame($host->id, UserBadge::query()->where('badge', 'champion_host')->value('user_id'));
        $this->assertSame($ada->id, UserBadge::query()->where('badge', 'champion_venue')->value('user_id'));

        $this->get(route('leaderboard'))
            ->assertOk()
            ->assertSee('Champions · Nov 2026')
            ->assertSee('Most games played: Ada')
            ->assertSee('Top host: Host')
            ->assertSee('Most active venue: Arena');

        $close = collect(Schedule::events())
            ->first(fn ($scheduled) => str_contains((string) $scheduled->command, 'leaderboard:close'));

        $this->assertNotNull($close);
        $this->assertSame('15 0 1 * *', $close->expression);
        $this->assertSame('Europe/Riga', $close->timezone);
    }

    private function played(User $player, User $host, string $location, int $times): void
    {
        foreach (range(1, $times) as $day) {
            $event = Event::factory()->create([
                'user_id' => $host->id,
                'location' => $location,
                'event_date' => Carbon::parse('2026-11-0'.$day.' 18:00:00', 'Europe/Riga'),
            ]);
            $event->participants()->attach($player->id, [
                'status' => 'going',
                'attended' => true,
            ]);
        }
    }
}
