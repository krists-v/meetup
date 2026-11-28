<?php

namespace Tests\Feature;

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
}
