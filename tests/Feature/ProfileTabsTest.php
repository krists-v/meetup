<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTabsTest extends TestCase
{
    use RefreshDatabase;

    public function test_settings_open_on_a_tab_and_a_save_stays_on_that_tab(): void
    {
        $user = User::factory()->create([
            'name' => 'Alex Rivera',
            'favorite_sports' => ['padel'],
            'sport_levels' => ['padel' => 'beginner'],
        ]);

        $this->actingAs($user)
            ->get(route('profile.edit', ['tab' => 'safety']))
            ->assertOk()
            ->assertSee('data-settings-tab="safety"', false)
            ->assertSee('Privacy & safety')
            ->assertSee('No one is blocked.')
            ->assertSee('Delete account');

        $safety = $this->get(route('profile.edit', ['tab' => 'safety']))->getContent();
        $this->assertMatchesRegularExpression('/data-settings-tab="safety"[^>]*is-current/', $safety);
        $this->assertMatchesRegularExpression('/id="profile"[^>]*x-cloak/', $safety);
        $this->assertDoesNotMatchRegularExpression('/id="safety"[^>]*x-cloak/', $safety);

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'section' => 'profile',
                'name' => 'Alex Court',
                'game_reminders' => '1',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.edit', ['tab' => 'profile']));

        $user->refresh();
        $this->assertSame('Alex Court', $user->name);
        $this->assertSame(['padel'], $user->favorite_sports);
        $this->assertSame(['padel' => 'beginner'], $user->sport_levels);

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'section' => 'account',
                'email' => 'not-an-email',
            ])
            ->assertSessionHasErrors('email')
            ->assertRedirect();

        $account = $this->actingAs($user)
            ->from(route('profile.edit', ['tab' => 'account']))
            ->patch(route('profile.update'), [
                'section' => 'account',
                'email' => 'not-an-email',
            ]);

        $account->assertSessionHasErrors('email');

        $page = $this->actingAs($user)
            ->get(route('profile.edit', ['tab' => 'profile']));

        $page->assertOk()->assertSee('Email');
        $html = $page->getContent();
        $this->assertDoesNotMatchRegularExpression('/id="account"[^>]*x-cloak/', $html);
        $this->assertMatchesRegularExpression('/id="profile"[^>]*x-cloak/', $html);

        $errored = $this->actingAs($user)
            ->from(route('profile.edit', ['tab' => 'profile']))
            ->followingRedirects()
            ->patch(route('profile.update'), [
                'section' => 'sports',
                'favorite_sports' => ['nope'],
            ])
            ->assertOk()
            ->getContent();

        $this->assertDoesNotMatchRegularExpression('/id="sports"[^>]*x-cloak/', $errored);
        $this->assertMatchesRegularExpression('/id="profile"[^>]*x-cloak/', $errored);
        $this->assertSame('Alex Court', $user->fresh()->name);
    }
}
