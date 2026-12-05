<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PlayerCallTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_only_the_host_can_ask_for_a_player_when_one_or_two_spots_are_open(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-05 10:00:00'));

        $host = User::factory()->create();
        $player = User::factory()->create();
        $event = $this->game($host, now()->setTime(19, 0), 2);
        $event->participants()->attach($player->id, ['status' => 'going']);

        $line = 'We need 1 more for padel tonight 19:00 at Park pitch — join on EJAM: '.route('events.show', $event);

        $this->actingAs($player)
            ->post(route('events.player-call', $event), ['needs_player' => '1'])
            ->assertForbidden();

        $this->actingAs($host)
            ->from(route('events.show', $event))
            ->post(route('events.player-call', $event), ['needs_player' => '1'])
            ->assertRedirect(route('events.show', $event));

        $this->assertTrue($event->fresh()->needs_player);

        $this->actingAs($host)
            ->get(route('events.show', $event))
            ->assertOk()
            ->assertSee('Need a player', false)
            ->assertSee($line, false)
            ->assertSee('data-copy-link="'.e($line).'"', false)
            ->assertSee('data-native-share', false)
            ->assertSee('data-share-text="'.e($line).'"', false);

        $this->get(route('games.index'))
            ->assertOk()
            ->assertSee('Need a player');

        $this->actingAs($host)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Need a player');
    }

    public function test_find_a_game_lists_a_player_call_ahead_of_an_earlier_game(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-05 10:00:00'));

        $host = User::factory()->create();
        $early = $this->game($host, now()->addDays(2), 4, ['title' => 'Early kickabout']);
        $late = $this->game($host, now()->addDays(4)->setTime(19, 0), 2, [
            'title' => 'Late padel',
            'needs_player' => true,
        ]);
        $late->participants()->attach(User::factory()->create()->id, ['status' => 'going']);

        $this->get(route('games.index'))
            ->assertOk()
            ->assertSeeInOrder(['Late padel', 'Early kickabout']);

        $this->assertTrue($late->fresh()->seekingPlayer());
        $this->assertFalse($early->fresh()->seekingPlayer());
    }

    public function test_a_full_game_turns_the_call_off_and_a_past_game_cannot_turn_it_on(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-05 10:00:00'));

        $host = User::factory()->create();
        $event = $this->game($host, now()->setTime(19, 0), 2, ['needs_player' => true]);
        $event->participants()->attach(User::factory()->create()->id, ['status' => 'going']);

        $this->actingAs(User::factory()->create())
            ->post(route('events.rsvp', $event), ['status' => 'going'])
            ->assertRedirect();

        $this->assertFalse($event->fresh()->needs_player);

        $this->get(route('games.index'))
            ->assertOk()
            ->assertDontSee('Need a player');

        $past = $this->game($host, now()->subHour(), 2);

        $this->actingAs($host)
            ->post(route('events.player-call', $past), ['needs_player' => '1'])
            ->assertRedirect()
            ->assertSessionHasErrors('needs_player');

        $this->assertFalse($past->fresh()->needs_player);
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function game(User $host, \DateTimeInterface $when, ?int $spots, array $extra = []): Event
    {
        return Event::factory()->create(array_merge([
            'user_id' => $host->id,
            'title' => 'Thursday padel',
            'sport' => 'padel',
            'event_date' => $when,
            'location' => 'Park pitch',
            'visibility' => 'public',
            'max_participants' => $spots,
        ], $extra));
    }
}
