@php
    $sports = collect($user->favorite_sports ?? [])
        ->filter(fn ($sport) => is_string($sport) && array_key_exists($sport, App\Models\Event::SPORTS))
        ->values();
    $since = $user->created_at?->format('M Y');
    $meta = collect([
        filled($user->city) ? $user->city : null,
        $since ? 'Member since '.$since : null,
    ])->filter()->implode(' · ');
    $lifetime = collect($awards['lifetime']);
    $earnedBadges = $lifetime->filter(fn ($award) => $award['earned'])->values();
    $lockedBadges = $lifetime->reject(fn ($award) => $award['earned'])->values();
    $earnedCount = $earnedBadges->count() + ($awards['champions']->isNotEmpty() ? 1 : 0);
    $badgeSlots = $lifetime->count() + 1;
    $nextBadge = $lockedBadges
        ->filter(fn ($award) => ($award['open'] ?? true) && (int) $award['goal'] > 0)
        ->sortByDesc(fn ($award) => $award['current'] / max(1, $award['goal']))
        ->first();
    $freshBadges = collect(session('earned_awards', []))->pluck('name')->all();
@endphp

<x-app-layout title="You" description="This is the name people see when you show up.">
    <div
        class="page-wrap profile-page"
        x-data="{ preview: '' }"
        x-on:change="if ($event.target.id === 'avatar' && $event.target.files[0]) preview = URL.createObjectURL($event.target.files[0])"
    >
        <header class="profile-card">
            <div class="profile-cover" aria-hidden="true">
                <span class="profile-blob profile-blob-a"></span>
                <span class="profile-blob profile-blob-b"></span>
                <span class="profile-blob profile-blob-c"></span>
                <span class="profile-frost"></span>
            </div>
            <div class="profile-body">
                <div class="profile-head">
                    <div class="profile-avatar">
                        <img x-show="preview !== ''" x-cloak :src="preview" alt="" class="profile-avatar-face">
                        <div x-show="preview === ''">
                            <x-ui.avatar :name="$user->name" :user="$user" size="profile" />
                        </div>
                        <label class="profile-camera">
                            <input id="avatar" name="avatar" type="file" form="profile-form" accept="image/jpeg,image/png,image/webp,image/gif" class="sr-only">
                            <x-ui.icon name="camera" class="h-5 w-5" />
                            <span class="sr-only">Change photo</span>
                        </label>
                    </div>
                    <div class="profile-id">
                        <h1 class="text-3xl font-bold text-ink">{{ $user->name }}</h1>
                        <p class="profile-email">{{ $user->email }}</p>
                        @if ($meta !== '')
                            <p class="profile-meta">{{ $meta }}</p>
                        @endif
                        @if (filled($user->bio))
                            <p class="profile-bio">{{ $user->bio }}</p>
                        @endif
                        @if ($user->avatarUrl())
                            <x-ui.checkbox form="profile-form" name="remove_avatar" value="1" :checked="(bool) old('remove_avatar')">Remove photo</x-ui.checkbox>
                        @endif
                        <x-ui.error :messages="$errors->get('avatar')" />
                    </div>
                </div>
                <section class="profile-awards" aria-labelledby="your-badges">
                    <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-2">
                        <h2 id="your-badges" class="font-display text-2xl font-normal uppercase text-ink">Badges {{ $earnedCount }}/{{ $badgeSlots }}</h2>
                        <p class="flex flex-wrap gap-x-4 gap-y-1">
                            <a class="text-sm font-bold text-ink underline underline-offset-2" href="{{ route('badges') }}">How badges work</a>
                            <a class="text-sm font-bold text-ink underline underline-offset-2" href="{{ route('leaderboard') }}">This month's board</a>
                        </p>
                    </div>
                    @if ($nextBadge)
                        <div class="award-next">
                            <p>Next: {{ $nextBadge['name'] }} {{ $nextBadge['current'] }}/{{ $nextBadge['goal'] }}</p>
                            <div
                                class="award-bar"
                                role="progressbar"
                                aria-valuemin="0"
                                aria-valuemax="{{ $nextBadge['goal'] }}"
                                aria-valuenow="{{ $nextBadge['current'] }}"
                                aria-label="{{ $nextBadge['name'] }}"
                            >
                                <span style="width: {{ (int) round(($nextBadge['current'] / max(1, $nextBadge['goal'])) * 100) }}%"></span>
                            </div>
                        </div>
                    @endif
                    <div class="award-grid">
                        @foreach ($awards['champions'] as $award)
                            <x-ui.award :badge="$award" :fresh="in_array($award->label(), $freshBadges, true)" />
                        @endforeach
                        @foreach ($earnedBadges as $award)
                            <x-ui.award :badge="$award" :fresh="in_array($award['name'], $freshBadges, true)" />
                        @endforeach
                        @foreach ($lockedBadges as $award)
                            <x-ui.award :badge="$award" />
                        @endforeach
                    </div>
                </section>
                @if ($sports->isNotEmpty())
                    <div class="profile-sports">
                        <h2 class="font-display text-2xl font-normal uppercase text-ink">Skill level</h2>
                        <ul class="profile-sport-list">
                            @foreach ($sports as $sport)
                                <li class="profile-sport-chip">
                                    <x-sport-icon :sport="$sport" />
                                    <span>{{ \App\Models\Event::SPORTS[$sport] }}{{ $user->sportLevelLabel($sport) ? ' · '.$user->sportLevelLabel($sport) : '' }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        </header>

        <div class="profile-columns">
            <div class="profile-main">
                <section id="profile" class="step-card">
                    @include('profile.partials.update-profile-information-form')
                </section>

                <section id="sports" class="step-card">
                    @include('profile.partials.sports-form')
                </section>
            </div>

            <div class="profile-side">
                <section class="step-card" aria-labelledby="reminders-heading">
                    <header class="step-head">
                        <h2 id="reminders-heading" class="font-display text-2xl font-normal uppercase text-ink">Reminders</h2>
                        <p>The day before, then again about three hours before. You'll get the time, the place, and who's in.</p>
                    </header>
                    <input type="hidden" name="game_reminders" value="0" form="profile-form">
                    <x-ui.checkbox id="game_reminders" form="profile-form" name="game_reminders" value="1" :checked="filter_var(old('game_reminders', $user->game_reminders), FILTER_VALIDATE_BOOLEAN)">Remind me before a game</x-ui.checkbox>
                    <x-ui.error :messages="$errors->get('game_reminders')" />
                </section>

                <section class="step-card" aria-labelledby="calendar-heading">
                    <header class="step-head">
                        <h2 id="calendar-heading" class="font-display text-2xl font-normal uppercase text-ink">Calendar</h2>
                        <p>Your games, on the calendar you already use.</p>
                    </header>
                    <div class="space-y-2">
                        <x-ui.button variant="secondary" :href="$user->googleCalendarUrl()" block>Add to Google Calendar</x-ui.button>
                        <x-ui.button variant="secondary" :href="$user->calendarWebcalUrl()" block>Add to Apple Calendar</x-ui.button>
                        <x-ui.button type="button" variant="secondary" block data-copy-link="{{ $user->calendarFeedUrl() }}" aria-label="Copy link">
                            Copy link
                            <span data-copy-label hidden>Copied!</span>
                        </x-ui.button>
                        <form method="POST" action="{{ route('profile.calendar.reset') }}" onsubmit="return confirm('Reset the calendar link? The old one will stop working.');">
                            @csrf
                            <x-ui.button type="submit" variant="secondary" block>Reset link</x-ui.button>
                        </form>
                    </div>
                </section>

                <section id="account" class="step-card">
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

                        <div class="form-line">
                            <label class="form-kicker" for="email">Email</label>
                            <x-ui.field bare id="email" name="email" type="email" label="Email" placeholder="you@email.com" :value="old('email', $user->email)" required autocomplete="username" :messages="$errors->get('email')" />
                        </div>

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
        </div>

        <section id="safety" class="step-card">
            <header class="step-head">
                <h2 class="font-display text-2xl font-normal uppercase text-ink">Privacy &amp; safety</h2>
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

        <section class="step-card profile-danger">
            @include('profile.partials.delete-user-form')
        </section>
    </div>
</x-app-layout>
