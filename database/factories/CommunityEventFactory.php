<?php

namespace Database\Factories;

use App\Models\CommunityEvent;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CommunityEvent>
 */
class CommunityEventFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => fake()->sentence(3),
            'type' => 'social',
            'sport' => 'football',
            'starts_at' => now()->addDays(3)->setTime(18, 0),
            'location' => 'Riga',
            'description' => fake()->optional()->sentence(),
        ];
    }
}
