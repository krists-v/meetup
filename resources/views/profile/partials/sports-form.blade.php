<section class="space-y-6">
    <header class="step-head">
        <h2 class="font-display text-2xl font-normal uppercase text-ink">Sports</h2>
        <p>Add your level if you want. People see it when you show up.</p>
    </header>

    <form method="post" action="{{ route('profile.update') }}" class="space-y-4">
        @csrf
        @method('patch')
        <input type="hidden" name="section" value="sports">

        <fieldset class="space-y-3">
            <legend class="text-base font-medium text-ink">Sports you play</legend>
            @php($selectedSports = old('favorite_sports', $user->favorite_sports ?? []))
            @php($savedLevels = old('sport_levels', $user->sport_levels ?? []))
            @if (collect($user->sport_levels ?? [])->filter(fn ($level, $sport) => $user->sportLevel($sport))->isNotEmpty())
                <div class="flex flex-wrap gap-2">
                    @foreach (App\Models\Event::SPORTS as $value => $label)
                        @if ($user->sportLevelLabel($value))
                            <x-ui.badge tone="neutral" data-sport-level="{{ $value }}:{{ $user->sportLevel($value) }}">{{ $label }} · {{ $user->sportLevelLabel($value) }}</x-ui.badge>
                        @endif
                    @endforeach
                </div>
            @endif
            <div class="space-y-2">
                @foreach (App\Models\Event::SPORTS as $value => $label)
                    <div class="flex flex-wrap items-center gap-2">
                        <div>
                            <input
                                id="favorite-{{ $value }}"
                                type="checkbox"
                                name="favorite_sports[]"
                                value="{{ $value }}"
                                class="peer sr-only"
                                @checked(in_array($value, $selectedSports, true))
                            />
                            <x-ui.chip :for="'favorite-'.$value">{{ $label }}</x-ui.chip>
                        </div>
                        <div class="form-line w-full max-w-xs">
                            <label class="form-kicker" for="sport-level-{{ $value }}">Level</label>
                            <x-ui.field bare type="select" :id="'sport-level-'.$value" :name="'sport_levels['.$value.']'" :label="$label.' level'">
                                <option value="" @selected(($savedLevels[$value] ?? '') === '' || ($savedLevels[$value] ?? null) === null)>No level</option>
                                @foreach (App\Models\Event::LEVELS as $level => $levelLabel)
                                    <option value="{{ $level }}" @selected(($savedLevels[$value] ?? null) === $level)>{{ $levelLabel }}</option>
                                @endforeach
                            </x-ui.field>
                        </div>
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
