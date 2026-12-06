<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_a_guest_who_wants_to_host_comes_back_to_the_form(): void
    {
        $this->get(route('register', ['next' => '/events/create']));

        $this->post('/register', [
            'name' => 'Ada',
            'email' => 'ada-host@example.com',
            'password' => 'password',
        ])->assertRedirect(route('events.create'));

        $this->post('/logout');

        $this->get(route('register', ['next' => 'https://evil.test']));

        $this->post('/register', [
            'name' => 'Bo',
            'email' => 'bo-host@example.com',
            'password' => 'password',
        ])->assertRedirect(route('dashboard', absolute: false));
    }
}
