<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FormFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_uses_a_floating_field(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('class="field-label"', false)
            ->assertSee('Show password', false)
            ->assertSee('you@email.com', false);
    }

    public function test_favorite_sports_lead_the_activity_list(): void
    {
        $user = User::factory()->create([
            'favorite_sports' => ['hiking'],
        ]);

        $html = $this->actingAs($user)
            ->get(route('events.create'))
            ->assertOk()
            ->assertSee('Tonight')
            ->assertSee('Let people pick')
            ->getContent();

        $this->assertLessThan(
            strpos($html, 'id="sport-padel"'),
            strpos($html, 'id="sport-hiking"'),
        );
    }

    public function test_a_validation_error_opens_the_step_that_failed(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('events.create'))
            ->followingRedirects()
            ->post(route('events.store'), [
                'title' => 'Thursday padel',
                'sport' => 'hiking',
                'event_date' => now()->addDays(2)->format('Y-m-d\TH:i'),
                'location' => 'Park',
                'visibility' => 'public',
                'level' => 'legend',
            ])
            ->assertOk()
            ->assertSee('data-start-step="3"', false)
            ->assertSee('Pick all levels, beginner, intermediate, advanced, or pro.');
    }
}
