<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'avatar_path',
        'bio',
        'city',
        'favorite_sports',
        'sport_levels',
        'game_reminders',
        'google_id',
        'google_avatar',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'calendar_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'favorite_sports' => 'array',
            'sport_levels' => 'array',
            'game_reminders' => 'boolean',
        ];
    }

    public function isAdmin(): bool
    {
        $emails = config('ejam.admin_emails', []);
        $email = strtolower((string) $this->email);

        return is_array($emails) && in_array($email, $emails, true);
    }

    public function sportLevel(?string $sport): ?string
    {
        if ($sport === null || ! array_key_exists($sport, Event::SPORTS)) {
            return null;
        }

        $level = ($this->sport_levels ?? [])[$sport] ?? null;

        return is_string($level) && array_key_exists($level, Event::LEVELS) ? $level : null;
    }

    public function sportLevelLabel(?string $sport): ?string
    {
        $level = $this->sportLevel($sport);

        return $level === null ? null : Event::LEVELS[$level];
    }

    public function avatarUrl(): ?string
    {
        if (filled($this->avatar_path)) {
            return route('avatars.show', $this).'?v='.$this->updated_at?->getTimestamp();
        }

        return filled($this->google_avatar) ? $this->google_avatar : null;
    }

    public function deleteAvatarFile(): void
    {
        if (filled($this->avatar_path)) {
            Storage::disk('avatars')->delete($this->avatar_path);
        }
    }

    public function ensureCalendarToken(): string
    {
        if (is_string($this->calendar_token) && $this->calendar_token !== '') {
            return $this->calendar_token;
        }

        do {
            $token = Str::random(40);
        } while (static::query()->where('calendar_token', $token)->exists());

        $this->forceFill(['calendar_token' => $token])->save();

        return $token;
    }

    public function calendarFeedUrl(): string
    {
        return route('calendar.feed', ['token' => $this->calendar_token]);
    }

    public function calendarWebcalUrl(): string
    {
        return (string) preg_replace('#^https?://#', 'webcal://', $this->calendarFeedUrl());
    }

    public function googleCalendarUrl(): string
    {
        return 'https://calendar.google.com/calendar/render?cid='.rawurlencode($this->calendarWebcalUrl());
    }

    /**
     * Upcoming games, plus the last 30 days, that this person hosts or is in.
     *
     * @return Collection<int, Event>
     */
    public function calendarEvents(): Collection
    {
        return Event::query()
            ->where('event_date', '>=', now()->subDays(30))
            ->where(function ($query) {
                $query->whereNull('schedule_type')
                    ->orWhere('schedule_type', '!=', 'poll');
            })
            ->where(function ($query) {
                $query->where('user_id', $this->id)
                    ->orWhereHas('participants', function ($query) {
                        $query->where('users.id', $this->id)
                            ->where('event_user.status', 'going');
                    });
            })
            ->orderBy('event_date')
            ->orderBy('id')
            ->get();
    }

    public function createdEvents(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    public function badges(): HasMany
    {
        return $this->hasMany(UserBadge::class);
    }

    public function topBadge(): ?UserBadge
    {
        $badges = $this->relationLoaded('badges') ? $this->badges : $this->badges()->get();

        return $badges
            ->sortByDesc(function (UserBadge $badge): int {
                $tier = match ($badge->tier()) {
                    'champion' => 4,
                    'gold' => 3,
                    'silver' => 2,
                    default => 1,
                };

                return ($tier * 1000000000) + (int) $badge->awarded_at?->getTimestamp();
            })
            ->first();
    }

    public function events(): BelongsToMany
    {
        return $this->belongsToMany(Event::class, 'event_user')
            ->using(EventUser::class)
            ->withPivot('id', 'status', 'attended')
            ->withTimestamps();
    }

    public function blocks(): HasMany
    {
        return $this->hasMany(Block::class, 'blocker_id');
    }

    public function blockedUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'blocks', 'blocker_id', 'blocked_id')
            ->withTimestamps();
    }

    /**
     * @var Collection<int, int>|null
     */
    protected ?Collection $blockedUserIdCache = null;

    /**
     * @return Collection<int, int>
     */
    public function blockedUserIds(): Collection
    {
        if ($this->blockedUserIdCache === null) {
            $this->blockedUserIdCache = $this->blocks()
                ->pluck('blocked_id')
                ->map(fn ($id) => (int) $id);
        }

        return $this->blockedUserIdCache;
    }

    public function hasBlocked(self $user): bool
    {
        if ($this->is($user)) {
            return false;
        }

        return $this->blockedUserIds()->contains($user->id);
    }

    /**
     * @var array{showed: int, total: int}|null
     */
    protected ?array $attendanceCache = null;

    /**
     * Past games this person was going to, and how many of those they showed up for.
     * A blank flag counts as showed up. False is a no-show. Fewer than three past games is a new player.
     *
     * @return array{showed: int, total: int, label: string}
     */
    public function attendance(): array
    {
        if ($this->attendanceCache === null) {
            self::loadAttendance([$this]);
        }

        $showed = $this->attendanceCache['showed'];
        $total = $this->attendanceCache['total'];

        return [
            'showed' => $showed,
            'total' => $total,
            'label' => $total < 3 ? 'New player' : 'Shows up '.$showed.'/'.$total,
        ];
    }

    public function attendanceLabel(): string
    {
        return $this->attendance()['label'];
    }

    /**
     * @param  iterable<int, User>  $users
     */
    public static function loadAttendance(iterable $users): void
    {
        $users = $users instanceof Collection ? $users : collect($users);
        $users = $users->filter(fn ($user) => $user instanceof self);

        if ($users->isEmpty()) {
            return;
        }

        $rows = DB::table('event_user')
            ->join('events', 'events.id', '=', 'event_user.event_id')
            ->whereIn('event_user.user_id', $users->pluck('id')->unique()->all())
            ->where('event_user.status', 'going')
            ->where('events.event_date', '<', now())
            ->get(['event_user.user_id', 'event_user.attended']);

        $grouped = $rows->groupBy('user_id');

        foreach ($users as $user) {
            $mine = $grouped->get($user->id, collect());
            $total = $mine->count();
            $showed = $mine->reject(fn (object $row) => self::markedNoShow($row->attended))->count();
            $user->attendanceCache = [
                'showed' => $showed,
                'total' => $total,
            ];
        }
    }

    private static function markedNoShow(mixed $attended): bool
    {
        return $attended === false || $attended === 0 || $attended === '0';
    }
}
