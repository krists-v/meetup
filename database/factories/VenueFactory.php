<?php

namespace Database\Factories;

use App\Models\Venue;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Venue>
 */
class VenueFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'google_place_id' => 'ChIJ'.Str::lower(Str::random(12)),
            'name' => fake()->company(),
            'sports' => ['tennis'],
            'lat' => fake()->latitude(56.90, 57.00),
            'lng' => fake()->longitude(24.00, 24.20),
            'coords_refreshed_at' => now(),
            'is_visible' => true,
        ];
    }
}
