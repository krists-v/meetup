<?php

namespace App\Services\ExternalEvents;

use App\Models\ExternalEvent;
use Illuminate\Support\Carbon;

class ExternalEventStore
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function upsert(array $attributes, string $status): ExternalEvent
    {
        $event = ExternalEvent::query()->firstOrNew([
            'source' => $attributes['source'],
            'source_id' => $attributes['source_id'],
        ]);

        $now = now();
        $creating = ! $event->exists;

        $event->fill([
            'title' => $attributes['title'],
            'sport' => $attributes['sport'] ?? 'padel',
            'category' => $attributes['category'] ?? null,
            'starts_at' => $attributes['starts_at'],
            'ends_at' => $attributes['ends_at'] ?? null,
            'city' => $attributes['city'] ?? null,
            'country' => $attributes['country'] ?? null,
            'venue' => $attributes['venue'] ?? null,
            'url' => $attributes['url'] ?? null,
            'raw' => $attributes['raw'] ?? null,
            'last_seen_at' => $now,
            'status' => $status,
        ]);

        if ($creating) {
            $event->imported_at = $now;
        }

        $event->is_live = $event->liveOn($now);
        $event->save();

        return $event;
    }

    public function refreshLiveFlags(): void
    {
        $now = now();

        ExternalEvent::query()
            ->where('source', 'padel_api')
            ->orderBy('id')
            ->each(function (ExternalEvent $event) use ($now): void {
                $live = $event->liveOn($now);

                if ($event->is_live !== $live) {
                    $event->is_live = $live;
                    $event->save();
                }
            });
    }

    public static function day(string $date): Carbon
    {
        return Carbon::parse($date, 'Europe/Riga')->startOfDay()->utc();
    }
}
