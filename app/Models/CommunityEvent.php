<?php

namespace App\Models;

use Database\Factories\CommunityEventFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CommunityEvent extends Model
{
    /** @use HasFactory<CommunityEventFactory> */
    use HasFactory;

    /**
     * @var array<string, string>
     */
    public const TYPES = [
        'tournament' => 'Tournament',
        'open_court' => 'Open court',
        'clinic' => 'Clinic',
        'league' => 'League',
        'social' => 'Social',
        'other' => 'Other',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'venue_id',
        'title',
        'slug',
        'type',
        'sport',
        'starts_at',
        'ends_at',
        'location',
        'latitude',
        'longitude',
        'description',
        'price',
        'url',
        'cover_path',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (CommunityEvent $event): void {
            if (blank($event->slug)) {
                $event->slug = static::uniqueSlug($event->title);
            }
        });

        static::deleting(function (CommunityEvent $event): void {
            $event->deleteCoverFile();
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * @return array<string, string>
     */
    public static function sports(): array
    {
        return ['multi' => 'Multi'] + Event::SPORTS;
    }

    public static function uniqueSlug(string $title): string
    {
        $base = Str::slug($title);
        $base = $base !== '' ? $base : 'event';
        $slug = $base;
        $suffix = 2;

        while (static::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }

    /**
     * @param  Builder<CommunityEvent>  $query
     * @return Builder<CommunityEvent>
     */
    public function scopeUpcoming(Builder $query): Builder
    {
        $now = now();

        return $query->where(function (Builder $inner) use ($now): void {
            $inner->where(function (Builder $ended) use ($now): void {
                $ended->whereNotNull('ends_at')->where('ends_at', '>=', $now);
            })->orWhere(function (Builder $open) use ($now): void {
                $open->whereNull('ends_at')->where('starts_at', '>=', $now);
            });
        });
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function organizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsTo<Venue, $this>
     */
    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function sportLabel(): string
    {
        return self::sports()[$this->sport] ?? $this->sport;
    }

    public function whenLabel(): string
    {
        $start = $this->starts_at->timezone('Europe/Riga');
        $label = $start->format('l j F').' · '.$start->format('H:i');

        if ($this->ends_at === null) {
            return $label;
        }

        $end = $this->ends_at->timezone('Europe/Riga');

        if ($end->isSameDay($start)) {
            return $label.'–'.$end->format('H:i');
        }

        return $label.' – '.$end->format('j M H:i');
    }

    public function placeLabel(): ?string
    {
        if ($this->venue !== null) {
            return $this->venue->name;
        }

        return filled($this->location) ? $this->location : null;
    }

    public function mapUrl(): ?string
    {
        if ($this->latitude !== null && $this->longitude !== null) {
            return 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($this->latitude.','.$this->longitude);
        }

        $place = $this->placeLabel();

        if ($place === null) {
            return null;
        }

        return 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($place);
    }

    public function coverUrl(): string
    {
        if (filled($this->cover_path)) {
            return route('community-events.cover', $this);
        }

        $sport = $this->sport === 'multi' ? 'generic' : $this->sport;
        $file = is_file(public_path('images/sports/'.$sport.'.svg')) ? $sport : 'generic';

        return asset('images/sports/'.$file.'.svg');
    }

    public function previewImage(): string
    {
        $sport = array_key_exists($this->sport, Event::SPORTS) ? $this->sport : 'default';
        $path = public_path('images/og/'.$sport.'.png');

        if (! is_file($path)) {
            $sport = 'default';
        }

        return asset('images/og/'.$sport.'.png');
    }

    public function deleteCoverFile(): void
    {
        if (blank($this->cover_path)) {
            return;
        }

        $shared = static::query()
            ->where('cover_path', $this->cover_path)
            ->whereKeyNot($this->id)
            ->exists();

        if (! $shared) {
            Storage::disk('photos')->delete($this->cover_path);
        }
    }

    public function endsForCalendar(): Carbon
    {
        if ($this->ends_at !== null) {
            return $this->ends_at->copy()->timezone('Europe/Riga');
        }

        return $this->starts_at->copy()->timezone('Europe/Riga')->addHours(2);
    }

    public function ics(): string
    {
        $start = $this->starts_at->copy()->timezone('Europe/Riga');
        $end = $this->endsForCalendar();
        $place = $this->placeLabel() ?? '';
        $description = $this->typeLabel().', '.$this->sportLabel().'.';

        if (filled($this->description)) {
            $description .= ' '.$this->description;
        }

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//EJAM//Events//EN',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'BEGIN:VTIMEZONE',
            'TZID:Europe/Riga',
            'X-LIC-LOCATION:Europe/Riga',
            'BEGIN:DAYLIGHT',
            'TZOFFSETFROM:+0200',
            'TZOFFSETTO:+0300',
            'TZNAME:EEST',
            'DTSTART:19700329T030000',
            'RRULE:FREQ=YEARLY;BYMONTH=3;BYDAY=-1SU',
            'END:DAYLIGHT',
            'BEGIN:STANDARD',
            'TZOFFSETFROM:+0300',
            'TZOFFSETTO:+0200',
            'TZNAME:EET',
            'DTSTART:19701025T040000',
            'RRULE:FREQ=YEARLY;BYMONTH=10;BYDAY=-1SU',
            'END:STANDARD',
            'END:VTIMEZONE',
            'BEGIN:VEVENT',
            'UID:community-'.$this->id.'@ejam',
            'DTSTAMP:'.now()->utc()->format('Ymd\THis\Z'),
            'DTSTART;TZID=Europe/Riga:'.$start->format('Ymd\THis'),
            'DTEND;TZID=Europe/Riga:'.$end->format('Ymd\THis'),
            'SUMMARY:'.$this->escapeIcs($this->title),
            'LOCATION:'.$this->escapeIcs($place),
            'DESCRIPTION:'.$this->escapeIcs($description),
            'URL:'.route('community-events.show', $this),
            'END:VEVENT',
            'END:VCALENDAR',
        ];

        return implode("\r\n", $lines)."\r\n";
    }

    private function escapeIcs(string $value): string
    {
        return str_replace(
            ['\\', "\r\n", "\n", ',', ';'],
            ['\\\\', '\\n', '\\n', '\\,', '\\;'],
            $value,
        );
    }
}
