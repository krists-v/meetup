<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class ExternalEvent extends Model
{
    protected $fillable = [
        'source',
        'source_id',
        'title',
        'sport',
        'category',
        'starts_at',
        'ends_at',
        'city',
        'country',
        'venue',
        'url',
        'status',
        'is_live',
        'raw',
        'last_seen_at',
        'imported_at',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_live' => 'boolean',
            'raw' => 'array',
            'last_seen_at' => 'datetime',
            'imported_at' => 'datetime',
        ];
    }

    public function liveOn(Carbon $day): bool
    {
        $zone = 'Europe/Riga';
        $date = $day->copy()->timezone($zone)->startOfDay();
        $start = $this->starts_at->copy()->timezone($zone)->startOfDay();
        $end = ($this->ends_at ?? $this->starts_at)->copy()->timezone($zone)->endOfDay();

        return $date->greaterThanOrEqualTo($start) && $date->lessThanOrEqualTo($end);
    }

    public function dateLabel(): string
    {
        $start = $this->starts_at->timezone('Europe/Riga');
        $end = $this->ends_at?->timezone('Europe/Riga');

        if ($end === null || $start->isSameDay($end)) {
            return $start->format('j M');
        }

        if ($start->month === $end->month) {
            return $start->format('j').'–'.$end->format('j M');
        }

        return $start->format('j M').'–'.$end->format('j M');
    }

    public function outboundLabel(): string
    {
        $end = ($this->ends_at ?? $this->starts_at)->copy()->timezone('Europe/Riga')->endOfDay();

        return $end->isPast() ? 'Results →' : 'Official site →';
    }

    public function tierLabel(): ?string
    {
        if ($this->category === null || $this->category === '') {
            return null;
        }

        return match ($this->category) {
            'p1' => 'P1',
            'p2' => 'P2',
            'major' => 'Major',
            'finals' => 'Finals',
            'fip_platinum' => 'Platinum',
            'fip_finals' => 'Finals',
            'fip_gold' => 'GOLD',
            'fip_silver' => 'Silver',
            'fip_other' => 'FIP',
            default => strtoupper(str_replace('_', ' ', $this->category)),
        };
    }
}
