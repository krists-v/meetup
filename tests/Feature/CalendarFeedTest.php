<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class CalendarFeedTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_the_feed_lists_hosted_and_joined_games_and_drops_the_rest(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-05 12:00:00'));

        $user = User::factory()->create();
        $user->ensureCalendarToken();
        $other = User::factory()->create();

        $hosted = $this->game($user, '2026-12-20 19:00:00', 'Hosted padel');
        $joined = $this->game($other, '2026-12-12 18:00:00', 'Joined tennis');
        $joined->participants()->attach($user->id, ['status' => 'going']);
        $recent = $this->game($user, '2026-11-20 18:00:00', 'Recent floorball');
        $old = $this->game($user, '2026-10-01 18:00:00', 'Old football');
        $maybe = $this->game($other, '2026-12-18 18:00:00', 'Maybe bowling');
        $maybe->participants()->attach($user->id, ['status' => 'maybe']);
        $left = $this->game($other, '2026-12-19 18:00:00', 'Left climb');
        $left->participants()->attach($user->id, ['status' => 'not_going']);
        $poll = $this->game($user, '2026-12-21 18:00:00', 'Pick a time', ['schedule_type' => 'poll']);
        $private = $this->game($user, '2026-12-22 18:00:00', 'Private run', ['visibility' => 'private']);
        $cancelled = $this->game($user, '2026-12-23 18:00:00', 'Cancelled game');
        $cancelled->delete();

        $ics = $this->get(route('calendar.feed', ['token' => $user->calendar_token]));

        $ics->assertOk();
        $ics->assertHeader('content-type', 'text/calendar; charset=utf-8');
        $body = $ics->getContent();

        $this->assertStringContainsString('TZID:Europe/Riga', $body);
        $this->assertStringContainsString('X-WR-CALNAME:EJAM', $body);
        $this->assertStringContainsString('UID:event-'.$hosted->id.'-'.$hosted->invite_token.'@varza', $body);
        $this->assertStringContainsString('DTSTART;TZID=Europe/Riga:20261220T190000', $body);
        $this->assertStringContainsString('SUMMARY:Hosted padel', $body);
        $this->assertStringContainsString('SUMMARY:Joined tennis', $body);
        $this->assertStringContainsString('SUMMARY:Recent floorball', $body);
        $this->assertStringContainsString('SUMMARY:Private run', $body);
        $this->assertStringContainsString('URL:'.route('events.show', $hosted), $body);
        $this->assertStringContainsString('URL:'.route('events.invite', $private->invite_token), $body);
        $this->assertStringNotContainsString('Old football', $body);
        $this->assertStringNotContainsString('Maybe bowling', $body);
        $this->assertStringNotContainsString('Left climb', $body);
        $this->assertStringNotContainsString('Pick a time', $body);
        $this->assertStringNotContainsString('Cancelled game', $body);

        $this->get(route('calendar.feed', ['token' => str_repeat('a', 40)]))->assertNotFound();
    }

    public function test_profile_shows_the_calendar_links_and_reset_kills_the_old_one(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Add to Google Calendar', false)
            ->assertSee('Add to Apple Calendar', false)
            ->assertSee('Copy link', false)
            ->assertSee('Reset link', false)
            ->assertSee($user->fresh()->googleCalendarUrl(), false)
            ->assertSee($user->fresh()->calendarWebcalUrl(), false);

        $old = $user->fresh()->calendar_token;

        $this->actingAs($user)
            ->post(route('profile.calendar.reset'))
            ->assertRedirect(route('profile.edit'));

        $this->assertNotSame($old, $user->fresh()->calendar_token);
        $this->get(route('calendar.feed', ['token' => $old]))->assertNotFound();
        $this->get(route('calendar.feed', ['token' => $user->fresh()->calendar_token]))->assertOk();
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function game(User $host, string $when, string $title, array $extra = []): Event
    {
        return Event::factory()->create(array_merge([
            'user_id' => $host->id,
            'title' => $title,
            'sport' => 'padel',
            'event_date' => $when,
            'location' => 'Park pitch',
            'visibility' => 'public',
            'max_participants' => 4,
        ], $extra));
    }
}
