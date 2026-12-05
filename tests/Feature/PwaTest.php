<?php

namespace Tests\Feature;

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
            ->assertSee('data-install-prompt', false);
    }
}
