<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Tests\TestCase;

class GoogleAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_google_button_stays_hidden_until_a_client_id_is_set(): void
    {
        config(['services.google.client_id' => null]);

        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('Continue with Google');

        $this->get(route('register'))
            ->assertOk()
            ->assertDontSee('Continue with Google')
            ->assertDontSee('name="password_confirmation"', false)
            ->assertSee('Show password', false);

        $this->get(route('login'))->assertSee('Show password', false);

        $this->get(route('auth.google.redirect'))
            ->assertRedirect(route('login'));
    }

    public function test_google_callback_creates_links_and_signs_in_an_existing_player(): void
    {
        config([
            'services.google.client_id' => 'client',
            'services.google.client_secret' => 'secret',
        ]);

        $this->assertSame(url('/auth/google/callback'), config('services.google.redirect'));

        $this->get(route('login'))->assertSee('Continue with Google', false);
        $this->get(route('register'))->assertSee('Continue with Google', false);

        $this->mockGoogle('google-1', 'ada@example.com', 'Ada Player', 'https://example.com/ada.png');

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('dashboard', absolute: false));

        $created = User::query()->where('email', 'ada@example.com')->first();
        $this->assertNotNull($created);
        $this->assertSame('google-1', $created->google_id);
        $this->assertNotNull($created->email_verified_at);
        $this->assertSame('https://example.com/ada.png', $created->google_avatar);
        $this->assertAuthenticatedAs($created);

        $this->post(route('logout'));

        $existing = User::factory()->create([
            'email' => 'linked@example.com',
            'google_id' => null,
        ]);

        $this->mockGoogle('google-2', 'linked@example.com', 'Linked', 'https://example.com/linked.png');

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('dashboard', absolute: false));

        $existing->refresh();
        $this->assertSame('google-2', $existing->google_id);
        $this->assertSame(2, User::query()->count());
        $this->assertAuthenticatedAs($existing);

        $this->post(route('logout'));

        $this->mockGoogle('google-2', 'other@example.com', 'Linked', null);

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('dashboard', absolute: false));

        $this->assertSame(2, User::query()->count());
        $this->assertAuthenticatedAs($existing);
    }

    public function test_a_cancelled_google_sign_in_returns_to_login(): void
    {
        config(['services.google.client_id' => 'client']);

        $provider = \Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->andThrow(new InvalidStateException);
        Socialite::shouldReceive('driver')->once()->with('google')->andReturn($provider);

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Google sign-in was cancelled. Try again, or use your email.');
    }

    public function test_the_redirect_route_sends_the_player_to_google(): void
    {
        config(['services.google.client_id' => 'client']);

        $provider = \Mockery::mock(Provider::class);
        $provider->shouldReceive('redirect')->once()->andReturn(redirect('https://accounts.google.com/o/oauth2/auth'));
        Socialite::shouldReceive('driver')->once()->with('google')->andReturn($provider);

        $this->get(route('auth.google.redirect'))
            ->assertRedirect('https://accounts.google.com/o/oauth2/auth');
    }

    private function mockGoogle(string $id, string $email, string $name, ?string $avatar): void
    {
        $google = \Mockery::mock(SocialiteUser::class);
        $google->shouldReceive('getId')->andReturn($id);
        $google->shouldReceive('getEmail')->andReturn($email);
        $google->shouldReceive('getName')->andReturn($name);
        $google->shouldReceive('getAvatar')->andReturn($avatar);

        $provider = \Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->once()->andReturn($google);
        Socialite::shouldReceive('driver')->once()->with('google')->andReturn($provider);
    }
}
