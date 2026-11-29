@php
    $selectedSport = old('sport', $editing ? $event->sportSelection() : ($fallbackSport ?? 'football'));
    $customSport = old('custom_sport', $editing ? $event->customSportInput() : '');
    $favoriteSports = array_values(array_filter(
        auth()->user()?->favorite_sports ?? [],
        fn ($sport) => is_string($sport) && array_key_exists($sport, App\Models\Event::SPORTS) && $sport !== 'other',
    ));
    $sports = [];
    foreach ($favoriteSports as $sport) {
        $sports[$sport] = App\Models\Event::SPORTS[$sport];
    }
    foreach (App\Models\Event::SPORTS as $value => $label) {
        if ($value === 'other' || isset($sports[$value])) {
            continue;
        }
        $sports[$value] = $label;
    }
    if (isset(App\Models\Event::SPORTS['other'])) {
        $sports['other'] = App\Models\Event::SPORTS['other'];
    }
@endphp

<div class="form-line top">
    <span class="form-kicker" id="activity-label">Activity</span>
    <div class="sport-picker">
        <fieldset class="chip-set" aria-labelledby="activity-label" x-on:change="sport = $event.target.value">
            @foreach ($sports as $value => $label)
                <div class="{{ $value === 'other' ? 'contents' : '' }}">
                    <input
                        id="sport-{{ $value }}"
                        type="radio"
                        name="sport"
                        value="{{ $value }}"
                        data-setting="{{ App\Models\Event::ACTIVITIES[$value]['setting'] ?? '' }}"
                        class="peer sr-only"
                        @checked($selectedSport === $value)
                        required
                    />
                    <x-ui.chip :for="'sport-'.$value">
                        <x-ui.icon :name="App\Models\Event::activityIcon($value)" class="h-4 w-4" />
                        {{ $label }}
                    </x-ui.chip>
                </div>
            @endforeach
        </fieldset>
        <div class="sport-custom">
            <label class="form-kicker" for="custom_sport">Custom name</label>
            <x-ui.field
                bare
                id="custom_sport"
                name="custom_sport"
                label="Custom name"
                placeholder="Floorball, or a kickabout"
                :max="50"
                :value="$customSport"
                :messages="$errors->get('custom_sport')"
            />
        </div>
        <x-ui.error :messages="$errors->get('sport')" />
    </div>
</div>

<script>
    document.querySelectorAll('.sport-picker input[name="sport"]').forEach((input) => {
        input.addEventListener('change', () => {
            const setting = input.dataset.setting;

            if (setting !== 'indoor' && setting !== 'outdoor') {
                return;
            }

            const choice = document.querySelector('input[name="setting"][value="' + setting + '"]');

            if (choice) {
                choice.checked = true;
            }
        });
    });
</script>
