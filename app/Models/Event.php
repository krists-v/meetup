<?php

namespace App\Models;

use App\Notifications\PromotedFromWaitlist;
use App\Services\NominatimGeocoder;
use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Event extends Model
{
    /** @use HasFactory<EventFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'title',
        'sport_type',
        'sport',
        'custom_sport',
        'event_date',
        'location',
        'place_id',
        'place_name',
        'place_address',
        'place_lat',
        'place_lng',
        'place_maps_url',
        'place_website',
        'place_phone',
        'place_rating',
        'place_rating_count',
        'place_hours',
        'max_participants',
        'description',
        'visibility',
        'invite_token',
        'schedule_type',
        'setting',
        'level',
        'photo_path',
        'price',
        'come_solo',
        'needs_player',
    ];

    protected $attributes = [
        'come_solo' => true,
        'needs_player' => false,
    ];

    protected $casts = [
        'event_date' => 'datetime',
        'max_participants' => 'integer',
        'price' => 'decimal:2',
        'come_solo' => 'boolean',
        'needs_player' => 'boolean',
        'place_lat' => 'decimal:7',
        'place_lng' => 'decimal:7',
        'place_geocoded_at' => 'datetime',
        'place_rating' => 'decimal:1',
        'place_rating_count' => 'integer',
        'place_hours' => 'array',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($event) {
            if (empty($event->invite_token)) {
                $event->invite_token = Str::random(32);
            }
        });

        static::deleting(function (Event $event) {
            $event->deletePhotoFile();
        });

        static::saving(function (Event $event) {
            if (filled($event->sport)) {
                $legacy = ['football', 'tennis', 'basketball', 'other'];
                $event->sport_type = in_array($event->sport, $legacy, true) ? $event->sport : 'other';

                if ($event->sport !== 'other') {
                    $event->custom_sport = null;
                }
            }

            if (! in_array($event->setting, ['indoor', 'outdoor'], true)) {
                $event->setting = self::defaultSetting($event->sportSelection());
            }
        });
    }

    public const CATEGORIES = [
        'racket' => 'Racket',
        'team' => 'Team',
        'indoor' => 'Indoor',
        'outdoor' => 'Outdoor',
        'social' => 'Social',
    ];

    public const LEVELS = [
        'beginner' => 'Beginner',
        'intermediate' => 'Intermediate',
        'advanced' => 'Advanced',
        'pro' => 'Pro',
    ];

    /**
     * Label, category, indoor or outdoor default, and Lucide icon.
     * Null category or setting means a custom activity.
     *
     * @var array<string, array{label: string, category: ?string, setting: ?string, icon: string}>
     */
    public const ACTIVITIES = [
        'padel' => ['label' => 'Padel', 'category' => 'racket', 'setting' => 'indoor', 'icon' => 'grid-2x2'],
        'tennis' => ['label' => 'Tennis', 'category' => 'racket', 'setting' => 'outdoor', 'icon' => 'circle'],
        'table-tennis' => ['label' => 'Table tennis', 'category' => 'racket', 'setting' => 'indoor', 'icon' => 'disc'],
        'basketball' => ['label' => 'Basketball', 'category' => 'team', 'setting' => 'indoor', 'icon' => 'circle-dot'],
        'football' => ['label' => 'Football', 'category' => 'team', 'setting' => 'outdoor', 'icon' => 'goal'],
        'hockey' => ['label' => 'Hockey', 'category' => 'team', 'setting' => 'indoor', 'icon' => 'snowflake'],
        'volleyball' => ['label' => 'Volleyball', 'category' => 'team', 'setting' => 'indoor', 'icon' => 'volleyball'],
        'bowling' => ['label' => 'Bowling', 'category' => 'social', 'setting' => 'indoor', 'icon' => 'disc-3'],
        'climbing' => ['label' => 'Climbing', 'category' => 'indoor', 'setting' => 'indoor', 'icon' => 'brick-wall'],
        'running' => ['label' => 'Running', 'category' => 'outdoor', 'setting' => 'outdoor', 'icon' => 'footprints'],
        'cycling' => ['label' => 'Cycling', 'category' => 'outdoor', 'setting' => 'outdoor', 'icon' => 'bike'],
        'hiking' => ['label' => 'Hiking', 'category' => 'outdoor', 'setting' => 'outdoor', 'icon' => 'trees'],
        'other' => ['label' => 'Other', 'category' => null, 'setting' => null, 'icon' => 'sparkles'],
    ];

    public const SPORTS = [
        'padel' => 'Padel',
        'tennis' => 'Tennis',
        'table-tennis' => 'Table tennis',
        'basketball' => 'Basketball',
        'football' => 'Football',
        'hockey' => 'Hockey',
        'volleyball' => 'Volleyball',
        'bowling' => 'Bowling',
        'climbing' => 'Climbing',
        'running' => 'Running',
        'cycling' => 'Cycling',
        'hiking' => 'Hiking',
        'other' => 'Other',
    ];

    public function sportSelection(): string
    {
        $sport = $this->sport ?: $this->sport_type;

        return array_key_exists((string) $sport, self::SPORTS) ? (string) $sport : 'other';
    }

    public function customSportInput(): string
    {
        if (filled($this->custom_sport)) {
            return $this->custom_sport;
        }

        $sport = $this->sport ?: $this->sport_type;

        if (! array_key_exists((string) $sport, self::SPORTS)) {
            return (string) $sport;
        }

        return '';
    }

    public function hasUnspecifiedSport(): bool
    {
        return $this->sportSelection() === 'other' && $this->customSportInput() === '';
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function participants(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'event_user')
            ->using(EventUser::class)
            ->withPivot('id', 'status', 'attended')
            ->withTimestamps();
    }

    public function goingParticipants(): BelongsToMany
    {
        return $this->participants()->wherePivot('status', 'going');
    }

    public function waitlistParticipants(): BelongsToMany
    {
        return $this->participants()
            ->wherePivot('status', 'waitlist')
            ->orderByPivot('created_at')
            ->orderByPivot('id');
    }

    public function maybeParticipants(): BelongsToMany
    {
        return $this->participants()->wherePivot('status', 'maybe');
    }

    public function notGoingParticipants(): BelongsToMany
    {
        return $this->participants()->wherePivot('status', 'not_going');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class)->orderBy('created_at')->orderBy('id');
    }

    public function shareUrl(): string
    {
        if ($this->visibility === 'private') {
            return route('events.invite', $this->invite_token);
        }

        return route('events.show', $this);
    }

    public function shareText(): string
    {
        $date = $this->event_date->timezone(config('app.timezone'));
        $when = $this->isPoll()
            ? 'time still open'
            : $date->format('l').' at '.$date->format('H:i');

        return $this->title.', '.$when.', '.$this->location.'. Come play. '.$this->shareUrl();
    }

    public function whatsAppUrl(): string
    {
        return 'https://wa.me/?text='.rawurlencode($this->shareText());
    }

    public function messengerUrl(): string
    {
        $url = $this->shareUrl();

        return 'https://www.facebook.com/dialog/send?link='.rawurlencode($url).'&redirect_uri='.rawurlencode($url);
    }

    public function telegramUrl(): string
    {
        return 'https://t.me/share/url?url='.rawurlencode($this->shareUrl()).'&text='.rawurlencode($this->shareText());
    }

    public function xUrl(): string
    {
        return 'https://twitter.com/intent/tweet?text='.rawurlencode($this->shareText());
    }

    public function facebookUrl(): string
    {
        return 'https://www.facebook.com/sharer/sharer.php?u='.rawurlencode($this->shareUrl());
    }

    public function isCreator(User $user): bool
    {
        return $this->user_id === $user->id;
    }

    public function hasReachedCapacity(): bool
    {
        return $this->isFull();
    }

    public function goingCount(): int
    {
        if (isset($this->going_participants_count)) {
            return (int) $this->going_participants_count;
        }

        if ($this->relationLoaded('participants')) {
            return $this->participants->where('pivot.status', 'going')->count();
        }

        return $this->goingParticipants()->count();
    }

    public function isFull(): bool
    {
        return ! $this->isPoll()
            && $this->max_participants !== null
            && $this->goingCount() >= $this->max_participants;
    }

    public function spotsShort(): ?int
    {
        if ($this->isPoll() || $this->max_participants === null) {
            return null;
        }

        return $this->max_participants - $this->goingCount();
    }

    public function canCallForPlayer(): bool
    {
        $short = $this->spotsShort();

        return $short !== null
            && $this->event_date !== null
            && $this->event_date->isFuture()
            && $short >= 1
            && $short <= 2;
    }

    public function seekingPlayer(): bool
    {
        return (bool) $this->needs_player && $this->canCallForPlayer();
    }

    public function playerCallText(): string
    {
        $short = max(1, (int) $this->spotsShort());
        $when = $this->event_date->timezone((string) config('app.timezone'));
        $day = $when->isToday() ? 'tonight' : ($when->isTomorrow() ? 'tomorrow' : $when->format('l'));

        return 'We need '.$short.' more for '.mb_strtolower($this->sportLabel()).' '.$day.' '.$when->format('H:i').' at '.$this->location.' — join on EJAM: '.$this->shareUrl();
    }

    public static function retirePlayerCalls(): void
    {
        $ids = static::query()
            ->where('needs_player', true)
            ->withCount('goingParticipants')
            ->get()
            ->reject(fn (Event $event) => $event->canCallForPlayer())
            ->modelKeys();

        if ($ids !== []) {
            static::query()->whereKey($ids)->update(['needs_player' => false]);
        }
    }

    /**
     * @param  Builder<Event>  $query
     * @return Builder<Event>
     */
    public function scopeOrderForFinder($query)
    {
        return $query
            ->orderByRaw(
                'case when needs_player = 1 and event_date > ? and max_participants is not null and (max_participants - (select count(*) from event_user where event_user.event_id = events.id and event_user.status = ?)) between 1 and 2 then 0 else 1 end',
                [now(), 'going'],
            )
            ->orderBy('event_date');
    }

    public function startsInLabel(): string
    {
        $minutes = (int) ceil(max(0, $this->event_date->getTimestamp() - now()->getTimestamp()) / 60);
        $minutes = max(1, $minutes);

        if ($minutes < 60) {
            return 'in '.$minutes.' min';
        }

        return 'in '.max(1, (int) round($minutes / 60)).' h';
    }

    public function relativeStartLabel(): ?string
    {
        if ($this->isPoll() || $this->event_date === null || ! $this->event_date->isFuture()) {
            return null;
        }

        $timezone = (string) config('app.timezone');
        $today = now()->timezone($timezone)->startOfDay();
        $day = $this->event_date->timezone($timezone)->copy()->startOfDay();
        $days = (int) round(($day->getTimestamp() - $today->getTimestamp()) / 86400);

        if ($days >= 1) {
            return $days === 1 ? 'in 1 day' : 'in '.$days.' days';
        }

        $minutes = (int) ceil(($this->event_date->getTimestamp() - now()->getTimestamp()) / 60);

        if ($minutes < 60) {
            return 'in '.max(1, $minutes).' min';
        }

        return 'in '.max(1, (int) round($minutes / 60)).' h';
    }

    public function countdownLabel(): ?string
    {
        if ($this->isPoll() || $this->event_date === null || ! $this->event_date->isFuture()) {
            return null;
        }

        $when = $this->event_date->timezone((string) config('app.timezone'));

        if ($when->isTomorrow()) {
            return 'Tomorrow at '.$when->format('H:i');
        }

        $minutes = max(1, (int) ceil(($this->event_date->getTimestamp() - now()->getTimestamp()) / 60));

        if ($minutes < 60) {
            return 'Starts in '.$minutes.' '.($minutes === 1 ? 'minute' : 'minutes');
        }

        if ($when->isToday() || $minutes < 60 * 24) {
            $hours = max(1, (int) round($minutes / 60));

            return 'Starts in '.$hours.' '.($hours === 1 ? 'hour' : 'hours');
        }

        $days = max(2, (int) round($minutes / 1440));

        return 'Starts in '.$days.' days';
    }

    public function needsMoreLabel(): ?string
    {
        if ($this->isPoll() || $this->max_participants === null || $this->event_date === null) {
            return null;
        }

        if (! $this->event_date->isFuture() || $this->event_date->gt(now()->copy()->addHours(24))) {
            return null;
        }

        $short = $this->max_participants - $this->goingCount();

        return match ($short) {
            1 => 'Needs 1 more',
            2 => 'Needs 2 more',
            default => null,
        };
    }

    public function hostShowUpLabel(): ?string
    {
        $host = $this->creator;

        if ($host === null || $host->attendance()['total'] < 3) {
            return null;
        }

        return $host->name.' · '.strtolower($host->attendanceLabel());
    }

    public function attendanceLabel(): string
    {
        if ($this->isPoll()) {
            return $this->max_participants
                ? 'Up to '.$this->max_participants.' can play'
                : '';
        }

        $going = $this->goingCount();

        if ($this->max_participants === null) {
            return $going.' going';
        }

        $left = max(0, $this->max_participants - $going);
        $spots = $left === 1 ? '1 spot left' : $left.' spots left';

        return $going.' of '.$this->max_participants.' going · '.$spots;
    }

    public function spotsLeftLabel(): ?string
    {
        if ($this->isPoll()) {
            return 'Pick a time';
        }

        if ($this->max_participants === null) {
            return null;
        }

        if ($this->isFull()) {
            return 'Full';
        }

        $left = max(0, $this->max_participants - $this->goingCount());

        return $left === 1 ? '1 spot left' : $left.' spots left';
    }

    public function playersLabel(): string
    {
        $going = $this->goingCount();

        if ($this->max_participants === null) {
            return $going === 1 ? '1 player' : $going.' players';
        }

        return $going.' / '.$this->max_participants.' players';
    }

    public function whenLabel(): string
    {
        if ($this->isPoll()) {
            $count = (int) ($this->time_options_count ?? $this->timeOptions()->count());

            return $count === 1 ? '1 time to pick' : $count.' times to pick';
        }

        return $this->event_date->timezone(config('app.timezone'))->format('l, j F · H:i');
    }

    public function areaLabel(): string
    {
        $location = trim((string) $this->location);

        foreach ([' · ', '·', ','] as $separator) {
            if (! str_contains($location, $separator)) {
                continue;
            }

            $parts = array_values(array_filter(array_map('trim', explode($separator, $location)), fn (string $part) => $part !== ''));

            return $parts[count($parts) - 1] ?? $location;
        }

        return $location;
    }

    public function priceLabel(): ?string
    {
        if ($this->price === null) {
            return null;
        }

        if ((float) $this->price === 0.0) {
            return 'Free';
        }

        if ($this->max_participants === null || $this->max_participants < 1) {
            return '€'.$this->money((float) $this->price).' total';
        }

        $each = round((float) $this->price / $this->max_participants, 2);

        return '€'.$this->money($each).' / person';
    }

    public function photoUrl(?string $token = null): string
    {
        if (filled($this->photo_path)) {
            $url = route('events.photo', $this).'?v='.$this->updated_at?->getTimestamp();

            if ($this->visibility !== 'public' && filled($token)) {
                $url .= '&token='.urlencode($token);
            }

            return $url;
        }

        return asset('images/sports/'.$this->defaultPhotoSlug().'.svg');
    }

    public function defaultPhotoSlug(): string
    {
        $sport = $this->sportSelection();

        return is_file(public_path('images/sports/'.$sport.'.svg')) ? $sport : 'generic';
    }

    public function deletePhotoFile(): void
    {
        if (blank($this->photo_path)) {
            return;
        }

        $shared = static::query()
            ->where('photo_path', $this->photo_path)
            ->where('id', '!=', $this->id)
            ->exists();

        if (! $shared) {
            Storage::disk('photos')->delete($this->photo_path);
        }
    }

    public function money(float $amount): string
    {
        $rounded = round($amount, 2);

        if (abs($rounded - floor($rounded)) < 0.001) {
            return (string) (int) round($rounded);
        }

        return number_format($rounded, 2, '.', '');
    }

    public function mapUrl(): string
    {
        if (filled($this->place_maps_url)) {
            return (string) $this->place_maps_url;
        }

        return 'https://www.google.com/maps/search/?api=1&query='.rawurlencode((string) $this->location);
    }

    public function mapEmbedUrl(): ?string
    {
        $query = $this->mapQuery();

        if ($query === null) {
            return null;
        }

        $key = trim((string) config('services.google.places_key'));

        if ($key !== '') {
            return 'https://www.google.com/maps/embed/v1/place?key='.rawurlencode($key)
                .'&q='.rawurlencode($query)
                .'&zoom=15';
        }

        return 'https://maps.google.com/maps?q='.rawurlencode($query).'&z=15&output=embed';
    }

    public function mapDirectionsUrl(): string
    {
        return 'https://www.google.com/maps/dir/?api=1&destination='.rawurlencode($this->mapQuery() ?? (string) $this->location);
    }

    private function mapQuery(): ?string
    {
        if (filled($this->place_id)) {
            return 'place_id:'.$this->place_id;
        }

        if ($this->place_lat !== null && $this->place_lng !== null) {
            return $this->place_lat.','.$this->place_lng;
        }

        if (filled($this->location)) {
            return (string) $this->location;
        }

        return null;
    }

    public function ensureMapCoordinates(): void
    {
        if ($this->place_lat !== null && $this->place_lng !== null) {
            return;
        }

        if ($this->place_geocoded_at !== null || ! config('services.nominatim.enabled')) {
            return;
        }

        $query = trim((string) (filled($this->place_address) ? $this->place_address : $this->location));

        if ($query === '') {
            return;
        }

        $found = app(NominatimGeocoder::class)->search($query);

        if ($found === null) {
            return;
        }

        $this->place_geocoded_at = now();

        if (isset($found['lat'], $found['lng'])) {
            $this->place_lat = $found['lat'];
            $this->place_lng = $found['lng'];
        }

        $this->save();
    }

    public function todayHours(): ?string
    {
        $hours = $this->place_hours;

        if (! is_array($hours)) {
            return null;
        }

        $lines = $hours['weekdayDescriptions'] ?? null;

        if (! is_array($lines) || $lines === []) {
            return null;
        }

        $line = $lines[now()->timezone((string) config('app.timezone', 'Europe/Riga'))->dayOfWeekIso - 1] ?? null;

        return is_string($line) && $line !== '' ? $line : null;
    }

    public function matchesInviteToken(mixed $token): bool
    {
        if (! is_string($token) || $token === '' || strlen($token) !== strlen((string) $this->invite_token)) {
            return false;
        }

        return hash_equals((string) $this->invite_token, $token);
    }

    public function getUserStatus(User $user): ?string
    {
        $participant = $this->participants()->where('users.id', $user->id)->first();

        return $participant?->pivot->status;
    }

    public function waitlistPosition(User $user): ?int
    {
        $index = $this->waitlistParticipants()->pluck('users.id')->search($user->id);

        return $index === false ? null : $index + 1;
    }

    public function promoteWaitlist(): void
    {
        $this->unsetRelation('participants');
        $this->unsetRelation('goingParticipants');

        $open = $this->max_participants === null
            ? PHP_INT_MAX
            : max(0, $this->max_participants - $this->goingParticipants()->count());

        if ($open < 1) {
            return;
        }

        foreach ($this->waitlistParticipants()->get() as $waiting) {
            if ($open < 1) {
                break;
            }

            if (Block::separates($waiting->id, $this->user_id)) {
                continue;
            }

            $this->participants()->updateExistingPivot($waiting->id, [
                'status' => 'going',
            ]);
            $waiting->notify(new PromotedFromWaitlist($this));
            $open--;
        }
    }

    public function timeOptions(): HasMany
    {
        return $this->hasMany(EventTimeOption::class)->orderBy('position')->orderBy('starts_at');
    }

    public function isPoll(): bool
    {
        return $this->schedule_type === 'poll';
    }

    public function bestTimeOption(): ?EventTimeOption
    {
        $options = $this->relationLoaded('timeOptions')
            ? $this->timeOptions
            : $this->timeOptions()->with('votes')->get();

        return $options
            ->reject(fn (EventTimeOption $option) => $option->hasPassed())
            ->sort(function (EventTimeOption $a, EventTimeOption $b): int {
                $yes = $b->voteCount('yes') <=> $a->voteCount('yes');

                if ($yes !== 0) {
                    return $yes;
                }

                $maybe = $b->voteCount('maybe') <=> $a->voteCount('maybe');

                if ($maybe !== 0) {
                    return $maybe;
                }

                return $a->starts_at <=> $b->starts_at;
            })->first();
    }

    public function sportLabel(): string
    {
        if ($this->sport === 'other' && filled($this->custom_sport)) {
            return $this->custom_sport;
        }

        $sport = $this->sport ?: $this->sport_type;

        return self::SPORTS[$sport] ?? (string) $sport;
    }

    public static function defaultSetting(?string $sport): string
    {
        $sport = array_key_exists((string) $sport, self::SPORTS) ? (string) $sport : 'other';

        return self::ACTIVITIES[$sport]['setting'] === 'indoor' ? 'indoor' : 'outdoor';
    }

    public static function activityIcon(?string $sport): string
    {
        $sport = array_key_exists((string) $sport, self::SPORTS) ? (string) $sport : 'other';

        return self::ACTIVITIES[$sport]['icon'];
    }

    /**
     * @return list<string>
     */
    public static function slugsInCategory(string $category): array
    {
        return array_keys(array_filter(
            self::ACTIVITIES,
            fn (array $activity): bool => $activity['category'] === $category,
        ));
    }

    public function isIndoor(): bool
    {
        return $this->setting === 'indoor';
    }

    public function welcomesBeginners(): bool
    {
        return $this->level === null || $this->level === 'beginner';
    }

    public function levelLabel(): string
    {
        return self::LEVELS[$this->level] ?? 'All levels';
    }

    public static function accentInk(?string $sport): string
    {
        return 'text-success';
    }

    public static function accentClasses(?string $sport): string
    {
        return 'bg-mist text-ink';
    }

    public function sportTone(): string
    {
        return self::accentClasses($this->sportSelection());
    }

    public function scopePublic($query)
    {
        return $query->where('visibility', 'public');
    }

    public function scopeUpcoming($query)
    {
        return $query->where('event_date', '>=', now());
    }
}
