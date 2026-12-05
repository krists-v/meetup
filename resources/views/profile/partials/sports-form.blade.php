@php
    $selectedSports = array_values(array_filter(
        (array) old('favorite_sports', $user->favorite_sports ?? []),
        fn ($sport) => is_string($sport) && array_key_exists($sport, App\Models\Event::SPORTS),
    ));
    $savedLevels = old('sport_levels', $user->sport_levels ?? []);
    $savedLevels = is_array($savedLevels) ? $savedLevels : [];
@endphp

<section class="space-y-6">
    <header class="step-head">
        <h2 class="font-display text-2xl font-normal uppercase text-ink">Sports</h2>
    </header>

    <form method="post" action="{{ route('profile.update') }}" class="sport-form space-y-6" x-data="sportPicker(@js($selectedSports))">
        @csrf
        @method('patch')
        <input type="hidden" name="section" value="sports">

        <fieldset class="space-y-3">
            <legend class="text-base font-bold text-ink">Your sports</legend>
            <p class="text-sm text-ink-muted">Level is optional. Players see it on games you join.</p>

            <p
                class="text-base text-ink-muted"
                @if ($selectedSports !== []) x-cloak @endif
                x-show="picked.length === 0"
            >Pick the sports you play below.</p>

            <div class="space-y-2">
                @foreach (App\Models\Event::SPORTS as $value => $label)
                    <article
                        class="sport-row"
                        data-sport="{{ $value }}"
                        x-show="isPicked('{{ $value }}')"
                        @unless (in_array($value, $selectedSports, true)) x-cloak @endunless
                        x-transition:enter="sport-row-enter"
                        x-transition:enter-start="sport-row-enter-from"
                        x-transition:enter-end="sport-row-enter-to"
                        x-transition:leave="sport-row-enter"
                        x-transition:leave-start="sport-row-enter-to"
                        x-transition:leave-end="sport-row-enter-from"
                    >
                        <div class="sport-row-name">
                            <span class="text-base font-bold text-ink">{{ $label }}</span>
                            <button type="button" class="sport-remove motion-press" aria-label="Remove {{ $label }}" @click="remove('{{ $value }}')">
                                <x-ui.icon name="x" class="h-4 w-4" />
                            </button>
                        </div>
                        <div
                            class="level-bar"
                            role="radiogroup"
                            aria-label="{{ $label }} level"
                            @pointerdown="arm($event)"
                            @click="clearIfSame($event)"
                        >
                            <input type="hidden" name="sport_levels[{{ $value }}]" value="">
                            @foreach (App\Models\Event::LEVELS as $level => $levelLabel)
                                <label class="level-segment">
                                    <input
                                        id="sport-level-{{ $value }}-{{ $level }}"
                                        type="radio"
                                        name="sport_levels[{{ $value }}]"
                                        value="{{ $level }}"
                                        @checked(($savedLevels[$value] ?? null) === $level)
                                    >
                                    <span>{{ $levelLabel }}</span>
                                </label>
                            @endforeach
                        </div>
                        <input
                            id="favorite-{{ $value }}"
                            type="checkbox"
                            name="favorite_sports[]"
                            value="{{ $value }}"
                            class="sr-only"
                            tabindex="-1"
                            @checked(in_array($value, $selectedSports, true))
                            :checked="isPicked('{{ $value }}')"
                        >
                    </article>
                @endforeach
            </div>
            <x-ui.error :messages="$errors->get('favorite_sports')" />
            <x-ui.error :messages="$errors->get('sport_levels')" />
            @foreach (App\Models\Event::SPORTS as $value => $label)
                <x-ui.error :messages="$errors->get('sport_levels.'.$value)" />
            @endforeach
        </fieldset>

        <div class="space-y-2">
            <p class="text-sm font-bold text-ink">Add a sport</p>
            <div class="flex flex-wrap gap-2">
                @foreach (App\Models\Event::SPORTS as $value => $label)
                    <button
                        type="button"
                        class="sport-add motion-press"
                        aria-pressed="{{ in_array($value, $selectedSports, true) ? 'true' : 'false' }}"
                        :aria-pressed="isPicked('{{ $value }}') ? 'true' : 'false'"
                        x-show="!isPicked('{{ $value }}')"
                        @if (in_array($value, $selectedSports, true)) x-cloak @endif
                        @click="add('{{ $value }}')"
                    >
                        <x-ui.icon name="plus" class="h-3.5 w-3.5" />
                        {{ $label }}
                    </button>
                @endforeach
            </div>
        </div>

        <div class="space-y-3">
            <x-ui.button type="submit">Save</x-ui.button>

            @if (session('status') === 'profile-updated' && request('tab') === 'sports')
                <p class="text-base text-ink-muted">Saved.</p>
            @endif
        </div>
    </form>
</section>
