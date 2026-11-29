@php
    $tabs = [
        'profile' => 'Profile',
        'sports' => 'Sports',
        'account' => 'Account',
        'safety' => 'Privacy & safety',
    ];
    $tab = (string) request()->query('tab', 'profile');

    if (! array_key_exists($tab, $tabs)) {
        $tab = 'profile';
    }

    $keys = $errors->getBag('default')->keys();

    if (array_intersect($keys, ['name', 'avatar', 'remove_avatar', 'game_reminders']) !== []) {
        $tab = 'profile';
    } elseif (collect($keys)->contains(fn ($key) => str_starts_with($key, 'favorite_sports') || str_starts_with($key, 'sport_levels'))) {
        $tab = 'sports';
    } elseif (in_array('email', $keys, true) || $errors->updatePassword->isNotEmpty() || session('status') === 'password-updated') {
        $tab = 'account';
    } elseif ($errors->userDeletion->isNotEmpty()) {
        $tab = 'safety';
    }
@endphp

<x-app-layout title="You" description="This is the name people see when you show up.">
    <x-ui.page-band
        eyebrow="YOUR ACCOUNT"
        title="You"
        subtitle="This is the name people see when you show up."
        photo="reassurance.webp"
        short
    />

    <div class="page-wrap">
        <div
            class="settings"
            x-data="settingsTabs(@js($tab))"
        >
            <p class="settings-links">
                <a href="{{ route('my-games.index') }}">My games</a>
            </p>

            <nav class="tab-row" aria-label="Settings">
                @foreach ($tabs as $key => $label)
                    <a
                        href="{{ route('profile.edit', ['tab' => $key]) }}#{{ $key }}"
                        data-settings-tab="{{ $key }}"
                        class="tab-pill {{ $tab === $key ? 'is-current' : '' }}"
                        :class="{ 'is-current': tab === '{{ $key }}' }"
                        :aria-current="tab === '{{ $key }}' ? 'page' : false"
                        x-on:click="open('{{ $key }}', $event)"
                    >{{ $label }}</a>
                @endforeach
            </nav>

            <div id="profile" class="step-card" x-show="tab === 'profile'" @if ($tab !== 'profile') x-cloak @endif>
                @include('profile.partials.update-profile-information-form')
            </div>

            <div id="sports" class="step-card" x-show="tab === 'sports'" @if ($tab !== 'sports') x-cloak @endif>
                @include('profile.partials.sports-form')
            </div>

            <div id="account" class="step-card" x-show="tab === 'account'" @if ($tab !== 'account') x-cloak @endif>
                <section class="space-y-6">
                    <header class="step-head">
                        <h2 class="font-display text-2xl font-normal uppercase text-ink">Account</h2>
                        <p>Email and password.</p>
                    </header>

                    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
                        @csrf
                    </form>

                    <form method="post" action="{{ route('profile.update') }}" class="space-y-4">
                        @csrf
                        @method('patch')
                        <input type="hidden" name="section" value="account">

                        <x-ui.field id="email" name="email" type="email" label="Email" icon="mail" placeholder="you@email.com" :value="old('email', $user->email)" required autocomplete="username" :messages="$errors->get('email')" />

                        @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                            <div>
                                <p class="text-base text-ink">
                                    We still need to confirm your email.
                                    <button form="send-verification" class="font-medium text-ink underline underline-offset-2">
                                        Send it again.
                                    </button>
                                </p>

                                @if (session('status') === 'verification-link-sent')
                                    <p class="mt-2 text-base font-medium text-success">
                                        A new link is on its way.
                                    </p>
                                @endif
                            </div>
                        @endif

                        <div class="space-y-3">
                            <x-ui.button type="submit">Save</x-ui.button>

                            @if (session('status') === 'profile-updated' && request('tab') === 'account')
                                <p class="text-base text-ink-muted">Saved.</p>
                            @endif
                        </div>
                    </form>

                    @include('profile.partials.update-password-form')

                    <form method="POST" action="{{ route('logout') }}" class="border-t border-line pt-4">
                        @csrf
                        <button type="submit" class="step-cancel">Log out</button>
                    </form>
                </section>
            </div>

            <div id="safety" class="step-card" x-show="tab === 'safety'" @if ($tab !== 'safety') x-cloak @endif>
                <section class="space-y-4">
                    <header class="step-head">
                        <h2 class="font-display text-2xl font-normal uppercase text-ink">Blocked</h2>
                        <p>People you block stay off your games, and their notes stay hidden.</p>
                    </header>
                    @if ($blocked->isEmpty())
                        <p class="text-base text-ink-muted">No one is blocked.</p>
                    @else
                        <ul class="space-y-2">
                            @foreach ($blocked as $person)
                                <li class="space-y-2">
                                    <a href="{{ route('players.show', $person) }}" class="flex min-h-11 min-w-0 items-center text-base font-medium text-ink"><span class="min-w-0 truncate">{{ $person->name }}</span></a>
                                    <form method="POST" action="{{ route('players.unblock', $person) }}">
                                        @csrf
                                        @method('DELETE')
                                        <x-ui.button type="submit" variant="secondary">Unblock</x-ui.button>
                                    </form>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>

                @include('profile.partials.delete-user-form')
            </div>
        </div>
    </div>
</x-app-layout>
