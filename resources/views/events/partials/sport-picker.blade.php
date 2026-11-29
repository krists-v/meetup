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

<fieldset class="sport-picker space-y-2" x-on:change="sport = $event.target.value">
    <legend class="text-base font-medium text-ink">Activity</legend>
    <div class="flex flex-wrap gap-2" role="radiogroup" aria-label="Activity">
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
    </div>
    <div class="sport-custom space-y-2">
        <x-ui.field
            id="custom_sport"
            name="custom_sport"
            label="Custom activity"
            placeholder="Floorball, or a kickabout"
            hint="Only if you picked Other."
            :max="50"
            :value="$customSport"
            :messages="$errors->get('custom_sport')"
        />
    </div>
    <x-ui.error :messages="$errors->get('sport')" />
</fieldset>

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
