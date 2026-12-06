<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\PendingJoin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class GoogleAuthController extends Controller
{
    public function redirect(): RedirectResponse
    {
        if (blank(config('services.google.client_id'))) {
            return redirect()
                ->route('login')
                ->with('status', 'Google sign-in is off right now. Use your email.');
        }

        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        if (blank(config('services.google.client_id'))) {
            return redirect()
                ->route('login')
                ->with('status', 'Google sign-in is off right now. Use your email.');
        }

        try {
            $google = Socialite::driver('google')->user();
        } catch (Throwable) {
            return redirect()
                ->route('login')
                ->with('status', 'Google sign-in was cancelled. Try again, or use your email.');
        }

        $googleId = trim((string) $google->getId());
        $email = Str::lower(trim((string) $google->getEmail()));

        if ($googleId === '' || $email === '') {
            return redirect()
                ->route('login')
                ->with('status', 'Google did not share an email. Use your email to continue.');
        }

        $user = User::query()->where('google_id', $googleId)->first();

        if ($user === null) {
            $user = User::query()->where('email', $email)->first();

            if ($user === null) {
                $name = trim((string) $google->getName());
                if ($name === '') {
                    $name = Str::before($email, '@');
                }

                $user = User::query()->create([
                    'name' => Str::limit($name, 255, ''),
                    'email' => $email,
                    'password' => Str::password(40),
                    'google_id' => $googleId,
                    'google_avatar' => $google->getAvatar(),
                ]);
                $user->forceFill(['email_verified_at' => now()])->save();
            } elseif (blank($user->google_id)) {
                $user->forceFill([
                    'google_id' => $googleId,
                    'google_avatar' => $user->google_avatar ?: $google->getAvatar(),
                    'email_verified_at' => $user->email_verified_at ?? now(),
                ])->save();
            }
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        return PendingJoin::consume($request)
            ?? redirect()->intended(route('dashboard', absolute: false));
    }
}
