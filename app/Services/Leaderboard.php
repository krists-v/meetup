<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserBadge;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class Leaderboard
{
    public function __construct(private BadgeService $badges) {}

    public function month(?Carbon $month = null): Carbon
    {
        return ($month ?? now('Europe/Riga'))->copy()->timezone('Europe/Riga')->startOfMonth();
    }

    /**
     * @return array{played: Collection<int, object>, hosts: Collection<int, object>, venues: Collection<int, object>}
     */
    public function standings(?Carbon $month = null): array
    {
        $start = $this->month($month);
        $end = $start->copy()->endOfMonth();

        return [
            'played' => $this->played($start, $end),
            'hosts' => $this->hosts($start, $end),
            'venues' => $this->venues($start, $end),
        ];
    }

    /**
     * @param  Collection<int, object>  $rows
     * @return array{rank: int, total: int}|null
     */
    public function rank(Collection $rows, int $userId): ?array
    {
        $mine = $rows->first(fn (object $row) => (int) $row->user_id === $userId);

        if ($mine === null || (int) $mine->total < 1) {
            return null;
        }

        $better = $rows->filter(fn (object $row) => (int) $row->total > (int) $mine->total)->count();

        return [
            'rank' => $better + 1,
            'total' => (int) $mine->total,
        ];
    }

    public function close(Carbon $month): int
    {
        $start = $this->month($month);
        $standings = $this->standings($start);
        $period = $start->format('Y-m');
        $awarded = 0;

        $played = $standings['played']->first();
        if ($played !== null && $this->give((int) $played->user_id, 'champion_played', $period)) {
            $awarded++;
        }

        $host = $standings['hosts']->first();
        if ($host !== null && $this->give((int) $host->user_id, 'champion_host', $period)) {
            $awarded++;
        }

        $venue = $standings['venues']->first();
        if ($venue !== null) {
            $playerId = $this->topPlayerAt((string) $venue->location, $start, $start->copy()->endOfMonth());
            if ($playerId !== null && $this->give($playerId, 'champion_venue', $period)) {
                $awarded++;
            }
        }

        return $awarded;
    }

    /**
     * @return array{label: string, played: ?User, host: ?User, venue: ?string, venue_player: ?User}
     */
    public function champions(Carbon $month): array
    {
        $start = $this->month($month);
        $period = $start->format('Y-m');
        $badges = UserBadge::query()
            ->with('user')
            ->where('period', $period)
            ->whereIn('badge', array_keys(BadgeService::CHAMPIONS))
            ->get()
            ->keyBy('badge');
        $venue = $this->venues($start, $start->copy()->endOfMonth())->first();

        return [
            'label' => $start->format('M Y'),
            'played' => $badges->get('champion_played')?->user,
            'host' => $badges->get('champion_host')?->user,
            'venue' => $venue ? (string) $venue->location : null,
            'venue_player' => $badges->get('champion_venue')?->user,
        ];
    }

    private function give(int $userId, string $key, string $period): bool
    {
        $user = User::query()->find($userId);

        if ($user === null) {
            return false;
        }

        return $this->badges->award($user, $key, $period) !== null;
    }

    /**
     * @return Collection<int, object>
     */
    private function played(Carbon $start, Carbon $end): Collection
    {
        return DB::table('event_user')
            ->join('events', 'events.id', '=', 'event_user.event_id')
            ->join('users', 'users.id', '=', 'event_user.user_id')
            ->where('event_user.status', 'going')
            ->where(fn ($query) => $query->whereNull('event_user.attended')->orWhere('event_user.attended', true))
            ->whereBetween('events.event_date', [$start, $end])
            ->where('events.event_date', '<', now())
            ->tap(fn ($query) => $this->skipPolls($query, 'events.schedule_type'))
            ->groupBy('users.id', 'users.name')
            ->orderByDesc('total')
            ->orderBy('users.id')
            ->select('users.id as user_id', 'users.name', DB::raw('count(*) as total'))
            ->get();
    }

    /**
     * @return Collection<int, object>
     */
    private function hosts(Carbon $start, Carbon $end): Collection
    {
        return DB::table('events')
            ->join('users', 'users.id', '=', 'events.user_id')
            ->whereBetween('events.event_date', [$start, $end])
            ->where('events.event_date', '<', now())
            ->tap(fn ($query) => $this->skipPolls($query, 'events.schedule_type'))
            ->groupBy('users.id', 'users.name')
            ->orderByDesc('total')
            ->orderBy('users.id')
            ->select('users.id as user_id', 'users.name', DB::raw('count(*) as total'))
            ->get();
    }

    /**
     * @return Collection<int, object>
     */
    private function venues(Carbon $start, Carbon $end): Collection
    {
        return DB::table('events')
            ->whereBetween('event_date', [$start, $end])
            ->where('event_date', '<', now())
            ->whereNotNull('location')
            ->where('location', '!=', '')
            ->tap(fn ($query) => $this->skipPolls($query, 'schedule_type'))
            ->groupBy('location')
            ->orderByDesc('total')
            ->orderBy('location')
            ->select('location', DB::raw('count(*) as total'))
            ->get();
    }

    private function topPlayerAt(string $location, Carbon $start, Carbon $end): ?int
    {
        $row = DB::table('event_user')
            ->join('events', 'events.id', '=', 'event_user.event_id')
            ->where('events.location', $location)
            ->where('event_user.status', 'going')
            ->where(fn ($query) => $query->whereNull('event_user.attended')->orWhere('event_user.attended', true))
            ->whereBetween('events.event_date', [$start, $end])
            ->where('events.event_date', '<', now())
            ->tap(fn ($query) => $this->skipPolls($query, 'events.schedule_type'))
            ->groupBy('event_user.user_id')
            ->orderByDesc('total')
            ->orderBy('event_user.user_id')
            ->select('event_user.user_id', DB::raw('count(*) as total'))
            ->first();

        return $row === null ? null : (int) $row->user_id;
    }

    private function skipPolls(object $query, string $column): void
    {
        $query->where(function ($inner) use ($column) {
            $inner->whereNull($column)->orWhere($column, '!=', 'poll');
        });
    }
}
