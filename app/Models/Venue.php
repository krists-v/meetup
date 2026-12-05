<?php

namespace App\Models;

use Database\Factories\VenueFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Venue extends Model
{
    /** @use HasFactory<VenueFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'google_place_id',
        'name',
        'sports',
        'lat',
        'lng',
        'coords_refreshed_at',
        'is_visible',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sports' => 'array',
            'lat' => 'decimal:7',
            'lng' => 'decimal:7',
            'coords_refreshed_at' => 'datetime',
            'is_visible' => 'boolean',
        ];
    }

    public function coordsAreStale(): bool
    {
        return $this->coords_refreshed_at === null
            || $this->coords_refreshed_at->lte(now()->subDays(30));
    }

    /**
     * @return list<string>
     */
    public function sportLabels(): array
    {
        return array_values(array_map(
            fn (string $sport): string => Event::SPORTS[$sport] ?? ucfirst($sport),
            $this->sports ?? [],
        ));
    }
}
