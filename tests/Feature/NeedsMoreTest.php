<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class NeedsMoreTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_needs_more_is_only_one_or_two_spots_inside_a_day(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-28 10:00:00'));

        $two = $this->game(now()->addHours(5), 4, 2);
        $this->assertSame('Needs 2 more', $two->needsMoreLabel());

        $one = $this->game(now()->addHours(20), 3, 2);
        $this->assertSame('Needs 1 more', $one->needsMoreLabel());

        $this->assertNull($this->game(now()->addHours(25), 2, 0)->needsMoreLabel());
        $this->assertNull($this->game(now()->subHour(), 2, 0)->needsMoreLabel());
        $this->assertNull($this->game(now()->addHours(2), 8, 0)->needsMoreLabel());
        $this->assertNull($this->game(now()->addHours(2), null, 0)->needsMoreLabel());

        $poll = $this->game(now()->addHours(3), 2, 0);
        $poll->schedule_type = 'poll';
        $poll->save();
        $this->assertNull($poll->fresh()->needsMoreLabel());

        $card = (string) $this->blade('<x-ui.game-card :event="$event" />', ['event' => $two]);
        $this->assertStringContainsString('Needs 2 more', $card);
        $this->assertStringContainsString('data-status-pill', $card);
        $this->assertStringNotContainsString('spots left', $card);

        $full = $this->game(now()->addHours(3), 1, 1);
        $pill = (string) $this->blade('<x-ui.status-pill :event="$event" />', ['event' => $full]);
        $this->assertStringContainsString('Full', $pill);
        $this->assertStringNotContainsString('Needs', $pill);
        $this->assertStringNotContainsString('in 3 h', $pill);

        $openToday = $this->game(now()->addHours(4), 8, 0);
        $time = (string) $this->blade('<x-ui.status-pill :event="$event" />', ['event' => $openToday]);
        $this->assertStringContainsString('in 4 h', $time);
        $this->assertStringNotContainsString('Needs', $time);

        $crowded = $this->game(now()->addHours(6), 3, 2, [
            'visibility' => 'private',
            'come_solo' => true,
        ]);

        $tags = (string) $this->blade('<x-ui.game-tags :event="$event" needs />', ['event' => $crowded]);
        $this->assertStringContainsString('Needs 1 more', $tags);
        $this->assertStringContainsString('Come solo', $tags);
        $this->assertStringContainsString('+1', $tags);
        $this->assertStringNotContainsString('Private', $tags);

        $this->game(now()->addHours(2), 3, 2, [
            'title' => 'Short tennis',
            'sport' => 'tennis',
            'visibility' => 'public',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Needs 1 more · in 2 h')
            ->assertSee('Short tennis');
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function game(Carbon $when, ?int $max, int $going, array $extra = []): Event
    {
        $event = Event::factory()->create(array_merge([
            'event_date' => $when,
            'max_participants' => $max,
            'schedule_type' => 'fixed',
            'visibility' => 'public',
        ], $extra));

        for ($i = 0; $i < $going; $i++) {
            $event->participants()->attach(User::factory()->create()->id, ['status' => 'going']);
        }

        return $event->fresh()->loadCount('goingParticipants');
    }
}
