<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PwaTest extends TestCase
{
    use RefreshDatabase;

    public function test_manifest_returns_the_ejam_name(): void
    {
        $this->get(route('manifest'))
            ->assertOk()
            ->assertHeader('content-type', 'application/manifest+json')
            ->assertJsonPath('name', 'EJAM')
            ->assertJsonPath('short_name', 'EJAM');
    }

    public function test_layouts_link_the_manifest(): void
    {
        $link = 'rel="manifest" href="'.asset('manifest.webmanifest').'"';

        $this->get(route('home'))
            ->assertOk()
            ->assertSee($link, false);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee($link, false);

        $this->get(route('games.index'))
            ->assertOk()
            ->assertSee($link, false);
    }

    public function test_the_install_banner_is_on_the_app_and_off_auth_pages(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('data-install-prompt', false);

        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('data-install-prompt', false);

        $this->get(route('register'))
            ->assertOk()
            ->assertDontSee('data-install-prompt', false);

        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-install-prompt', false)
            ->assertSee('Get the EJAM app')
            ->assertSee('Get the app')
            ->assertSee('data-install-menu', false)
            ->assertSee('Open games in one tap.')
            ->assertSee('Add to Home Screen')
            ->assertSee('Install')
            ->assertDontSee('Works on iPhone and Android')
            ->assertDontSee('install-qr', false);
    }

    public function test_hosting_or_joining_offers_the_app_card(): void
    {
        $host = User::factory()->create();
        $event = Event::factory()->create([
            'user_id' => $host->id,
            'visibility' => 'public',
            'max_participants' => 8,
            'event_date' => now()->addDay(),
        ]);
        $player = User::factory()->create();

        $this->actingAs($host)
            ->post(route('events.store'), [
                'title' => 'Sunday football',
                'sport_type' => 'football',
                'event_date' => now()->addDays(2)->format('Y-m-d\TH:i'),
                'location' => 'Park pitch',
                'max_participants' => 10,
                'visibility' => 'public',
            ])
            ->assertSessionHas('install_offer', true);

        $this->actingAs($player)
            ->from(route('events.show', $event))
            ->post(route('events.rsvp', $event), ['status' => 'going'])
            ->assertSessionHas('install_offer', true);

        $this->actingAs($player)
            ->get(route('events.show', $event))
            ->assertOk()
            ->assertSee('data-celebrate="1"', false)
            ->assertSee("you don't miss reminders", false);
    }
}
