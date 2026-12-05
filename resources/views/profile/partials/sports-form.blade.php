<section class="space-y-6">
    <header class="step-head">
        <h2 class="font-display text-2xl font-normal uppercase text-ink">Sports</h2>
        <p>Tap a sport. Add a level if you want. People see it when you show up.</p>
    </header>

    <form method="post" action="{{ route('profile.update') }}" class="space-y-4">
        @csrf
        @method('patch')
        <input type="hidden" name="section" value="sports">

        <fieldset class="space-y-3">
            <legend class="text-base font-medium text-ink">Sports you play</legend>
            @php($selectedSports = old('favorite_sports', $user->favorite_sports ?? []))
            @php($savedLevels = old('sport_levels', $user->sport_levels ?? []))
            <div class="flex flex-wrap gap-2">
                @foreach (App\Models\Event::SPORTS as $value => $label)
                    <div class="skill-row">
                        <div class="skill-pick">
                            <input
                                id="favorite-{{ $value }}"
                                type="checkbox"
                                name="favorite_sports[]"
                                value="{{ $value }}"
                                class="peer sr-only"
                                @checked(in_array($value, $selectedSports, true))
                            />
                            <x-ui.chip :for="'favorite-'.$value">
                                {{ $label }}
                                <x-ui.icon name="check" class="skill-check h-4 w-4" />
                            </x-ui.chip>
                        </div>
                        <fieldset class="skill-level" aria-label="{{ $label }} level">
                            <legend>Your level</legend>
                            <input type="hidden" name="sport_levels[{{ $value }}]" value="">
                            <div class="mt-2 flex flex-wrap gap-2">
                                @foreach (App\Models\Event::LEVELS as $level => $levelLabel)
                                    <div class="skill-pick">
                                        <input
                                            id="sport-level-{{ $value }}-{{ $level }}"
                                            type="radio"
                                            name="sport_levels[{{ $value }}]"
                                            value="{{ $level }}"
                                            class="peer sr-only"
                                            @checked(($savedLevels[$value] ?? null) === $level)
                                        />
                                        <x-ui.chip :for="'sport-level-'.$value.'-'.$level">
                                            {{ $levelLabel }}
                                            <x-ui.icon name="check" class="skill-check h-4 w-4" />
                                        </x-ui.chip>
                                    </div>
                                @endforeach
                            </div>
                        </fieldset>
                    </div>
                @endforeach
            </div>
            <x-ui.error :messages="$errors->get('favorite_sports')" />
            <x-ui.error :messages="$errors->get('sport_levels')" />
            @foreach (App\Models\Event::SPORTS as $value => $label)
                <x-ui.error :messages="$errors->get('sport_levels.'.$value)" />
            @endforeach
        </fieldset>

        <div class="space-y-3">
            <x-ui.button type="submit">Save</x-ui.button>

            @if (session('status') === 'profile-updated' && request('tab') === 'sports')
                <p class="text-base text-ink-muted">Saved.</p>
            @endif
        </div>
    </form>
</section>
