<?php

namespace App\Services;

use App\Models\Event;
use App\Models\User;
use App\Models\UserBadge;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class BadgeService
{
    public const LIFETIME = '';

    /**
     * @var array<string, string>
     */
    public const CHAMPIONS = [
        'champion_played' => 'Most games played',
        'champion_host' => 'Top host',
        'champion_venue' => 'Most active venue',
    ];

    /**
     * @return array<string, array{name: string, tier: string, goal: int, detail: string, icon: string}>
     */
    public static function catalog(): array
    {
        return [
            'first_game' => [
                'name' => 'First game',
                'tier' => 'bronze',
                'goal' => 1,
                'detail' => 'Play one game that has already happened.',
                'icon' => 'spark-ball',
            ],
            'games_10' => [
                'name' => '10 games',
                'tier' => 'bronze',
                'goal' => 10,
                'detail' => 'Play 10 games that have already happened.',
                'icon' => 'streak-10',
            ],
            'games_25' => [
                'name' => '25 games',
                'tier' => 'silver',
                'goal' => 25,
                'detail' => 'Play 25 games that have already happened.',
                'icon' => 'streak-25',
            ],
            'games_50' => [
                'name' => '50 games',
                'tier' => 'gold',
                'goal' => 50,
                'detail' => 'Play 50 games that have already happened.',
                'icon' => 'streak-50',
            ],
            'host_5' => [
                'name' => 'Host of 5',
                'tier' => 'silver',
                'goal' => 5,
                'detail' => 'Host 5 games that have already happened.',
                'icon' => 'flag-5',
            ],
            'host_10' => [
                'name' => 'Host of 10',
                'tier' => 'gold',
                'goal' => 10,
                'detail' => 'Host 10 games that have already happened.',
                'icon' => 'flag-10',
            ],
            'early_bird' => [
                'name' => 'Early bird',
                'tier' => 'bronze',
                'goal' => 1,
                'detail' => 'Play a game that starts before 9:00 in Riga.',
                'icon' => 'sunrise',
            ],
            'multi_sport' => [
                'name' => 'Multi-sport',
                'tier' => 'bronze',
                'goal' => 3,
                'detail' => 'Play games in 3 different sports.',
                'icon' => 'balls',
            ],
            'always_shows_up' => [
                'name' => 'Always shows up',
                'tier' => 'silver',
                'goal' => 10,
                'detail' => 'Play 10 games, with no no-shows on your record.',
                'icon' => 'shield-check',
            ],
        ];
    }

    public static function label(string $key, string $period = self::LIFETIME): string
    {
        if (isset(self::CHAMPIONS[$key]) && $period !== self::LIFETIME) {
            $when = Carbon::createFromFormat('!Y-m', $period, 'Europe/Riga');

            return 'Champion · '.($when ? $when->format('M Y') : $period);
        }

        return self::catalog()[$key]['name'] ?? $key;
    }

    /**
     * @param  Collection<int, UserBadge>  $badges
     */
    public static function notice(Collection $badges, ?string $name = null): ?string
    {
        if ($badges->isEmpty()) {
            return null;
        }

        $labels = $badges->map(fn (UserBadge $badge) => $badge->label())->unique()->join(', ');

        if ($name !== null && $name !== '') {
            return $badges->count() === 1
                ? $name.' earned a badge: '.$labels.'.'
                : $name.' earned badges: '.$labels.'.';
        }

        return $badges->count() === 1
            ? 'New badge: '.$labels.'.'
            : 'New badges: '.$labels.'.';
    }

    /**
     * @param  Collection<int, UserBadge>  $badges
     * @return list<array{name: string, tier: string, icon: string, earned: bool}>
     */
    public static function tiles(Collection $badges): array
    {
        return $badges->map(fn (UserBadge $badge): array => [
            'name' => $badge->label(),
            'tier' => $badge->tier(),
            'icon' => $badge->icon(),
            'earned' => true,
        ])->values()->all();
    }

    /**
     * @return Collection<int, UserBadge>
     */
    public function sync(User $user): Collection
    {
        $stats = $this->stats($user);
        $fresh = collect();
        $checks = [
            'first_game' => $stats['played'] >= 1,
            'games_10' => $stats['played'] >= 10,
            'games_25' => $stats['played'] >= 25,
            'games_50' => $stats['played'] >= 50,
            'host_5' => $stats['hosted'] >= 5,
            'host_10' => $stats['hosted'] >= 10,
            'early_bird' => $stats['early'],
            'multi_sport' => $stats['sports'] >= 3,
            'always_shows_up' => $stats['played'] >= 10 && $stats['no_shows'] === 0,
        ];

        foreach ($checks as $key => $earned) {
            if ($earned) {
                $badge = $this->award($user, $key);
                if ($badge !== null) {
                    $fresh->push($badge);
                }
            }
        }

        return $fresh;
    }

    public function award(User $user, string $key, string $period = self::LIFETIME): ?UserBadge
    {
        $badge = UserBadge::query()->firstOrCreate(
            [
                'user_id' => $user->id,
                'badge' => $key,
                'period' => $period,
            ],
            [
                'awarded_at' => now(),
            ],
        );

        return $badge->wasRecentlyCreated ? $badge : null;
    }

    /**
     * @return array{lifetime: list<array{key: string, name: string, tier: string, icon: string, detail: string, current: int, goal: int, earned: bool, open: bool}>, champions: Collection<int, UserBadge>}
     */
    public function progress(User $user): array
    {
        $stats = $this->stats($user);
        $earned = $user->badges()->get();
        $rows = [];

        foreach (self::catalog() as $key => $meta) {
            $current = match ($key) {
                'host_5', 'host_10' => $stats['hosted'],
                'multi_sport' => $stats['sports'],
                'early_bird' => $stats['early'] ? 1 : 0,
                'always_shows_up' => $stats['played'],
                default => $stats['played'],
            };

            $rows[] = [
                'key' => $key,
                'name' => $meta['name'],
                'tier' => $meta['tier'],
                'icon' => $meta['icon'],
                'detail' => $meta['detail'],
                'current' => min($current, $meta['goal']),
                'goal' => $meta['goal'],
                'earned' => $earned->contains(fn (UserBadge $badge) => $badge->badge === $key && (string) $badge->period === self::LIFETIME),
                'open' => $key !== 'always_shows_up' || $stats['no_shows'] === 0,
            ];
        }

        return [
            'lifetime' => $rows,
            'champions' => $earned
                ->filter(fn (UserBadge $badge) => isset(self::CHAMPIONS[$badge->badge]))
                ->sortByDesc(fn (UserBadge $badge) => $badge->period)
                ->values(),
        ];
    }

    /**
     * @return array{played: int, no_shows: int, sports: int, early: bool, hosted: int}
     */
    public function stats(User $user): array
    {
        $rows = DB::table('event_user')
            ->join('events', 'events.id', '=', 'event_user.event_id')
            ->where('event_user.user_id', $user->id)
            ->where('event_user.status', 'going')
            ->where('events.event_date', '<', now())
            ->where(function ($query) {
                $query->whereNull('events.schedule_type')
                    ->orWhere('events.schedule_type', '!=', 'poll');
            })
            ->get([
                'events.event_date',
                'events.sport',
                'events.sport_type',
                'events.custom_sport',
                'event_user.attended',
            ]);

        $attended = $rows->filter(fn (object $row) => ! self::noShow($row->attended));
        $sports = $attended
            ->map(fn (object $row) => self::sportKey($row))
            ->unique()
            ->values();

        return [
            'played' => $attended->count(),
            'no_shows' => $rows->filter(fn (object $row) => self::noShow($row->attended))->count(),
            'sports' => $sports->count(),
            'early' => $attended->contains(function (object $row) {
                return Carbon::parse($row->event_date, 'Europe/Riga')->timezone('Europe/Riga')->hour < 9;
            }),
            'hosted' => $user->createdEvents()
                ->where('event_date', '<', now())
                ->where(function ($query) {
                    $query->whereNull('schedule_type')
                        ->orWhere('schedule_type', '!=', 'poll');
                })
                ->count(),
        ];
    }

    public static function noShow(mixed $attended): bool
    {
        return $attended === false || $attended === 0 || $attended === '0';
    }

    private static function sportKey(object $row): string
    {
        $sport = $row->sport ?: $row->sport_type;

        if (! is_string($sport) || ! array_key_exists($sport, Event::SPORTS)) {
            $sport = 'other';
        }

        if ($sport === 'other' && is_string($row->custom_sport) && trim($row->custom_sport) !== '') {
            return 'other:'.mb_strtolower(trim($row->custom_sport));
        }

        return $sport;
    }
}
