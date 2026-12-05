<?php

namespace App\Support;

use App\Models\Event;
use App\Models\EventReminder;
use App\Models\User;
use App\Notifications\GameDayReminder;
use App\Notifications\GameReminder;
use Throwable;

class GameReminders
{
    /**
     * One note about a day before a game, then one about three hours before,
     * for each person who is going and for the host. A stored row per kind
     * keeps each send to one.
     */
    public static function send(): int
    {
        Event::retirePlayerCalls();

        return self::sendKind('24h') + self::sendKind('3h');
    }

    private static function sendKind(string $kind): int
    {
        $events = Event::query()
            ->with(['creator', 'goingParticipants'])
            ->where('schedule_type', '!=', 'poll')
            ->where('event_date', '>', $kind === '24h' ? now()->addHours(3) : now())
            ->where('event_date', '<=', $kind === '24h' ? now()->addHours(24) : now()->addHours(3))
            ->get();

        $sent = 0;

        foreach ($events as $event) {
            $sent += self::remind($event, $kind);
        }

        return $sent;
    }

    private static function remind(Event $event, string $kind): int
    {
        if ($kind === '24h' && $event->created_at !== null && $event->created_at->gt($event->event_date->copy()->subHours(24))) {
            return 0;
        }

        $people = collect($event->goingParticipants->all())
            ->push($event->creator)
            ->filter(fn ($person) => $person instanceof User)
            ->unique('id')
            ->values();

        $sent = 0;

        foreach ($people as $person) {
            if (! $person->game_reminders) {
                continue;
            }

            $already = EventReminder::query()
                ->where('event_id', $event->id)
                ->where('user_id', $person->id)
                ->where('kind', $kind)
                ->exists();

            if ($already) {
                continue;
            }

            try {
                $person->notify($kind === '24h' ? new GameDayReminder($event) : new GameReminder($event));
            } catch (Throwable $exception) {
                report($exception);

                continue;
            }

            EventReminder::query()->insertOrIgnore([
                'event_id' => $event->id,
                'user_id' => $person->id,
                'kind' => $kind,
                'sent_at' => now(),
            ]);

            $sent++;
        }

        return $sent;
    }
}
