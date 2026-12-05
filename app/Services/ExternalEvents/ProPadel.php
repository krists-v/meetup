<?php

namespace App\Services\ExternalEvents;

use App\Models\Event;
use App\Models\ExternalEvent;
use App\Models\ExternalRanking;
use Illuminate\Support\Collection;

class ProPadel
{
    /**
     * Week card is the next 7 days. The Events page lists the rest through 30 days.
     *
     * @return array{
     *     proTournaments: Collection<int, ExternalEvent>,
     *     laterTournaments: Collection<int, ExternalEvent>,
     *     rankingsMen: Collection<int, ExternalRanking>,
     *     rankingsWomen: Collection<int, ExternalRanking>,
     *     openPadelCount: int,
     *     showProPadel: bool,
     *     hasProData: bool
     * }
     */
    public static function viewData(): array
    {
        $zone = 'Europe/Riga';
        $from = now()->timezone($zone)->startOfDay()->utc();
        $weekEnd = now()->timezone($zone)->startOfDay()->addDays(7)->endOfDay()->utc();
        $monthEnd = now()->timezone($zone)->startOfDay()->addDays(30)->endOfDay()->utc();

        $upcoming = ExternalEvent::query()
            ->where('source', 'padel_api')
            ->where('status', 'published')
            ->where('starts_at', '<=', $monthEnd)
            ->where(function ($query) use ($from): void {
                $query->where('ends_at', '>=', $from)
                    ->orWhere(function ($query) use ($from): void {
                        $query->whereNull('ends_at')->where('starts_at', '>=', $from);
                    });
            })
            ->orderBy('starts_at')
            ->get();

        $week = $upcoming->filter(fn (ExternalEvent $event): bool => $event->starts_at->lessThanOrEqualTo($weekEnd))->values();
        $later = $upcoming->reject(fn (ExternalEvent $event): bool => $event->starts_at->lessThanOrEqualTo($weekEnd))->values();
        $men = self::rankings('men');
        $women = self::rankings('women');
        $show = $week->isNotEmpty() || $men->isNotEmpty() || $women->isNotEmpty();

        return [
            'proTournaments' => $week,
            'laterTournaments' => $later,
            'rankingsMen' => $men,
            'rankingsWomen' => $women,
            'openPadelCount' => Event::query()->public()->upcoming()->where('sport', 'padel')->count(),
            'showProPadel' => $show,
            'hasProData' => $show || $later->isNotEmpty(),
        ];
    }

    /**
     * @return Collection<int, ExternalRanking>
     */
    private static function rankings(string $gender): Collection
    {
        return ExternalRanking::query()
            ->where('source', 'padel_api')
            ->where('gender', $gender)
            ->orderBy('rank')
            ->limit(5)
            ->get();
    }
}
