<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\Event;
use App\Services\BadgeService;
use App\Support\AvatarStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        $user = $request->user();
        $user->ensureCalendarToken();

        $notice = BadgeService::notice(app(BadgeService::class)->sync($user));
        if ($notice !== null) {
            $existing = session('status');
            session()->now('status', is_string($existing) && $existing !== '' ? $existing.' '.$notice : $notice);
        }

        return view('profile.edit', [
            'user' => $user,
            'blocked' => $user->blockedUsers()->orderBy('name')->get(),
            'hostedCount' => $user->createdEvents()->count(),
            'playedCount' => $user->attendance()['total'],
            'awards' => app(BadgeService::class)->progress($user),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $section = $request->input('section');
        $profile = $section === null || $section === 'profile';
        $account = $section === null || $section === 'account';
        $sports = $section === null || $section === 'sports';

        $user->fill($request->safe()->only(array_values(array_filter([
            $profile ? 'name' : null,
            $account ? 'email' : null,
        ]))));

        if ($profile && $request->exists('bio')) {
            $bio = $request->validated('bio');
            $user->bio = is_string($bio) && trim($bio) !== '' ? trim($bio) : null;
        }

        if ($profile && $request->exists('city')) {
            $city = $request->validated('city');
            $user->city = is_string($city) && trim($city) !== '' ? trim($city) : null;
        }

        if ($sports) {
            $favorites = array_values($request->validated('favorite_sports', []));
            $user->favorite_sports = $favorites;

            if ($request->exists('sport_levels')) {
                $incoming = $request->validated('sport_levels') ?? [];
                $levels = [];

                foreach ($favorites as $sport) {
                    $level = $incoming[$sport] ?? null;

                    if (is_string($level) && array_key_exists($level, Event::LEVELS)) {
                        $levels[$sport] = $level;
                    }
                }

                $user->sport_levels = $levels === [] ? null : $levels;
            }
        }

        if ($profile && $request->hasFile('avatar')) {
            $user->avatar_path = app(AvatarStore::class)->store($request->file('avatar'), $user);
        } elseif ($profile && $request->boolean('remove_avatar')) {
            $user->deleteAvatarFile();
            $user->avatar_path = null;
        }

        if ($profile && $request->exists('game_reminders')) {
            $user->game_reminders = $request->boolean('game_reminders');
        }

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        $redirect = in_array($section, ['profile', 'sports', 'account'], true)
            ? Redirect::route('profile.edit', ['tab' => $section])
            : Redirect::route('profile.edit');

        return $redirect->with('status', 'profile-updated');
    }

    public function resetCalendar(Request $request): RedirectResponse
    {
        do {
            $token = Str::random(40);
        } while ($request->user()->newQuery()->where('calendar_token', $token)->exists());

        $request->user()->forceFill(['calendar_token' => $token])->save();

        return Redirect::route('profile.edit')->with('status', 'Calendar link reset. The old one has stopped working.');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();
        $user->deleteAvatarFile();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
