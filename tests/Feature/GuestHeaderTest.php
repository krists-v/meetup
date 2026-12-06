<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuestHeaderTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_guest_header_lists_play_events_and_join_free(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('aria-label="EJAM home"', false)
            ->assertSee('>Play<', false)
            ->assertSee('href="'.route('games.index').'"', false)
            ->assertSee('href="'.route('events.board').'"', false)
            ->assertSee('href="'.route('venues.index').'"', false)
            ->assertSee('More')
            ->assertSee('Leaderboard')
            ->assertSee('Badges')
            ->assertSee('How it works')
            ->assertSee('FAQ')
            ->assertSee('href="'.url('/#faq').'"', false)
            ->assertSee('href="'.url('/#activities').'"', false)
            ->assertSee('Activities')
            ->assertSee('Join free')
            ->assertSee('Log in')
            ->assertSee('aria-label="Log in or sign up"', false)
            ->assertSee('Sign up')
            ->assertDontSee("Let's play")
            ->assertDontSee('Continue with Google');

        config(['services.google.client_id' => 'test-client']);

        $this->get('/')
            ->assertOk()
            ->assertSee('Continue with Google')
            ->assertSee(route('auth.google.redirect'), false);
    }

    public function test_the_logged_in_header_links_play_and_my_games(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('games.index'))
            ->assertOk()
            ->assertSee('aria-label="Your games"', false)
            ->assertSee('href="'.route('dashboard').'"', false)
            ->assertSee('aria-current="page"', false)
            ->assertSee('>Play<', false)
            ->assertSee('>Events<', false)
            ->assertSee('>Venues<', false)
            ->assertSee('Leaderboard')
            ->assertSee('My games')
            ->assertSee('Start a game')
            ->assertDontSee('>Games</a>', false)
            ->assertDontSee('Join free')
            ->assertDontSee("What's on");
    }
}
